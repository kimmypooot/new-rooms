<?php

namespace App\Enums;

/**
 * A staff member's ROOMS role. The values are the `application_roles.code`
 * that IMIS sends at sign-in; IMIS is the only place they are granted.
 * They follow the legacy `system_access.rooms` levels (User, Admin; the legacy
 * SuperAdmin level is an Admin here).
 */
enum UserRole: string
{
    /** Edits every record, and sees the division's internal sections. */
    case Admin = 'admin';

    /** Reads the shared archives; the division's internal sections are hidden. */
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::User => 'User',
        };
    }
}
