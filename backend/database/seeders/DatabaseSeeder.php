<?php

namespace Database\Seeders;

use App\Domain\Guest\Models\Guest;
use App\Domain\Hotel\Models\Hotel;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomType;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Seeds the demo dataset used for local development: the hotel, one staff
 * account per role, the room inventory and a set of guest profiles. Run it
 * after migrating:
 *
 *     php artisan migrate --seed          # or migrate:fresh --seed to start over
 *
 * Every child seeder is re-runnable (`firstOrCreate` on natural keys), so a
 * plain `php artisan db:seed` on an already-seeded database fills gaps
 * instead of failing.
 *
 * The seeders are development-only by design: they create known demo logins
 * (password "password") and fake guest PII. In production the run is refused
 * — a real hotel system must never contain predictable staff credentials.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException(
                'Refusing to seed in production: the demo dataset contains known staff logins.'
                .' Run the individual seeders manually if you truly intend this.',
            );
        }

        $this->call([
            HotelSeeder::class,
            RoomInventorySeeder::class,
            GuestSeeder::class,
            ReservationSeeder::class,
        ]);

        // The demo hotel is what every seeded record belongs to; the counts
        // are printed so a developer can sanity-check the dataset at a glance.
        $hotel = Hotel::query()->where('name', 'Sea Breeze Inn')->firstOrFail();

        $this->command->newLine();
        $this->command->table(
            ['Table', 'Rows'],
            [
                ['hotels', Hotel::query()->count()],
                ['users (staff)', User::query()->count()],
                ['room_types', RoomType::query()->count()],
                ['rooms', Room::query()->count()],
                ['guests', Guest::query()->count()],
                ['reservations', Reservation::query()->count()],
            ],
        );
        $this->command->info(sprintf(
            'Demo dataset ready for "%s" (hotel %s).',
            $hotel->name,
            $hotel->id,
        ));
        // One line, no trailing backslash: a backslash before the closing
        // style tag makes Symfony print the tag literally.
        $this->command->info(sprintf(
            'Try: curl -s -X POST http://127.0.0.1:8000/api/v1/auth/login -H "Accept: application/json" -H "Content-Type: application/json" -d \'{"email":"%s","password":"%s"}\'',
            HotelSeeder::RECEPTIONIST_EMAIL,
            HotelSeeder::DEMO_PASSWORD,
        ));
    }
}
