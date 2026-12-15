{{--
    An application's friendly stage (App\Support\Account\ApplicationProgress) as a badge.
    @include('account.partials.progress-badge', ['progress' => $progress])
--}}
<span @class([
    'inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium whitespace-nowrap',
    'bg-accent/15 text-fg ring-1 ring-inset ring-accent/40' => $progress->tone() === 'accent',
    'bg-fg/5 text-muted ring-1 ring-inset ring-line' => $progress->tone() === 'muted',
    'bg-fg/8 text-fg ring-1 ring-inset ring-line' => $progress->tone() === 'neutral',
])>
    <span @class(['size-1.5 rounded-full', 'bg-accent' => $progress->isActive() || $progress->tone() === 'accent', 'bg-muted' => ! $progress->isActive() && $progress->tone() !== 'accent']) aria-hidden="true"></span>
    {{ $progress->label() }}
</span>
