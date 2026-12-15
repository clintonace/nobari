<?php

namespace App\Support\Careers;

/**
 * Labels for careers enums from lang/{locale}/careers.php, used on the
 * public site and in the admin alike.
 */
trait HasPublicLabels
{
    abstract protected static function labelKey(): string;

    public function label(?string $locale = null): string
    {
        return __(static::labelKey().'.'.$this->value, [], $locale);
    }

    /** @return array<string, string> */
    public static function options(?string $locale = null): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label($locale)])->all();
    }
}
