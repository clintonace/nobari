<?php

namespace App\Listeners;

use Spatie\LaravelSettings\Events\SavingSettings;

/**
 * Writes every settings change to the activity log (log name "settings"),
 * with the old and new value of each changed field, and who made it.
 * Listens to the settings package itself, so changes from anywhere are caught.
 *
 * Registered by Laravel's event discovery (typed handle method in app/Listeners).
 */
class LogSettingsChanges
{
    public const LOG = 'settings';

    public function handle(SavingSettings $event): void
    {
        $old = $event->originalValues?->all() ?? [];
        $new = $event->properties->all();

        $changed = array_keys(array_filter(
            $new,
            fn (mixed $value, string $key) => ! array_key_exists($key, $old) || $old[$key] != $value,
            ARRAY_FILTER_USE_BOTH,
        ));

        if ($changed === []) {
            return;
        }

        $logger = activity(self::LOG)
            ->event('updated')
            ->withProperties([
                'group' => $event->settings::group(),
                'old' => array_intersect_key($old, array_flip($changed)),
                'attributes' => array_intersect_key($new, array_flip($changed)),
            ]);

        if ($user = auth()->user()) {
            $logger->causedBy($user);
        }

        $logger->log('settings_updated');
    }
}
