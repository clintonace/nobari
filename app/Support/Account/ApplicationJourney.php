<?php

namespace App\Support\Account;

use App\Models\Application;
use App\Models\ApplicationStatusChange;
use Illuminate\Support\Carbon;

/**
 * How an application moved, as the candidate sees it on "My applications"
 * (Phase 11 addition), built from its kept status history
 * (App\Models\ApplicationStatusChange) in friendly stages (ApplicationProgress):
 *
 * - stages(): the bar, Received → In review → Shortlisted → Assessment →
 *   Interview, then the decision. Each stage says whether the application
 *   got there, is there now, has not got there yet, or passed it by. It stays
 *   after the application has ended, so a candidate who was not selected
 *   still sees how far they got.
 * - moves(): every stage it moved to, with the date, oldest first. Two
 *   internal statuses with the same friendly stage (New, then Received)
 *   count as one move.
 *
 * Pass the application with statusChanges loaded to avoid a query each.
 */
final class ApplicationJourney
{
    /** The stages before the decision, in order. */
    public const TRACK = [
        ApplicationProgress::Received,
        ApplicationProgress::InReview,
        ApplicationProgress::Shortlisted,
        ApplicationProgress::Assessment,
        ApplicationProgress::Interview,
    ];

    /** @param  list<array{progress: ApplicationProgress, at: Carbon}>  $moves */
    private function __construct(
        public readonly ApplicationProgress $current,
        private readonly array $moves,
    ) {}

    public static function of(Application $application): self
    {
        $moves = [];

        foreach ($application->statusChanges as $change) {
            /** @var ApplicationStatusChange $change */
            $progress = ApplicationProgress::for($change->status);

            if ($moves === [] || end($moves)['progress'] !== $progress) {
                $moves[] = ['progress' => $progress, 'at' => $change->changed_at];
            }
        }

        $current = ApplicationProgress::for($application->status);

        // A history that does not end where the application is (should not happen): add where it is now.
        if ($moves === [] || end($moves)['progress'] !== $current) {
            $moves[] = ['progress' => $current, 'at' => $application->status_changed_at ?? $application->applied_at];
        }

        return new self($current, $moves);
    }

    /** @return list<array{progress: ApplicationProgress, at: Carbon}> */
    public function moves(): array
    {
        return $this->moves;
    }

    public function hasEnded(): bool
    {
        return ! $this->current->isActive();
    }

    /** The decision (Successful, Not taken further, In the Talent Network or Withdrawn), once there is one. */
    public function outcome(): ?ApplicationProgress
    {
        return $this->hasEnded() ? $this->current : null;
    }

    /**
     * The bar before the decision. State: current (it is there now), done (it
     * got there), open (not yet) or skipped (it did not get there and has
     * moved past it, or the application has ended).
     *
     * @return list<array{progress: ApplicationProgress, state: string}>
     */
    public function stages(): array
    {
        $visited = array_map(fn (array $move) => $move['progress'], $this->moves);
        $furthest = -1;

        foreach (self::TRACK as $index => $stage) {
            if (in_array($stage, $visited, true)) {
                $furthest = $index;
            }
        }

        $stages = [];

        foreach (self::TRACK as $index => $stage) {
            $stages[] = ['progress' => $stage, 'state' => match (true) {
                $stage === $this->current => 'current',
                in_array($stage, $visited, true) => 'done',
                $this->hasEnded() || $index < $furthest => 'skipped',
                default => 'open',
            }];
        }

        return $stages;
    }
}
