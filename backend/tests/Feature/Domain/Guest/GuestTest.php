<?php

namespace Tests\Feature\Domain\Guest;

use App\Domain\Guest\Models\Guest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestTest extends TestCase
{
    use RefreshDatabase;

    public function test_uses_a_uuid_primary_key(): void
    {
        $guest = Guest::factory()->create();

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/',
            $guest->id,
        );
        $this->assertDatabaseHas('guests', ['id' => $guest->id]);
    }

    public function test_belongs_to_a_hotel_and_a_recording_staff_member(): void
    {
        $staff = User::factory()->create();
        $guest = Guest::factory()->withIdentityDocument()->create(['hotel_id' => $staff->hotel_id]);
        // The factory leaves created_by empty (a guest may also originate
        // from a future self-registration flow); stamp it here explicitly.
        $guest->forceFill(['created_by' => $staff->uuid])->save();

        $this->assertTrue($guest->creator->is($staff));
        $this->assertTrue($guest->hotel->is($staff->hotel));
        $this->assertSame('Aadhaar', $guest->identity_document_type);
    }

    public function test_casts_whatsapp_consent_to_boolean(): void
    {
        $consenting = Guest::factory()->withWhatsappConsent()->create();

        $this->assertTrue($consenting->fresh()->whatsapp_consent);
        $this->assertNotNull($consenting->fresh()->whatsapp_consent_at);

        $default = Guest::factory()->create();

        $this->assertFalse($default->fresh()->whatsapp_consent);
        $this->assertNull($default->fresh()->whatsapp_consent_at);
    }
}
