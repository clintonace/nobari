<?php

namespace App\Listeners;

use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

/**
 * Records an uploaded image's width and height, so every <img> can carry
 * width/height attributes (no layout shift) and srcset never offers a
 * variant wider than the original. Registered by event discovery.
 */
class StoreImageDimensions
{
    public function handle(MediaHasBeenAddedEvent $event): void
    {
        $media = $event->media;

        if (! str_starts_with((string) $media->mime_type, 'image/')) {
            return;
        }

        $size = @getimagesize($media->getPath());

        if (! $size) {
            return;
        }

        $media->setCustomProperty('width', $size[0]);
        $media->setCustomProperty('height', $size[1]);
        $media->saveQuietly();
    }
}
