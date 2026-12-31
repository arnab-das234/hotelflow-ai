<?php

// End-to-end smoke test of the SEEDED demo dataset against the local
// PostgreSQL database. Boots the real application (routes, middleware,
// policies) and issues requests through the HTTP kernel — no web server
// needed — then checks that the demo data behaves the way the endpoints
// should expose it.
//
// Run after seeding:  php artisan migrate:fresh --seed
// Usage:              source scripts/dev/env.sh && cd backend && php ../scripts/dev/smoke-seed.php
//
// Exits 0 when every check passes, 1 otherwise, so it can gate local scripts.

// The imports live before any executable line: PHP applies use-aliases only
// from the point of declaration onward, and Pint rewrites the fully-qualified
// names below to their short forms (e.g. Kernel::class).
use App\Domain\Guest\Models\Guest;
use App\Domain\Hotel\Models\Hotel;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomType;
use App\Domain\Room\RoomStatus;
use App\Domain\Staff\StaffRole;
use App\Models\User;
use Database\Seeders\HotelSeeder;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

require __DIR__.'/../../backend/vendor/autoload.php';
chdir(__DIR__.'/../../backend');
putenv('APP_ENV=local');

$app = require __DIR__.'/../../backend/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$failures = 0;
$expect = function (string $what, $actual, $expected) use (&$failures) {
    $ok = $actual === $expected;
    printf("%-58s %s\n", $what, $ok ? 'OK' : 'FAIL (got '.var_export($actual, true).', expected '.var_export($expected, true).')');
    if (! $ok) {
        $failures++;
    }
};

// ---- Preflight: the demo dataset must be present ---------------------------

$hotel = Hotel::query()->where('name', 'Sea Breeze Inn')->where('city', 'Kolkata')->first();
if (! $hotel) {
    echo "The demo hotel is missing. Seed first:  php artisan migrate:fresh --seed\n";
    exit(1);
}

$expect('hotels seeded', Hotel::query()->count(), 1);
$expect('staff accounts seeded (one per role)', User::query()->where('hotel_id', $hotel->id)->count(), count(HotelSeeder::STAFF));
$expect('room types seeded', RoomType::query()->count(), 5);
$expect('rooms seeded', Room::query()->count(), 34);
$expect('guest profiles seeded', Guest::query()->count(), 10);
$expect('reservations seeded', Reservation::query()->count(), 4);

$emailByRole = fn (StaffRole $role): string => (current(array_filter(
    HotelSeeder::STAFF,
    fn (array $staff): bool => $staff['role'] === $role,
)) ?: ['email' => ''])['email'];

// Several requests run in one process here. The auth guards are cached
// singletons bound to the first request, so every request must flush them to
// behave like a fresh PHP-FPM worker would (same pattern as smoke-auth.php).
$flush = fn () => $app->make('auth')->forgetGuards();

$call = function (string $method, string $uri, ?string $token = null) use ($kernel, $flush) {
    $flush();

    return $kernel->handle(Request::create($uri, $method, [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_AUTHORIZATION' => $token ? 'Bearer '.$token : '',
    ]));
};

$login = function (string $email) use ($kernel, $flush) {
    $flush();
    // The login throttle persists in the database cache store between runs;
    // reset this script's own counter so repeated smoke runs are independent.
    RateLimiter::clear($email.'|127.0.0.1');

    return $kernel->handle(Request::create('/api/v1/auth/login', 'POST', [
        'email' => $email, 'password' => HotelSeeder::DEMO_PASSWORD,
    ], [], [], ['HTTP_ACCEPT' => 'application/json']));
};

// ---- Receptionist walks the seeded registry and inventory ------------------

$r = $login($emailByRole(StaffRole::Receptionist));
$expect('demo receptionist login -> 200', $r->getStatusCode(), 200);
$data = $r->getData(true);
$token = $data['token'] ?? '';
$expect('login returns the hotel name', $data['user']['hotel']['name'] ?? null, 'Sea Breeze Inn');

