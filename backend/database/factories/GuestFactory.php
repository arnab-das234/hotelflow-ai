<?php

namespace Database\Factories;

use App\Domain\Guest\Models\Guest;
use App\Domain\Hotel\Models\Hotel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guest>
 */
class GuestFactory extends Factory
{
    protected $model = Guest::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'hotel_id' => Hotel::factory(),
            'full_name' => fake()->name(),
            // A plausible Indian mobile number; two digits for the country
            // code, then a ten-digit number starting with a realistic prefix.
            'phone' => '+91 '.fake()->numerify('9#########'),
            'email' => fake()->unique()->safeEmail(),
            'whatsapp_number' => null,
            'identity_document_type' => null,
            'identity_document_reference' => null,
            'whatsapp_consent' => false,
            'whatsapp_consent_at' => null,
        ];
    }

    /**
     * The guest consented to WhatsApp communication (FR-02).
     */
    public function withWhatsappConsent(): static
    {
        return $this->state(fn (): array => [
            'whatsapp_consent' => true,
            'whatsapp_consent_at' => now(),
        ]);
    }

    /**
     * The guest profile carries an identity-document reference (FR-02).
     */
    public function withIdentityDocument(): static
    {
        return $this->state(fn (): array => [
            'identity_document_type' => 'Aadhaar',
            // Aadhaar is a 12-digit number; the column allows 64 characters so
            // spaced groups or other document shapes pass validation too.
            'identity_document_reference' => fake()->numerify('############'),
        ]);
    }
}
