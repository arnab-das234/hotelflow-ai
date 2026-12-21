<?php

namespace App\Domain\Staff;

/**
 * Staff roles for the single-hotel platform. The names follow the personas in
 * docs/prd.md. Authorization maps these to abilities; see docs/rules.md R16
 * for which actions stay restricted regardless of role.
 */
enum StaffRole: string
{
    case Administrator = 'administrator';
    case Manager = 'manager';
    case Receptionist = 'receptionist';
    case DepartmentStaff = 'department_staff';
    case Accountant = 'accountant';
}
