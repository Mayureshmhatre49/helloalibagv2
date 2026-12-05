<?php

namespace Tests\Feature;

use App\Mail\ListingClaimInvite;
use App\Mail\ListingInboxAlert;
use App\Mail\ListingRemovedConfirmation;
use App\Models\Category;
use App\Models\InboundListingEmail;
use App\Models\Listing;
use App\Models\ListingInvite;
use App\Models\Role;
use App\Models\User;
use App\Services\ListingInbox\InboundEmail;
use App\Services\ListingInbox\InboxReader;
use App\Services\ListingInbox\ReplyProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ListingInviteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        config(['listing_invites.mailer' => 'array', 'listing_invites.imap.password' => 'secret']);
        Mail::fake();

        $this->admin = User::factory()->create([
            'role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id,
            'two_factor_enabled' => false,
        ]);
        $this->listing = Listing::create([
            'title' => 'Jetty Cafe', 'category_id' => Category::create(['name' => 'Eat', 'slug' => 'eat'])->id,
            'status' => 'approved', 'created_by' => $this->admin->id, 'email' => 'hello@jettycafe.in',
        ]);
    }

    private function sendInvite(): ListingInvite
    {
        $this->actingAs($this->admin)
            ->post(route('admin.listings.invite', $this->listing), ['invite_email' => 'Hello@JettyCafe.in', 'confirm' => '1'])
            ->assertSessionHasNoErrors();

        return ListingInvite::firstOrFail();
    }

    private function reply(ListingInvite $invite, string $text, array $overrides = []): ?string
    {
        return app(ReplyProcessor::class)->process(new InboundEmail(
            messageId: $overrides['id'] ?? 'reply-' . uniqid() . '@mail.example',
            from: $overrides['from'] ?? $invite->email,
            subject: $overrides['subject'] ?? "Re: Jetty Cafe is now on Hello Alibaug [{$invite->ref}]",
            text: $text,
            referencedIds: $overrides['refs'] ?? [$invite->messageId()],
        ));
    }

    public function test_admin_sends_one_invite_from_listings_mailbox(): void
    {
        $invite = $this->sendInvite();

        $this->assertSame('hello@jettycafe.in', $invite->email);
        $this->assertNotNull($invite->sent_at);
        Mail::assertSent(ListingClaimInvite::class, function (ListingClaimInvite $mail) use ($invite) {
            $mail->assertSeeInHtml(route('listing.claim', $this->listing->slug));
            $mail->assertSeeInHtml($invite->removalUrl());

            return $mail->hasTo('hello@jettycafe.in')
                && $mail->hasFrom('listings@helloalibaug.com')
                && $mail->hasReplyTo('listings@helloalibaug.com')
                && str_contains($mail->envelope()->subject, $invite->ref)
                && $mail->headers()->messageId === $invite->messageId();
        });

        // A second invite for the same listing is refused.
        $this->post(route('admin.listings.invite', $this->listing), ['invite_email' => 'other@jettycafe.in', 'confirm' => '1'])
            ->assertSessionHasErrors('invite_email');
        $this->assertSame(1, ListingInvite::count());
    }

    public function test_admin_edit_page_shows_the_invite_card(): void
    {
        $page = route('admin.listings.edit', $this->listing);

        $this->actingAs($this->admin)->get($page)->assertOk()
            ->assertSee('Send claim invite')
            ->assertSee('value="hello@jettycafe.in"', false);

        $invite = $this->sendInvite();
        $this->get($page)->assertOk()->assertDontSee('Send claim invite')->assertSee($invite->ref);
    }

    public function test_invite_needs_confirmation_and_a_configured_mailbox(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.listings.invite', $this->listing), ['invite_email' => 'hello@jettycafe.in'])
            ->assertSessionHasErrors('confirm');

        config(['listing_invites.mailer' => null]);
        $this->post(route('admin.listings.invite', $this->listing), ['invite_email' => 'hello@jettycafe.in', 'confirm' => '1'])
            ->assertSessionHasErrors('invite_email');

        $this->assertSame(0, ListingInvite::count());
        Mail::assertNothingSent();
    }

    public function test_removal_link_asks_first_then_hides_the_listing(): void
    {
        $invite = $this->sendInvite();
        auth()->logout();

        // Opening the link (as mail scanners do) changes nothing.
        $this->get($invite->removalUrl())->assertOk()->assertSee('Yes, remove my listing');
        $this->assertSame('approved', $this->listing->fresh()->status);

        $this->post(route('listing.removal.destroy', $invite->token))->assertRedirect($invite->removalUrl());

        $this->assertSame('rejected', $this->listing->fresh()->status);
        $this->assertSame('link', $invite->fresh()->removal_source);
        $this->get(route('listing.show', ['eat', $this->listing->slug]))->assertNotFound();
        $this->get($invite->removalUrl())->assertSee('Your listing has been removed');
        Mail::assertSent(ListingRemovedConfirmation::class, fn ($m) => $m->hasTo('hello@jettycafe.in'));

        $this->get(route('listing.removal.show', str_repeat('x', 48)))->assertNotFound();
    }

    public function test_reply_asking_for_removal_takes_listing_down(): void
    {
        $invite = $this->sendInvite();

        $quoted = "Please remove our listing from your website.\n\nOn Sat, 6 Dec 2026 at 10:00, Hello Alibaug Listings <listings@helloalibaug.com> wrote:\n> Claim your listing for free\n> Don't want to be listed? Reply with remove";

        $this->assertSame('removed', $this->reply($invite, $quoted));
        $this->assertSame('rejected', $this->listing->fresh()->status);
        $this->assertSame('reply', $invite->fresh()->removal_source);
        Mail::assertSent(ListingInboxAlert::class, fn ($m) => $m->hasTo($this->admin->email));
    }

    public function test_replies_that_are_not_a_clear_removal_are_left_for_review(): void
    {
        $invite = $this->sendInvite();
        $quotedInvite = "\n\nOn Sat, 6 Dec 2026, Hello Alibaug Listings wrote:\n> Reply with \"remove\" and we'll take the page down.";

        $cases = [
            'question'        => ['Thanks! Our hours changed, we now close at 11 pm.' . $quotedInvite, []],
            'photo fix'       => ['Lovely page. Could you remove the old photo of the menu and use the new one we post this week? Thanks again for featuring us.', []],
            'negated'         => ["Please don't remove the listing, we want to claim it.", []],
            'wrong sender'    => ['Remove this listing.', ['from' => 'someone@else.com']],
            'no invite match' => ['Remove us', ['refs' => [], 'subject' => 'Hello']],
            'auto reply'      => ['Remove', ['subject' => 'Out of office: back Monday']],
        ];

        foreach ($cases as $name => [$text, $overrides]) {
            $this->assertSame('review', $this->reply($invite, $text, $overrides), $name);
        }

        $this->assertSame('approved', $this->listing->fresh()->status);
        $this->assertNull($invite->fresh()->removal_requested_at);
    }

    public function test_reference_code_matches_when_threading_headers_are_missing(): void
    {
        $invite = $this->sendInvite();

        $action = $this->reply($invite, 'Remove us please', ['refs' => [], 'subject' => "Listing {$invite->ref}"]);

        $this->assertSame('removed', $action);
    }

    public function test_each_message_is_handled_once_and_command_reads_the_inbox(): void
    {
        $invite = $this->sendInvite();
        $email = new InboundEmail('same@mail.example', $invite->email, 'Re: x', 'Remove us', [$invite->messageId()]);

        $this->app->instance(InboxReader::class, new class([$email, $email]) implements InboxReader {
            public function __construct(private array $emails) {}
            public function recent(int $days): iterable { return $this->emails; }
        });

        $this->artisan('listings:process-replies')->expectsOutputToContain('Removed: 1, for review: 0')->assertSuccessful();

        $this->assertSame(1, InboundListingEmail::count());
        $this->assertSame('rejected', $this->listing->fresh()->status);
    }

    public function test_quoted_history_is_ignored(): void
    {
        $processor = app(ReplyProcessor::class);

        $this->assertSame('Sounds good', $processor->ownText("Sounds good\n\nOn Mon, X wrote:\n> remove"));
        $this->assertSame('Sounds good', $processor->ownText("Sounds good\n> remove us"));
        $this->assertFalse($processor->asksRemoval('We would love to claim it. Can we remove the old photo and add new ones? Thanks for the feature.'));
        $this->assertTrue($processor->asksRemoval('Please take it down.'));
        $this->assertTrue($processor->asksRemoval('Remove'));
    }
}
