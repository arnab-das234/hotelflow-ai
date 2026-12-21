<?php

// End-to-end smoke test of the staff authentication slice against the local
// PostgreSQL database. Boots the real application (routes, middleware, auth),
// issues requests through the HTTP kernel, and prints the observed results.
//
// Usage: source scripts/dev/env.sh && cd backend && php ../scripts/dev/smoke-auth.php

require __DIR__.'/../../backend/vendor/autoload.php';
chdir(__DIR__.'/../../backend');
putenv('APP_ENV=local');

$app = require __DIR__.'/../../backend/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Staff\StaffRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

$failures = 0;
$expect = function (string $what, int $status, int $expected) use (&$failures) {
    printf("%-52s %s (%d, expected %d)\n", $what, $status === $expected ? 'OK' : 'FAIL', $status, $expected);
    if ($status !== $expected) {
        $failures++;
    }
};

// Fixture: one hotel and one active administrator, idempotent by email.
$hotel = Hotel::query()->first() ?? Hotel::factory()->create();
$user = User::query()->updateOrCreate(
    ['email' => 'admin@seabreezeinn.example'],
    ['password' => 'smoke-password', 'name' => 'Smoke Administrator', 'role' => StaffRole::Administrator, 'hotel_id' => $hotel->id, 'is_active' => true],
);

// The login throttle persists in the database cache store between runs; reset
// this script's own counter so repeated smoke runs are independent.
Illuminate\Support\Facades\RateLimiter::clear('admin@seabreezeinn.example|127.0.0.1');

// Several requests run in one process here. The auth guards are cached
// singletons bound to the first request, so every request must flush them to
// behave like a fresh PHP-FPM worker would.
$flush = fn () => $app->make('auth')->forgetGuards();

$login = function (string $email, string $password) use ($kernel, $flush) {
    $flush();

    return $kernel->handle(
        Request::create('/api/v1/auth/login', 'POST', ['email' => $email, 'password' => $password], [], [], ['HTTP_ACCEPT' => 'application/json'])
    );
};

$expect('login with wrong password -> 422', $login($user->email, 'wrong-password')->getStatusCode(), 422);

$r = $login($user->email, 'smoke-password');
$expect('login with correct password -> 200', $r->getStatusCode(), 200);
$data = $r->getData(true);
$token = $data['token'] ?? '';
$authed = function (string $method, string $uri) use ($kernel, $flush, $token) {
    $flush();

    return $kernel->handle(
        Request::create($uri, $method, [], [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token])
    );
};

echo "    role: ", $data['user']['role'] ?? '?', ", uuid: ", $data['user']['uuid'] ?? '?', ", hotel: ", $data['user']['hotel']['name'] ?? '?', PHP_EOL;

$expect('me with token -> 200', $authed('GET', '/api/v1/auth/me')->getStatusCode(), 200);
$expect('logout -> 200', $authed('POST', '/api/v1/auth/logout')->getStatusCode(), 200);
$expect('me with revoked token -> 401', $authed('GET', '/api/v1/auth/me')->getStatusCode(), 401);

$r = $kernel->handle(Request::create('/api/v1/health', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']));
$expect('health -> 200', $r->getStatusCode(), 200);

// Cleanup so re-runs and rate limits start fresh (dev database is disposable).
DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->delete();

exit($failures === 0 ? 0 : 1);
