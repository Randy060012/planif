<?php

namespace App\Enums;

/**
 * Codes des contrôles d'une affectation (TRD, section 5.2).
 */
enum ShiftIssueCode: string
{
    case Overlap = 'OVERLAP';
    case CrossBusiness = 'CROSS_BUSINESS';
    case BusinessInactive = 'BUSINESS_INACTIVE';
    case SiteInactive = 'SITE_INACTIVE';
    case EmployeeUnavailable = 'EMPLOYEE_UNAVAILABLE';
    case InvalidRange = 'INVALID_RANGE';
    case QuotaBlocking = 'QUOTA_BLOCKING';
    case QuotaExceeded = 'QUOTA_EXCEEDED';
    case DailyMax = 'DAILY_MAX';
    case RestMin = 'REST_MIN';
    case Travel = 'TRAVEL';
    case BreakMin = 'BREAK_MIN';

    public function isBlocking(): bool
    {
        return ! in_array($this, [self::QuotaExceeded, self::DailyMax, self::RestMin, self::Travel, self::BreakMin], true);
    }

    /** Libellé du badge. */
    public function label(): string
    {
        return match ($this) {
            self::QuotaExceeded, self::QuotaBlocking => 'Dépassement',
            self::DailyMax => 'Durée',
            self::RestMin => 'Repos',
            self::Travel => 'Trajet',
            self::BreakMin => 'Pause',
            default => 'Conflit',
        };
    }

    public function kind(): string
    {
        return in_array($this->label(), ['Conflit', 'Dépassement'], true) ? 'danger' : 'warning';
    }

    public function symbol(): string
    {
        return match ($this->label()) {
            'Conflit' => '✕',
            'Dépassement' => '■',
            default => '▲',
        };
    }
}
