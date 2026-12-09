<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PlatformSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'site_name',
        'tagline',
        'support_email',
        'admin_alert_email',
        'login_heading',
        'login_subheading',
        'footer_text',
        'logo_path',
        'favicon_path',
        'whatsapp_enabled',
        'whatsapp_phone',
        'whatsapp_position',
        'whatsapp_hover_text',
        'whatsapp_default_message',
        'email_notifications',
        'meet_join_early_minutes',
        'document_max_kb',
        'assistant_enabled',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'whatsapp_enabled' => 'boolean',
            'email_notifications' => 'array',
            'meet_join_early_minutes' => 'integer',
            'document_max_kb' => 'integer',
            'assistant_enabled' => 'boolean',
        ];
    }

    public function logoUrl(): string
    {
        // Root-relative so logos keep working after domain changes (APP_URL / config cache).
        if (filled($this->logo_path) && Storage::disk('public')->exists($this->logo_path)) {
            return '/storage/'.ltrim((string) $this->logo_path, '/');
        }

        return '/logo.webp';
    }

    public function faviconUrl(): string
    {
        if (filled($this->favicon_path) && Storage::disk('public')->exists($this->favicon_path)) {
            return '/storage/'.ltrim((string) $this->favicon_path, '/');
        }

        return '/favicon.png';
    }
}
