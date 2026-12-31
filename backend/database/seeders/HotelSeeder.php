<?php

namespace Database\Seeders;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Staff\StaffRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The demo hotel and one staff account per role (FR-08), so every persona
 * from docs/prd.md can log in locally and see the role-based behaviour
 * (policies, hotel scoping) with real data.
 *
 * Credentials are printed by DatabaseSeeder. Everything is development-only
 * demo data: the emails use the reserved `.test` domain and the password is
 * the word "password" — never reuse any of this outside a local sandbox.
 *
 * The seeder is re-runnable: `firstOrCreate` on the hotel's name+city and on
 * each account's (unique) email means `php artisan db:seed` can be run again
 * without hitting unique constraints or duplicating rows.
 */
class HotelSeeder extends Seeder
{
    /**
     * The shared demo password. The model's `hashed` cast performs the
     * bcrypt hashing, so the plaintext is never stored.
     */
    public const DEMO_PASSWORD = 'password';

    /**
     * The demo front-desk login. GuestSeeder stamps demo guests as created by
     * this account (FR-14 audit trail); DatabaseSeeder prints it as the
     * try-it-out example.
     */
    public const RECEPTIONIST_EMAIL = 'receptionist@hotelflow.test';

    /**
     * One account per StaffRole. The receptionist email is reused by
     * GuestSeeder as the `created_by` stamp on demo guest profiles and by
     * scripts/dev/smoke-seed.php as the login for the seeded-data smoke run.
     * Public so local scripts derive the demo emails from this single list.
     */
    public const STAFF = [
        ['name' => 'Aarav Kapoor', 'email' => 'admin@hotelflow.test', 'role' => StaffRole::Administrator],
        ['name' => 'Neha Verma', 'email' => 'manager@hotelflow.test', 'role' => StaffRole::Manager],
        ['name' => 'Rahul Ghosh', 'email' => self::RECEPTIONIST_EMAIL, 'role' => StaffRole::Receptionist],
        ['name' => 'Suresh Yadav', 'email' => 'housekeeping@hotelflow.test', 'role' => StaffRole::DepartmentStaff],
        ['name' => 'Pooja Malhotra', 'email' => 'accountant@hotelflow.test', 'role' => StaffRole::Accountant],
    ];

    public function run(): void
    {
        $hotel = Hotel::query()->firstOrCreate(
            ['name' => 'Sea Breeze Inn', 'city' => 'Kolkata'],
            [
                'legal_name' => 'Sea Breeze Hospitality Pvt Ltd',
                'gstin' => '19AABCS1429P1ZV',
                'address_line1' => '12 Marine Drive',
                'address_line2' => null,
                'state' => 'West Bengal',
                'postal_code' => '700001',
                'country' => 'India',
                'phone' => '+91 33 4000 1234',
                'email' => 'front.desk@seabreezeinn.example',
                'whatsapp_number' => '+91 90000 12345',
                'currency' => 'INR',
                'timezone' => 'Asia/Kolkata',
                'settings' => [],
            ],
        );

        foreach (self::STAFF as ['name' => $name, 'email' => $email, 'role' => $role]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'hotel_id' => $hotel->id,
                    'name' => $name,
                    'password' => self::DEMO_PASSWORD,
                    'role' => $role,
                    'is_active' => true,
                ],
            );

            // Not in $fillable by design (registration flows set it explicitly,
            // never request input), so it cannot ride through firstOrCreate.
            if (is_null($user->email_verified_at)) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
        }

        $this->command->table(
            ['Role', 'Email', 'Password'],
            array_map(
                fn (array $staff): array => [$staff['role']->value, $staff['email'], self::DEMO_PASSWORD],
                self::STAFF,
            ),
        );
    }
}
