<?php

namespace App\Enums;

enum AdminRole: string
{
    case Super = 'super';
    case Support = 'support';

    public function label(): string
    {
        return match ($this) {
            self::Super => 'Super Admin',
            self::Support => 'Support Staff',
        };
    }

    /**
     * Full website CMS (pages, FAQs, blog, front editor).
     */
    public function canManageCms(): bool
    {
        return $this === self::Super;
    }

    /**
     * Platform branding / settings.
     */
    public function canManageSettings(): bool
    {
        return $this === self::Super;
    }

    /**
     * Custom field definitions.
     */
    public function canManageCustomFields(): bool
    {
        return $this === self::Super;
    }

    /**
     * Create/edit/deactivate Support Staff accounts.
     */
    public function canManageStaff(): bool
    {
        return $this === self::Super;
    }

    /**
     * View sensitive audit trail.
     */
    public function canViewAuditLogs(): bool
    {
        return $this === self::Super;
    }

    /**
     * Download CSV/PDF data exports (users, sessions, applications, reports).
     */
    public function canExportData(): bool
    {
        return $this === self::Super;
    }

    /**
     * View system / QA health (env, build budget, queue, checklist).
     */
    public function canViewSystemHealth(): bool
    {
        return $this === self::Super;
    }
}
