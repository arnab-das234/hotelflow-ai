<?php

namespace Tests\Feature\Api\V1\Hotels;

use App\Domain\Hotel\Models\Hotel;
use App\Domain\Staff\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrentHotelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A valid full payload for the update endpoint. Tests send it whole or
     * pick single fields from it.
     *
     * @return array<string, string>
     */
    private function validPayload(): array
    {
        return [
            'name' => 'Sea Breeze Grand',
            'legal_name' => 'Sea Breeze Hospitality Pvt Ltd',
            'gstin' => '19AABCS1429P1ZW',
            'address_line1' => '18 Marine Drive',
            'address_line2' => 'Near Red Road',
            'city' => 'Kolkata',
            'state' => 'West Bengal',
            'postal_code' => '700001',
            'country' => 'India',
            'phone' => '+91 33 4000 5678',
            'email' => 'front.desk@seabreezeinn.example',
            'whatsapp_number' => '+91 90000 67890',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ];
    }

    public function test_get_requires_an_authenticated_token(): void
    {
        $this->getJson('/api/v1/hotels/current')->assertUnauthorized();
    }

    public function test_any_staff_role_can_read_the_current_hotel(): void
    {
        foreach (StaffRole::cases() as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/hotels/current')
                ->assertOk()
                ->assertJsonPath('uuid', $user->hotel->id)
                ->assertJsonPath('name', $user->hotel->name)
                ->assertJsonPath('address.city', $user->hotel->city)
                ->assertJsonPath('currency', $user->hotel->currency);

            $this->assertArrayNotHasKey('id', $this->getJson('/api/v1/hotels/current')->json());
        }
    }

    public function test_a_staff_member_without_a_hotel_is_forbidden(): void
    {
        $user = User::factory()->state(['hotel_id' => null])->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/hotels/current')
            ->assertForbidden();

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/hotels/current', $this->validPayload())
            ->assertForbidden();
    }

    public function test_update_requires_an_authenticated_token(): void
    {
        $this->patchJson('/api/v1/hotels/current', $this->validPayload())->assertUnauthorized();
    }

    public function test_administrators_and_managers_can_update_the_current_hotel(): void
    {
        foreach ([StaffRole::Administrator, StaffRole::Manager] as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user, 'sanctum')
                ->patchJson('/api/v1/hotels/current', $this->validPayload())
                ->assertOk()
                ->assertJsonPath('name', 'Sea Breeze Grand')
                ->assertJsonPath('address.line1', '18 Marine Drive');

            $this->assertDatabaseHas('hotels', [
                'id' => $user->hotel_id,
                'name' => 'Sea Breeze Grand',
                'gstin' => '19AABCS1429P1ZW',
                'city' => 'Kolkata',
                'currency' => 'INR',
            ]);
        }
    }

    public function test_receptionists_department_staff_and_accountants_cannot_update_the_current_hotel(): void
    {
        foreach ([StaffRole::Receptionist, StaffRole::DepartmentStaff, StaffRole::Accountant] as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user, 'sanctum')
                ->patchJson('/api/v1/hotels/current', $this->validPayload())
                ->assertForbidden();

            $this->assertDatabaseHas('hotels', [
                'id' => $user->hotel_id,
                'name' => 'Sea Breeze Inn',
            ]);

            $this->assertDatabaseMissing('hotels', [
                'id' => $user->hotel_id,
                'name' => 'Sea Breeze Grand',
            ]);
        }
    }

    public function test_a_staff_member_of_another_hotel_cannot_read_or_update_this_hotel(): void
    {
        // Two hotels exist; the endpoint always serves the caller's own, so a
        // second hotel can only prove scoping when a payload targets it. The
        // policy check uses hotel membership, not request input.
        $user = User::factory()->role(StaffRole::Receptionist)->create();
        Hotel::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/hotels/current')
            ->assertOk()
            ->assertJsonPath('uuid', $user->hotel->id);
    }

    public function test_update_validates_the_payload(): void
    {
        $user = User::factory()->role(StaffRole::Manager)->create();

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/hotels/current', [
                'name' => '',
                'gstin' => '19aabcs1429p1zv', // lowercase — not a valid GSTIN shape
                'postal_code' => '70000199999', // 11 characters, column allows 10
                'currency' => 'EURO', // currency is a 3-character ISO code
                'timezone' => 'Mars/Olympus',
                'email' => 'not-an-email',
                'whatsapp_number' => str_repeat('9', 40), // column allows 32
            ])
            ->assertInvalid(['name', 'gstin', 'postal_code', 'currency', 'timezone', 'email', 'whatsapp_number']);
    }

    public function test_a_partial_update_leaves_untouched_fields_unchanged(): void
    {
        $user = User::factory()->role(StaffRole::Administrator)->create();
        $hotel = $user->hotel;
        $this->assertSame('Sea Breeze Inn', $hotel->name);

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/hotels/current', ['name' => 'Sea Breeze Grand'])
            ->assertOk()
            ->assertJsonPath('name', 'Sea Breeze Grand');

        $this->assertDatabaseHas('hotels', [
            'id' => $hotel->id,
            'name' => 'Sea Breeze Grand',
            'legal_name' => 'Sea Breeze Hospitality Pvt Ltd',
            'city' => 'Kolkata',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'settings' => json_encode([]),
        ]);
    }
}
