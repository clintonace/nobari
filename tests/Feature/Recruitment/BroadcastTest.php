<?php

use App\Filament\Resources\Broadcasts\BroadcastResource;
use App\Filament\Resources\Broadcasts\Pages\CreateBroadcast;
use App\Filament\Resources\Broadcasts\Pages\ViewBroadcast;
use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Mail\BroadcastMail;
use App\Models\Broadcast;
use App\Models\Candidate;
use App\Models\CandidateMessage;
use App\Models\EmailLog;
use App\Models\Tag;
use App\Services\Messages\BroadcastAudience;
use App\Services\Messages\BroadcastSender;
use App\Support\AdminRole;
use App\Support\Talent\Discipline;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/*
| Messages to candidates (Phase 11 addition): staff send an email to
| everyone, a category, chosen candidates or one person, from
| Recruitment → Messages, the candidates list or a candidate's page.
| Each candidate gets it by email and in their dashboard inbox.
*/

beforeEach(fn () => Mail::fake());

/** What the rich text editor's "First name" button inserts. */
const FIRST_NAME_TAG = '<span data-type="mergeTag" data-id="first_name"></span>';

function messageText(string $en = 'News from NOBARI', ?string $de = null): array
{
    return [
        'subject' => ['en' => $en, 'de' => $de],
        'body' => [
            'en' => '<p>Hello '.FIRST_NAME_TAG.',</p><p>We have <strong>new roles</strong> for you.</p>',
            'de' => $de ? '<p>Hallo '.FIRST_NAME_TAG.',</p><p>neue Stellen.</p>' : null,
        ],
    ];
}

describe('access', function () {
    it('is for recruiters and super admins', function (AdminRole $role) {
        $this->actingAs(staffUser($role));

        $this->get(BroadcastResource::getUrl())->assertOk()->assertSee(__('admin.broadcasts.new'));
        $this->get(BroadcastResource::getUrl('create'))->assertOk()->assertSee(__('admin.broadcasts.sections.audience'));
    })->with([AdminRole::Recruiter, AdminRole::SuperAdmin]);

    it('is not for content editors', function () {
        $this->actingAs(staffUser(AdminRole::ContentEditor));

        $this->get(BroadcastResource::getUrl())->assertForbidden();
        $this->get(BroadcastResource::getUrl('create'))->assertForbidden();
    });
});

describe('who gets it', function () {
    it('only ever includes candidates who confirmed their email and were not anonymised', function () {
        $ok = Candidate::factory()->verified()->create();
        Candidate::factory()->create(['email_verified_at' => null]);
        Candidate::factory()->verified()->create(['anonymised_at' => now()]);

        expect(BroadcastAudience::from(['mode' => 'all'])->query()->pluck('id')->all())->toBe([$ok->id]);
    });

    it('matches every chosen category, and any value within one', function () {
        $tag = Tag::query()->create(['name' => 'Berlin 2027']);
        $ai = Candidate::factory()->verified()->create(['discipline' => Discipline::ArtificialIntelligence, 'country' => 'NG']);
        $data = Candidate::factory()->verified()->create(['discipline' => Discipline::DataAnalysis, 'country' => 'GH']);
        Candidate::factory()->verified()->create(['discipline' => Discipline::DataAnalysis, 'country' => 'DE']);
        $ai->tags()->attach($tag);
        $data->tags()->attach($tag);

        $audience = BroadcastAudience::from([
            'mode' => 'category',
            'disciplines' => ['ai', 'data_analysis'],
            'countries' => ['NG', 'GH'],
            'tags' => [(string) $tag->id],
            'skills' => [],
        ]);

        expect($audience->query()->pluck('id')->sort()->values()->all())->toBe([$ai->id, $data->id])
            ->and($audience->toArray())->not->toHaveKey('skills')
            ->and($audience->summary())->toContain('Berlin 2027')->toContain(Discipline::ArtificialIntelligence->label());
    });

    it('never sends a category message with no category chosen', function () {
        Candidate::factory()->verified()->create();

        expect(BroadcastAudience::from(['mode' => 'category'])->isEmpty())->toBeTrue()
            ->and(BroadcastAudience::from(['mode' => 'category'])->count())->toBe(0)
            ->and(fn () => app(BroadcastSender::class)->send(...messageText(), audience: BroadcastAudience::from(['mode' => 'category'])))
            ->toThrow(InvalidArgumentException::class);
    });
});

