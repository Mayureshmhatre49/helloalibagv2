<?php

namespace Tests\Feature;

use App\Mail\ListingClaimInvite;
use App\Mail\ListingInboxAlert;
use App\Mail\ListingRemovedConfirmation;
use App\Mail\ListingRestoredConfirmation;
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
            authenticationResults: $overrides['auth'] ?? 'mx.hostinger.com; dkim=pass header.d=jettycafe.in; spf=pass; dmarc=pass header.from=jettycafe.in',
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

    public function test_invite_wording_fits_the_kind_of_business(): void
    {
        $services = Listing::create([
            'title' => 'Villa Builders', 'category_id' => Category::create(['name' => 'Services', 'slug' => 'services'])->id,
            'status' => 'approved', 'created_by' => $this->admin->id,
        ]);

        $eat = (new ListingClaimInvite($this->listing->invites()->create(['email' => 'a@b.in'])))->render();
        $svc = (new ListingClaimInvite($services->invites()->create(['email' => 'c@d.in'])))->render();

        $this->assertStringContainsString('photos and menu', $eat);
        $this->assertStringContainsString('restaurants and cafes', $eat);
        $this->assertStringNotContainsString('menu', $svc);
        $this->assertStringContainsString('photos of your work', $svc);
        $this->assertStringContainsString('sends clients straight to you', $svc);
    }

    public function test_invite_mentions_the_ten_day_limit_only_when_instagram_posts_are_shown(): void
    {
        $without = (new ListingClaimInvite($this->listing->invites()->create(['email' => 'a@b.in'])))->render();
        $this->assertStringNotContainsString('within 10 days', $without);

        $this->listing->listingAttributes()->create([
            'attribute_key' => 'instagram_posts', 'attribute_value' => 'https://www.instagram.com/p/ABCDE12345/',
        ]);
        $with = (new ListingClaimInvite($this->listing->fresh()->invites()->create(['email' => 'e@f.in'])))->render();
        $this->assertStringContainsString('claimed within 10 days', $with);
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
        $email = new InboundEmail('same@mail.example', $invite->email, 'Re: x', 'Remove us', [$invite->messageId()],
            authenticationResults: 'mx.hostinger.com; dmarc=pass header.from=jettycafe.in');

        $this->app->instance(InboxReader::class, new class([$email, $email]) implements InboxReader {
            public function __construct(private array $emails) {}
            public function recent(int $days): iterable { return $this->emails; }
        });

        $this->artisan('listings:process-replies')->expectsOutputToContain('Removed: 1, for review: 0')->assertSuccessful();

        $this->assertSame(1, InboundListingEmail::count());
        $this->assertSame('rejected', $this->listing->fresh()->status);
    }

    public function test_new_team_listings_are_invited_automatically_once(): void
    {
        $member = User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'user'], ['name' => 'User'])->id]);
        $category = $this->listing->category_id;
        $noEmail = Listing::create(['title' => 'No Email Cafe', 'category_id' => $category, 'status' => 'approved', 'created_by' => $this->admin->id]);
        $pending = Listing::create(['title' => 'Pending Cafe', 'category_id' => $category, 'status' => 'pending', 'created_by' => $this->admin->id, 'email' => 'p@cafe.in']);
        $ownersOwn = Listing::create(['title' => 'Owner Cafe', 'category_id' => $category, 'status' => 'approved', 'created_by' => $member->id, 'email' => 'o@cafe.in']);

        $this->artisan('listings:send-invites')->expectsOutputToContain('Sent: 1, failed: 0')->assertSuccessful();

        Mail::assertSent(ListingClaimInvite::class, 1);
        Mail::assertSent(ListingClaimInvite::class, fn ($m) => $m->hasTo('hello@jettycafe.in'));
        $this->assertSame([$this->listing->id], ListingInvite::pluck('listing_id')->all());

        // Running again sends nothing new.
        $this->artisan('listings:send-invites')->expectsOutputToContain('Sent: 0')->assertSuccessful();
        Mail::assertSent(ListingClaimInvite::class, 1);

        // Removed and approved again: still no second invite.
        app(\App\Services\ListingInviteService::class)->takeDown(ListingInvite::first(), 'link');
        $this->listing->refresh()->update(['status' => 'approved']);
        $this->artisan('listings:send-invites')->expectsOutputToContain('Sent: 0')->assertSuccessful();
        Mail::assertSent(ListingClaimInvite::class, 1);
    }

    public function test_automatic_invites_respect_the_daily_limit_and_switch(): void
    {
        config(['listing_invites.daily_limit' => 1]);
        Listing::create(['title' => 'Second Cafe', 'category_id' => $this->listing->category_id, 'status' => 'approved', 'created_by' => $this->admin->id, 'email' => 's@cafe.in']);

        $this->artisan('listings:send-invites')->expectsOutputToContain('Sent: 1, failed: 0, left for tomorrow: 1')->assertSuccessful();
        Mail::assertSent(ListingClaimInvite::class, 1);

        config(['listing_invites.daily_limit' => 10, 'listing_invites.auto_send' => false]);
        $this->artisan('listings:send-invites')->expectsOutputToContain('Sent: 0')->assertSuccessful();
        Mail::assertSent(ListingClaimInvite::class, 1);
    }

    public function test_failed_automatic_invite_is_recorded_and_can_be_retried_by_hand(): void
    {
        $this->listing->update(['email' => 'not-an-email']);
        $this->artisan('listings:send-invites')->assertSuccessful(); // invalid address: skipped, no row
        $this->assertSame(0, ListingInvite::count());

        $this->listing->update(['email' => 'hello@jettycafe.in']);
        $invite = $this->listing->invites()->create(['email' => 'hello@jettycafe.in', 'send_error' => 'SMTP timeout']);

        $this->actingAs($this->admin)->get(route('admin.listings.edit', $this->listing))
            ->assertSee('Not sent: SMTP timeout')->assertSee('Send claim invite');

        $this->artisan('listings:send-invites', ['listing' => $this->listing->slug])->expectsOutputToContain('Sent to hello@jettycafe.in')->assertSuccessful();
        $this->assertSame(1, ListingInvite::count());
        $this->assertNotNull(ListingInvite::first()->sent_at);
        $this->assertNull(ListingInvite::find($invite->id));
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

    public function test_removal_by_link_alerts_admins(): void
    {
        $invite = $this->sendInvite();
        auth()->logout();

        $this->post(route('listing.removal.destroy', $invite->token));

        Mail::assertSent(ListingInboxAlert::class, fn ($m) => $m->hasTo($this->admin->email)
            && $m->action === 'removed' && $m->email === null
            && str_contains($m->envelope()->subject, 'Jetty Cafe'));
        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->admin->id, 'title' => 'Listing removed by owner']);
    }

    public function test_add_it_back_reply_restores_a_listing_the_owner_removed(): void
    {
        $invite = $this->sendInvite();
        auth()->logout();
        $this->post(route('listing.removal.destroy', $invite->token));

        $subject = "Re: We've removed Jetty Cafe from Hello Alibaug [{$invite->ref}]";
        $action = $this->reply($invite, "Add listing\n\nOn Sat, 6 Dec 2026, Hello Alibaug Listings wrote:\n> We've removed your page", ['refs' => [], 'subject' => $subject]);

        $this->assertSame('restored', $action);
        $listing = $this->listing->fresh();
        $this->assertSame('approved', $listing->status);
        $this->assertNull($listing->rejection_reason);
        $this->get(route('listing.show', ['eat', $listing->slug]))->assertOk();
        $this->assertNotNull($invite->fresh()->restored_at);
        $this->assertNull($invite->fresh()->removal_requested_at);
        Mail::assertSent(ListingRestoredConfirmation::class, fn ($m) => $m->hasTo('hello@jettycafe.in'));
        Mail::assertSent(ListingInboxAlert::class, fn ($m) => $m->action === 'restored');

        // They can still remove it again later.
        $this->assertSame('removed', $this->reply($invite, 'Please remove us after all.'));
        $this->assertSame('rejected', $this->listing->fresh()->status);
    }

    public function test_restore_phrases_are_recognised(): void
    {
        $processor = app(ReplyProcessor::class);

        foreach (['Add listing', 'Please add it back', 'We changed our mind, please relist us.', 'Put the page back please', 'restore'] as $text) {
            $this->assertTrue($processor->asksRestore($text), $text);
        }
        foreach (["Don't add it back.", 'Thanks for removing it, all good now and have a great weekend ahead with your family and friends', 'Please do not restore the page'] as $text) {
            $this->assertFalse($processor->asksRestore($text), $text);
        }
    }

    public function test_restore_reply_cannot_undo_an_admin_rejection_or_come_from_elsewhere(): void
    {
        $invite = $this->sendInvite();

        // Not removed at all: nothing to put back.
        $this->assertSame('review', $this->reply($invite, 'Add it back please'));

        // Removed by the owner, but the reply comes from another address.
        $this->post(route('listing.removal.destroy', $invite->token));
        $this->assertSame('review', $this->reply($invite, 'Add it back please', ['from' => 'someone@else.com']));
        $this->assertSame('rejected', $this->listing->fresh()->status);

        // An admin rejected it for another reason: the owner's reply doesn't override that.
        $this->listing->forceFill(['rejection_reason' => 'Closed permanently'])->save();
        $this->assertSame('review', $this->reply($invite, 'Add it back please'));
        $this->assertSame('rejected', $this->listing->fresh()->status);
        Mail::assertNotSent(ListingRestoredConfirmation::class);
    }

    public function test_alert_and_restore_emails_render(): void
    {
        $invite = $this->sendInvite();
        $email = new InboundListingEmail(['from_email' => 'hello@jettycafe.in', 'subject' => 'Re: x', 'excerpt' => 'Add listing', 'action' => 'restored']);

        $this->assertStringContainsString('removal link', (new ListingInboxAlert('removed', $invite))->render());
        $this->assertStringContainsString('Add listing', (new ListingInboxAlert('restored', $invite, $email))->render());
        $this->assertStringContainsString('not matched', (new ListingInboxAlert('review', null, $email))->render());
        $this->assertStringContainsString('claim it', (new ListingRestoredConfirmation($invite))->render());
    }

    public function test_business_can_put_its_page_back_from_the_removal_page(): void
    {
        $invite = $this->sendInvite();
        auth()->logout();
        $this->post(route('listing.removal.destroy', $invite->token));

        Mail::assertSent(ListingRemovedConfirmation::class, fn ($m) => str_contains($m->render(), 'Put my page back'));
        $this->get($invite->removalUrl())->assertSee('Put my page back');

        $this->followingRedirects()->post(route('listing.removal.restore', $invite->token))->assertSee('Your page is back');

        $this->assertSame('approved', $this->listing->fresh()->status);
        Mail::assertSent(ListingRestoredConfirmation::class);
        Mail::assertSent(ListingInboxAlert::class, fn ($m) => $m->action === 'restored' && str_contains($m->render(), 'Put my page back'));

        // A second press (or an admin-rejected listing) changes nothing.
        $this->listing->forceFill(['status' => 'rejected', 'rejection_reason' => 'Closed permanently'])->save();
        $this->post(route('listing.removal.restore', $invite->token));
        $this->assertSame('rejected', $this->listing->fresh()->status);
    }
}
