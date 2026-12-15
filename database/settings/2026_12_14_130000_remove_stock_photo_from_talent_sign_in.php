<?php

use App\Support\Content\PeopleImages;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
| Phase 11 change: the talent sign-in pages (/account/login and the password
| pages) no longer show a stock photo of people; they show the NOBARI panel
| instead (partials/auth-showcase). A photo from the "People · " set is
| cleared; a photo an editor picked from elsewhere in the media library is
| kept. The admin sign-in photo is not touched. Runs with `php artisan migrate`.
*/
return new class extends SettingsMigration
{
    public function up(): void
    {
        $people = DB::table('media_assets')
            ->where('title', 'like', PeopleImages::TITLE_PREFIX.'%')
            ->pluck('id')
            ->all();

        $this->migrator->update('site.auth_image_talent', fn ($id) => in_array($id, $people, true) ? null : $id);
    }
};
