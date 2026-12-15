<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Phase 11 addition: every status an application has had, with the time it
| moved there (App\Models\ApplicationStatusChange). The candidate sees this
| history on "My applications", also once the application has ended, so it
| is kept for as long as the application exists, separate from the activity
| log, which may be cleaned.
|
| Existing applications get their history from the activity log (the
| "recruitment" entries the Application model writes); one without entries
| gets its current status. Runs with `php artisan migrate`.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('status', 32);
            $table->timestamp('changed_at');

            $table->index(['application_id', 'changed_at']);
        });

        DB::table('applications')->orderBy('id')->each(function (object $application) {
            $rows = [];
            $add = function (?string $status, mixed $at) use (&$rows, $application) {
                if ($status !== null && $status !== '' && ($rows === [] || end($rows)['status'] !== $status)) {
                    $rows[] = ['application_id' => $application->id, 'status' => $status, 'changed_at' => $at];
                }
            };

            $logs = DB::table('activity_log')
                ->where('subject_type', 'App\Models\Application')
                ->where('subject_id', $application->id)
                ->orderBy('id')
                ->get(['event', 'properties', 'created_at']);

            foreach ($logs as $log) {
                $properties = json_decode((string) $log->properties, true) ?: [];

                if ($rows === [] && $log->event !== 'created') {
                    $add($properties['old']['status'] ?? null, $application->applied_at ?? $log->created_at);
                }

                $add($properties['attributes']['status'] ?? null, $log->created_at);
            }

            // The current status is always the last one.
            $add($application->status, $application->status_changed_at ?? $application->applied_at ?? now());

            DB::table('application_status_changes')->insert($rows);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_status_changes');
    }
};
