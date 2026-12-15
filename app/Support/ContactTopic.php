<?php

namespace App\Support;

/**
 * Topics of the public contact form (Phase 3). Each topic has its own routing
 * email in Settings; an empty routing email falls back to the contact email.
 */
enum ContactTopic: string
{
    case General = 'general';
    case Opportunities = 'opportunities';
    case TalentNetwork = 'talent_network';
    case GermanLessons = 'german_lessons';
    case DataProtection = 'data_protection';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return __("admin.contact_topics.{$this->value}");
    }

    /** Label shown to visitors on the contact form (Phase 3). */
    public function publicLabel(): string
    {
        return __("contact.topics.{$this->value}");
    }
}
