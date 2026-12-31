<?php

namespace Database\Seeders;

use App\Domain\Guest\Models\Guest;
use App\Domain\Hotel\Models\Hotel;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo guest profiles for the seeded hotel (FR-02): ten returning-guest style
 * profiles a front desk would have on file — some with identity documents,
 * some with WhatsApp consent, a few bare contact profiles.
 *
 * Deterministic (no faker) so docs and examples can reference exact records;
 * the phone numbers are in a reserved-looking +91 block. Phones are
 * deliberately not unique per hotel (assumption A-13), so the seeder keys on
 * `(hotel_id, phone)` to stay re-runnable without implying uniqueness.
 *
 * `created_by` is stamped to the demo receptionist (HotelSeeder), mirroring
 * the audit trail the create endpoint builds (FR-14).
 */
class GuestSeeder extends Seeder
{
    /**
     * @var list<array{full_name: string, phone: string, email: string, document: array{string, string}|null, whatsapp_consent: bool}>
     */
    private const GUESTS = [
        ['full_name' => 'Arjun Sharma', 'phone' => '+91 98300 11223', 'email' => 'arjun.sharma@example.com', 'document' => ['Aadhaar', '4329 8765 1023'], 'whatsapp_consent' => true],
        ['full_name' => 'Priya Banerjee', 'phone' => '+91 98301 22334', 'email' => 'priya.banerjee@example.com', 'document' => ['PAN', 'ABTPB7841K'], 'whatsapp_consent' => false],
        ['full_name' => 'Rohan Mehta', 'phone' => '+91 98302 33445', 'email' => 'rohan.mehta@example.com', 'document' => null, 'whatsapp_consent' => false],
        ['full_name' => 'Ananya Iyer', 'phone' => '+91 98303 44556', 'email' => 'ananya.iyer@example.com', 'document' => ['Aadhaar', '8451 2390 8765'], 'whatsapp_consent' => true],
        ['full_name' => 'Vikram Singh', 'phone' => '+91 98304 55667', 'email' => 'vikram.singh@example.com', 'document' => ['Driving Licence', 'WB-0120210034567'], 'whatsapp_consent' => false],
        ['full_name' => 'Sneha Das', 'phone' => '+91 98305 66778', 'email' => 'sneha.das@example.com', 'document' => null, 'whatsapp_consent' => true],
        ['full_name' => 'Kabir Khan', 'phone' => '+91 98306 77889', 'email' => 'kabir.khan@example.com', 'document' => null, 'whatsapp_consent' => false],
        ['full_name' => 'Meera Nair', 'phone' => '+91 98307 88990', 'email' => 'meera.nair@example.com', 'document' => ['Aadhaar', '9021 3487 5611'], 'whatsapp_consent' => true],
        ['full_name' => 'Aditya Roy', 'phone' => '+91 98308 99001', 'email' => 'aditya.roy@example.com', 'document' => null, 'whatsapp_consent' => false],
        ['full_name' => 'Ishita Bose', 'phone' => '+91 98309 00112', 'email' => 'ishita.bose@example.com', 'document' => ['PAN', 'AJQPB9921D'], 'whatsapp_consent' => false],
    ];

    public function run(): void
    {
        $hotel = Hotel::query()->where('name', 'Sea Breeze Inn')->where('city', 'Kolkata')->firstOrFail();

        // The audit-trail author: the demo receptionist created by HotelSeeder.
        // Guests still seed (with a null created_by) if HotelSeeder has not run,
        // because each seeder must be able to run on its own.
        $receptionist = User::query()->where('email', HotelSeeder::RECEPTIONIST_EMAIL)->first();

        $consented = 0;
        $documented = 0;

        foreach (self::GUESTS as ['full_name' => $fullName, 'phone' => $phone, 'email' => $email, 'document' => $document, 'whatsapp_consent' => $consent]) {
            $guest = Guest::query()->firstOrCreate(
                ['hotel_id' => $hotel->id, 'phone' => $phone],
                [
                    'full_name' => $fullName,
                    'email' => $email,
                    // The WhatsApp number is only stored once the guest
                    // consented to the channel (FR-02).
                    'whatsapp_number' => $consent ? $phone : null,
                    'identity_document_type' => $document[0] ?? null,
                    'identity_document_reference' => $document[1] ?? null,
                    'whatsapp_consent' => $consent,
                    'whatsapp_consent_at' => $consent ? now() : null,
                ],
            );

            // `created_by` is deliberately not fillable (the API flow stamps it
            // server-side, never from request input). The seeder is the trusted
            // author, so it writes the audit trail explicitly.
            if (filled($receptionist?->uuid) && $guest->created_by !== $receptionist->uuid) {
                $guest->forceFill(['created_by' => $receptionist->uuid])->save();
            }

            $consented += $guest->whatsapp_consent ? 1 : 0;
            $documented += filled($guest->identity_document_reference) ? 1 : 0;
        }

        $this->command->info(sprintf('%d guest profiles: %d with WhatsApp consent, %d with an identity document on file.', count(self::GUESTS), $consented, $documented));
    }
}
