<?php

namespace App\Console\Commands;

use App\Support\Content\PeopleImages;
use Illuminate\Console\Command;

/**
 * Adds the photos of people (background removed) to the media library and
 * places them in the homepage's German lessons section where no image is
 * chosen yet (Phase 11 addition). Safe to run again: nothing is added twice
 * and images an editor chose are kept.
 */
class AddPeopleImages extends Command
{
    protected $signature = 'content:people-images';

    protected $description = 'Add the photos of people to the media library and place them on the site';

    public function handle(): int
    {
        $ids = PeopleImages::import();
        $filled = PeopleImages::place($ids);

        $this->components->info(count($ids).' photos in the media library; '.$filled.' places filled.');

        return self::SUCCESS;
    }
}
