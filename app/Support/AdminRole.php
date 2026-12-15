<?php

namespace App\Support;

/**
 * The staff roles of the admin dashboard (spatie/laravel-permission, guard "web").
 *
 * super_admin      everything, including Settings and role management
 * content_editor   CMS content (Phase 3)
 * recruiter        careers and candidates (Phases 4, 6, 8)
 */
enum AdminRole: string
{
    case SuperAdmin = 'super_admin';
    case ContentEditor = 'content_editor';
    case Recruiter = 'recruiter';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return __("admin.roles.{$this->value}");
    }
}
