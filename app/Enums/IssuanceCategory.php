<?php

namespace App\Enums;

/**
 * The seven kinds of issuance ROOMS keeps. The values are the legacy
 * `rood_reference_type.id`, so imported rows keep their category.
 */
enum IssuanceCategory: int
{
    case Recruitment = 1;
    case Awa = 2;
    case Attendance = 3;
    case Memorandum = 4;
    case Orders = 5;
    case Training = 6;
    case Welfare = 7;

    public function label(): string
    {
        return match ($this) {
            self::Recruitment => 'Competency-Based Recruitment and Promotion Issuances',
            self::Awa => 'Policies on Alternative Work Arrangements (AWA)',
            self::Attendance => 'Policies on Attendance and Leave Administration',
            self::Memorandum => 'Regional Office Memorandum',
            self::Orders => 'Regional Office Orders',
            self::Training => 'Training Related Issuances',
            self::Welfare => "Welfare Fund and Employees' Benefits Related Issuances",
        };
    }

    /** The subtitle under the page title. */
    public function description(): string
    {
        return match ($this) {
            self::Recruitment => 'Manage and view competency-based recruitment and promotion issuances',
            self::Awa => 'Manage and view issuances on policies on Alternative Work Arrangements (AWA)',
            self::Attendance => 'Manage and view issuances on policies on attendance and leave administration',
            self::Memorandum => 'Manage and view Regional Office Memoranda',
            self::Orders => 'Manage and view Regional Office Orders',
            self::Training => 'Manage and view training related issuances',
            self::Welfare => "Manage and view welfare fund and employees' benefits related issuances",
        };
    }

    /** The page's address and `Modules` key suffix. */
    public function slug(): string
    {
        return match ($this) {
            self::Recruitment => 'competency-based-recruitment-and-promotion',
            self::Awa => 'alternative-work-arrangements',
            self::Attendance => 'attendance-and-leave-administration',
            self::Memorandum => 'regional-office-memorandum',
            self::Orders => 'regional-office-orders',
            self::Training => 'training-related',
            self::Welfare => 'welfare-fund-and-employees-benefits',
        };
    }

    /** The folder the category's files are kept in (the legacy upload folders). */
    public function folder(): string
    {
        return $this->label();
    }

    public function icon(): string
    {
        return match ($this) {
            self::Recruitment => 'users',
            self::Awa => 'home',
            self::Attendance => 'calendar',
            self::Memorandum => 'documentText',
            self::Orders => 'clipboard',
            self::Training => 'archive',
            self::Welfare => 'shield',
        };
    }

    public function moduleKey(): string
    {
        return 'issuances.'.$this->slug();
    }

    public function path(): string
    {
        return '/issuances/'.$this->slug();
    }

    public static function fromSlug(string $slug): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->slug() === $slug) {
                return $case;
            }
        }

        return null;
    }
}
