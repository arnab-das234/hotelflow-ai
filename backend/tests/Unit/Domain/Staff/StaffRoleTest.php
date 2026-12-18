<?php

namespace Tests\Unit\Domain\Staff;

use App\Domain\Staff\StaffRole;
use PHPUnit\Framework\TestCase;

class StaffRoleTest extends TestCase
{
    public function test_role_values_match_the_documented_names(): void
    {
        $this->assertSame([
            'administrator',
            'manager',
            'receptionist',
            'department_staff',
            'accountant',
        ], array_map(static fn (StaffRole $role) => $role->value, StaffRole::cases()));
    }

    public function test_roles_are_created_from_their_database_value(): void
    {
        $this->assertSame(StaffRole::DepartmentStaff, StaffRole::from('department_staff'));
        $this->assertNull(StaffRole::tryFrom('superuser'));
    }
}