describe('sending', function () {
    beforeEach(fn () => $this->actingAs($this->recruiter = staffUser(AdminRole::Recruiter)));

    it('sends to a category from Recruitment → Messages, by email and to the inbox', function () {
        $ai = Candidate::factory()->verified()->count(2)->create(['discipline' => Discipline::ArtificialIntelligence]);
        $other = Candidate::factory()->verified()->create(['discipline' => Discipline::Other]);

        Livewire::test(CreateBroadcast::class)
            ->fillForm(['mode' => 'category', 'disciplines' => ['ai'], ...messageText()])
            ->assertSee(trans_choice('admin.broadcasts.count', 2, ['count' => 2]))
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(BroadcastResource::getUrl('view', ['record' => Broadcast::sole()]));

        $broadcast = Broadcast::sole();

        expect($broadcast->recipients_count)->toBe(2)
            ->and($broadcast->sent_by)->toBe($this->recruiter->id)
            ->and(EmailLog::query()->where('template', 'broadcast')->pluck('candidate_id')->sort()->values()->all())->toBe($ai->pluck('id')->sort()->values()->all())
            ->and(CandidateMessage::query()->where('broadcast_id', $broadcast->id)->count())->toBe(2)
            ->and($other->messages()->count())->toBe(0);

        Mail::assertQueued(BroadcastMail::class, 2);
    });

    it('asks to confirm with the number of recipients before sending', function () {
        Candidate::factory()->verified()->create(['discipline' => Discipline::ArtificialIntelligence]);

        Livewire::test(CreateBroadcast::class)
            ->fillForm(['mode' => 'category', 'disciplines' => ['ai'], ...messageText()])
            ->mountAction($send = TestAction::make('create')->schemaComponent('form-actions', schema: 'content'))
            ->assertActionMounted($send)
            ->assertMountedActionModalSee([__('admin.broadcasts.confirm_heading'), trans_choice('admin.broadcasts.count', 1, ['count' => 1])]);

        expect(Broadcast::count())->toBe(0);
    });

    it('needs the English text and someone to send to', function () {
        Candidate::factory()->verified()->create();

        Livewire::test(CreateBroadcast::class)
            ->fillForm(['mode' => 'category', 'subject' => ['en' => ''], 'body' => ['en' => '']])
            ->call('create')
            ->assertHasFormErrors(['subject.en', 'body.en']);

        Livewire::test(CreateBroadcast::class)
            ->fillForm(['mode' => 'category', ...messageText()])
            ->call('create')
            ->assertNotified(__('admin.broadcasts.count_none'));

        expect(Broadcast::count())->toBe(0);
        Mail::assertNothingQueued();
    });

    it('writes to each candidate in their language, falling back to English', function () {
        $de = Candidate::factory()->verified()->create(['name' => 'Jonas Becker', 'preferred_locale' => 'de']);
        $en = Candidate::factory()->verified()->create(['name' => 'Ada Lovelace', 'preferred_locale' => 'en']);

        $broadcast = app(BroadcastSender::class)->send(...messageText('Roles for you', 'Stellen für Sie'), audience: BroadcastAudience::from(['mode' => 'candidates', 'candidates' => [$de->id, $en->id]]));

        Mail::assertQueued(BroadcastMail::class, fn (BroadcastMail $mail) => $mail->candidate->is($de) && $mail->locale === 'de');

        $german = (new BroadcastMail($broadcast, $de))->locale('de');
        expect($german->renderedSubject())->toBe('Stellen für Sie')
            ->and($german->render())->toContain('Hallo Jonas')
            ->and($de->messages()->sole()->subject)->toBe('Stellen für Sie')
            ->and($en->messages()->sole()->body)->toContain('Hello Ada');

        // No German text: the English one.
        $englishOnly = app(BroadcastSender::class)->send(...messageText('English only'), audience: BroadcastAudience::from(['mode' => 'candidates', 'candidates' => [$de->id]]));
        expect((new BroadcastMail($englishOnly, $de))->locale('de')->renderedSubject())->toBe('English only');
    });

    it('keeps the editor\'s formatting, treats the name as text and removes anything unsafe', function () {
        $candidate = Candidate::factory()->verified()->create(['name' => '<b>Eve</b>$1 [x](https://evil.example)']);
        $broadcast = app(BroadcastSender::class)->send(
            ['en' => 'Hi {first_name}'],
            ['en' => '<h2>Open day</h2><p>Hello '.FIRST_NAME_TAG.' and {first_name}, see <a href="https://nobari.example/careers">our roles</a> and <a href="javascript:alert(1)">this</a>.</p>'
                .'<ul><li><p>10:00</p></li></ul><script>alert(1)</script><img src="x" onerror="alert(1)">'],
            BroadcastAudience::from(['mode' => 'candidates', 'candidates' => [$candidate->id]]),
        );

        $mail = (new BroadcastMail($broadcast, $candidate))->locale('en');
        $html = $mail->render();
        $inbox = $candidate->messages()->sole()->body;

        expect($html)->toContain('Hello &lt;b&gt;Eve&lt;/b&gt;$1 and &lt;b&gt;Eve&lt;/b&gt;$1,')
            ->and($html)->toContain('Open day</h2>')
            ->and($inbox)->toContain('<h2>Open day</h2>')
            ->and($inbox)->not->toContain('<b>Eve')->not->toContain('data-type="mergeTag"')
            ->and($inbox)->toContain('<a href="https://nobari.example/careers"')
            ->and($inbox)->toContain('<li>')
            ->and($inbox)->not->toContain('javascript:')
            ->and($inbox)->not->toContain('<script')
            ->and($inbox)->not->toContain('onerror')
            ->and($mail->bodyText('en'))->toContain('Hello <b>Eve</b>$1')->not->toContain('<h2>')
            ->and($mail->renderedSubject())->toBe('Hi <b>Eve</b>$1');
    });

    it('treats an empty editor as no text', function () {
        Candidate::factory()->verified()->create();

        expect(fn () => app(BroadcastSender::class)->send(['en' => 'Hi'], ['en' => '<p></p>'], BroadcastAudience::from(['mode' => 'all'])))
            ->toThrow(InvalidArgumentException::class);
    });

    it('sends to the candidates ticked in the list, skipping unconfirmed ones', function () {
        $a = Candidate::factory()->verified()->create();
        $b = Candidate::factory()->verified()->create();
        $unconfirmed = Candidate::factory()->create(['email_verified_at' => null]);

        Livewire::test(ListCandidates::class)
            ->callTableBulkAction('sendMessage', [$a, $b, $unconfirmed], messageText())
            ->assertHasNoTableBulkActionErrors()
            ->assertNotified(trans_choice('admin.broadcasts.sent', 2, ['count' => 2]));

        expect(Broadcast::sole()->audience)->toBe(['mode' => 'candidates', 'candidates' => [$a->id, $b->id]])
            ->and($unconfirmed->messages()->count())->toBe(0);
        Mail::assertQueued(BroadcastMail::class, 2);
    });

    it('sends to one candidate from their page', function () {
        $candidate = Candidate::factory()->verified()->create(['name' => 'Ada Lovelace']);

        Livewire::test(ViewCandidate::class, ['record' => $candidate->getKey()])
            ->callAction('sendMessage', messageText('Just for you'))
            ->assertHasNoActionErrors();

        expect($candidate->messages()->sole()->subject)->toBe('Just for you');
        Mail::assertQueued(BroadcastMail::class, fn (BroadcastMail $mail) => $mail->hasTo($candidate->email));
    });

    it('shows a sent message with its recipients and delivery', function () {
        $candidate = Candidate::factory()->verified()->create();
        $broadcast = app(BroadcastSender::class)->send(...messageText('Summer update'), audience: BroadcastAudience::from(['mode' => 'all']), by: $this->recruiter);

        Livewire::test(ViewBroadcast::class, ['record' => $broadcast->getKey()])
            ->assertOk()
            ->assertSee('Summer update')
            ->assertSee(__('admin.broadcasts.audience.all'))
            ->assertSee($this->recruiter->name);

        $this->get(BroadcastResource::getUrl())->assertOk()->assertSee('Summer update');
        expect($candidate->messages()->count())->toBe(1);
    });
});