$r = $call('GET', '/api/v1/guests?per_page=100', $token);
$expect('guest registry lists all demo profiles', $r->getData(true)['meta']['total'] ?? null, 10);

$r = $call('GET', '/api/v1/guests?filter[search]=Arjun', $token);
$first = $r->getData(true)['data'][0] ?? [];
$expect('returning-guest search finds Arjun Sharma', $first['full_name'] ?? null, 'Arjun Sharma');

$r = $call('GET', '/api/v1/guests/'.($first['uuid'] ?? ''), $token);
$body = $r->getData(true);
$expect('guest profile endpoint -> 200', $r->getStatusCode(), 200);
$expect('profile carries the audit trail', $body['created_by_uuid'] !== null, true);

$r = $call('GET', '/api/v1/guests/00000000-0000-0000-0000-000000000000', $token);
$expect('unknown guest uuid -> 404', $r->getStatusCode(), 404);

$r = $call('GET', '/api/v1/room-types', $token);
$expect('room-type list shows all demo categories', count($r->getData(true)['data'] ?? []), 5);

$r = $call('GET', '/api/v1/rooms?per_page=100', $token);
$expect('room inventory lists every demo room', $r->getData(true)['meta']['total'] ?? null, 34);

$statusNumbers = fn (RoomStatus $status): array => Room::query()
    ->where('status', $status)->orderBy('room_number')->pluck('room_number')->all();
$r = $call('GET', '/api/v1/rooms?filter[status]='.RoomStatus::Cleaning->value, $token);
$expect('cleaning filter matches seeded rooms 306/402', $r->getData(true)['data'] ? array_column($r->getData(true)['data'], 'room_number') : [], $statusNumbers(RoomStatus::Cleaning));
$r = $call('GET', '/api/v1/rooms?filter[status]='.RoomStatus::Maintenance->value, $token);
$expect('maintenance filter matches seeded room 404', array_column($r->getData(true)['data'], 'room_number'), $statusNumbers(RoomStatus::Maintenance));

$twin = RoomType::query()->where('name', 'Standard Twin')->first();
// HasUuids models key on `id` (a uuid column); the API resource exposes the
// same value as `uuid`, so the filter takes the model's id here.
$r = $call('GET', '/api/v1/rooms?filter[room_type]='.$twin->id.'&per_page=100', $token);
$expect('room-type filter matches the 12 demo twins', $r->getData(true)['meta']['total'] ?? null, 12);

$r = $call('GET', '/api/v1/reservations', $token);
$expect('reservations list shows all demo bookings', $r->getData(true)['meta']['total'] ?? null, 4);

// ---- Role matrix spot-checks (no data mutation) -----------------------------

$r = $login($emailByRole(StaffRole::Accountant));
$accountantToken = $r->getData(true)['token'] ?? '';
$r = $call('GET', '/api/v1/guests', $accountantToken);
$expect('accountant is denied the guest registry -> 403', $r->getStatusCode(), 403);

$r = $login($emailByRole(StaffRole::DepartmentStaff));
$departmentToken = $r->getData(true)['token'] ?? '';
$r = $call('GET', '/api/v1/guests', $departmentToken);
$expect('department staff is denied the guest registry -> 403', $r->getStatusCode(), 403);

// ---- Cleanup -----------------------------------------------------------------

// Revoke the smoke tokens so re-runs and rate limits start fresh (the dev
// database is disposable).
DB::table('personal_access_tokens')->whereIn('tokenable_id', DB::table('users')
    ->whereIn('email', array_map($emailByRole, [StaffRole::Receptionist, StaffRole::Accountant, StaffRole::DepartmentStaff]))
    ->pluck('id')->all())->delete();

echo $failures === 0 ? "\nSeeded-dataset smoke: ALL CHECKS PASSED\n" : "\nSeeded-dataset smoke: {$failures} CHECK(S) FAILED\n";
exit($failures === 0 ? 0 : 1);
