<?php

use App\Support\Content\PeopleImages;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
| Phase 11 change: the admin sign-in pages (/admin/login and the password
| reset pages) no longer show a stock photo of people, like the talent
| sign-in pages. A photo from the "People · " set is cleared; a photo an
| editor picked from elsewhere in the media library is kept.
| Runs with `php artisan migrate`.
*/
return new class extends SettingsMigration
{
    public function up(): void
    {
        $people = DB::table('media_assets')
            ->where('title', 'like', PeopleImages::TITLE_PREFIX.'%')
            ->pluck('id')
            ->all();

        $this->migrator->update('site.auth_image_admin', fn ($id) => in_array($id, $people, true) ? null : $id);
    }
};
