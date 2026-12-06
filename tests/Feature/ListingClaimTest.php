<?php

namespace Tests\Feature;

use App\Mail\ListingClaimApproved;
use App\Mail\ListingClaimRejected;
use App\Mail\ListingClaimSubmitted;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingClaim;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ListingClaimTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;
    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        Role::firstOrCreate(['slug' => 'owner'], ['name' => 'Owner']);
        $userRole = Role::firstOrCreate(['slug' => 'user'], ['name' => 'User']);

        $this->admin = User::factory()->create(['role_id' => $adminRole->id, 'two_factor_enabled' => false]);
        $this->member = User::factory()->create(['role_id' => $userRole->id]);

        $category = Category::create(['name' => 'Eat', 'slug' => 'eat']);

        $this->listing = Listing::create([
            'title'       => 'Seaside Test Cafe',
            'category_id' => $category->id,
            'status'      => 'approved',
            'created_by'  => $this->admin->id,
            'phone'       => '+91 90000 00000',
        ]);
    }

    private function validClaim(array $overrides = []): array
    {
        return array_merge([
            'claimant_name'  => 'Asha Patil',
            'claimant_role'  => 'owner',
            'business_phone' => '+91 98200 12345',
            'business_email' => 'asha@seasidecafe.in',
            'proof'          => 'FSSAI 12345678901234',
            'confirm'        => '1',
        ], $overrides);
    }

    private function adminPath(string $path): string
    {
        return '/' . config('admin.prefix') . $path;
    }

    public function test_listing_page_shows_claim_link_for_team_listing(): void
    {
        $this->get(route('listing.show', ['eat', $this->listing->slug]))
            ->assertOk()
            ->assertSee('Claim this business')
            ->assertSee('Hello Alibaug team');
    }

    public function test_guest_is_sent_to_login_and_back_to_claim_form(): void
    {
        $this->get(route('listing.claim', $this->listing))->assertRedirect(route('login'));
        $this->assertStringEndsWith('/claim/' . $this->listing->slug, session('url.intended'));
    }

    public function test_new_signup_returns_to_claim_form(): void
    {
        $this->get(route('listing.claim', $this->listing)); // stores the intended URL

        $this->post('/register', [
            'name' => 'Asha Patil', 'email' => 'asha@example.com', 'account_type' => 'owner',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertRedirect(route('listing.claim', $this->listing));
    }

    public function test_member_can_submit_claim_and_admins_are_notified(): void
    {
        $this->actingAs($this->member)->get(route('listing.claim', $this->listing))->assertOk()->assertSee('Send claim');

        $this->actingAs($this->member)
            ->post(route('listing.claim.store', $this->listing), $this->validClaim())
            ->assertRedirect(route('listing.claim', $this->listing))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('listing_claims', [
            'listing_id' => $this->listing->id, 'user_id' => $this->member->id, 'status' => 'pending',
        ]);
        Mail::assertQueued(ListingClaimSubmitted::class, fn ($m) => $m->hasTo($this->admin->email));

        // Submitting does not change ownership.
        $this->assertSame($this->admin->id, $this->listing->fresh()->created_by);

        $this->actingAs($this->member)->get(route('listing.claim', $this->listing))->assertSee('Your claim is being reviewed');
    }

    public function test_claim_requires_valid_fields_and_confirmation(): void
    {
        $this->actingAs($this->member)
            ->post(route('listing.claim.store', $this->listing), $this->validClaim([
                'claimant_role' => 'ceo', 'business_phone' => 'abc', 'business_email' => 'nope', 'confirm' => null,
            ]))
            ->assertSessionHasErrors(['claimant_role', 'business_phone', 'business_email', 'confirm']);

        $this->assertDatabaseCount('listing_claims', 0);
    }

    public function test_same_user_cannot_send_a_second_pending_claim(): void
    {
        $this->actingAs($this->member)->post(route('listing.claim.store', $this->listing), $this->validClaim());

        $this->actingAs($this->member)
            ->post(route('listing.claim.store', $this->listing), $this->validClaim())
            ->assertSessionHasErrors('claim');

        $this->assertDatabaseCount('listing_claims', 1);
    }

    public function test_another_users_pending_claim_does_not_block_a_new_claim(): void
    {
        $this->actingAs($this->member)->post(route('listing.claim.store', $this->listing), $this->validClaim());

        $other = User::factory()->create(['role_id' => $this->member->role_id]);
        $this->actingAs($other)->get(route('listing.claim', $this->listing))->assertOk()->assertSee('Send claim');
        $this->actingAs($other)
            ->post(route('listing.claim.store', $this->listing), $this->validClaim())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('listing_claims', 2);
    }

    public function test_owner_created_or_verified_listings_cannot_be_claimed(): void
    {
        $this->listing->update(['is_verified' => true]);

        $this->actingAs($this->member)
            ->post(route('listing.claim.store', $this->listing), $this->validClaim())
            ->assertSessionHasErrors('claim');

        $this->get(route('listing.show', ['eat', $this->listing->slug]))->assertDontSee('Claim this business');
    }

    public function test_unapproved_listing_claim_page_is_404(): void
    {
        $this->listing->update(['status' => 'pending']);
        $this->actingAs($this->member)->get(route('listing.claim', $this->listing))->assertNotFound();
    }

    public function test_admin_approval_hands_listing_to_claimant(): void
    {
        $this->actingAs($this->member)->post(route('listing.claim.store', $this->listing), $this->validClaim());
        $claim = ListingClaim::firstOrFail();

        $this->actingAs($this->admin)
            ->post($this->adminPath("/claims/{$claim->id}/approve"), ['admin_note' => 'Confirmed by phone'])
            ->assertSessionHas('success');

        $listing = $this->listing->fresh();
        $this->assertSame($this->member->id, $listing->created_by);
        $this->assertTrue($listing->is_verified);
        $this->assertSame($this->admin->id, $listing->verified_by);
        $this->assertTrue($this->member->fresh()->isOwner());
        $this->assertSame('approved', $claim->fresh()->status);
        Mail::assertQueued(ListingClaimApproved::class, fn ($m) => $m->hasTo($this->member->email));

        // The new owner can now edit it, and it can't be claimed again.
        $this->assertTrue($this->member->fresh()->can('update', $listing));
        $this->assertFalse($listing->isClaimable());
    }

    public function test_owner_edit_keeps_claim_badge_and_stays_live(): void
    {
        $this->actingAs($this->member)->post(route('listing.claim.store', $this->listing), $this->validClaim());
        app(\App\Services\ListingClaimService::class)->approve(ListingClaim::firstOrFail(), $this->admin);

        $this->actingAs($this->member->fresh())
            ->put(route('owner.listings.update', $this->listing), [
                'title' => 'Seaside Test Cafe', 'category_id' => $this->listing->category_id,
                'description' => 'Updated by the owner after claiming the listing.',
            ])
            ->assertSessionHasNoErrors();

        // A live listing stays live when its owner edits it (admins are told
        // about the new wording instead), and the claim badge survives.
        $listing = $this->listing->fresh();
        $this->assertSame('approved', $listing->status);
        $this->assertTrue($listing->is_verified);
    }

    public function test_approving_twice_does_nothing_the_second_time(): void
    {
        $this->actingAs($this->member)->post(route('listing.claim.store', $this->listing), $this->validClaim());
        $claim = ListingClaim::firstOrFail();
        $service = app(\App\Services\ListingClaimService::class);

        $this->assertTrue($service->approve($claim, $this->admin));
        $this->assertFalse($service->approve($claim, $this->admin));
        Mail::assertQueued(ListingClaimApproved::class, 1);
    }

    public function test_admin_rejection_needs_reason_and_keeps_ownership(): void
    {
        $this->actingAs($this->member)->post(route('listing.claim.store', $this->listing), $this->validClaim());
        $claim = ListingClaim::firstOrFail();

        $this->actingAs($this->admin)
            ->post($this->adminPath("/claims/{$claim->id}/reject"), ['admin_note' => ''])
            ->assertSessionHasErrors('admin_note');

        $this->actingAs($this->admin)
            ->post($this->adminPath("/claims/{$claim->id}/reject"), ['admin_note' => 'Could not reach the business'])
            ->assertSessionHas('success');

        $this->assertSame('rejected', $claim->fresh()->status);
        $this->assertSame($this->admin->id, $this->listing->fresh()->created_by);
        $this->assertFalse($this->member->fresh()->isOwner());
        Mail::assertQueued(ListingClaimRejected::class, fn ($m) => $m->hasTo($this->member->email));

        // After a rejection the member may try again.
        $this->actingAs($this->member)
            ->post(route('listing.claim.store', $this->listing), $this->validClaim())
            ->assertSessionHasNoErrors();
    }

    public function test_non_admin_cannot_review_claims(): void
    {
        $this->actingAs($this->member)->post(route('listing.claim.store', $this->listing), $this->validClaim());
        $claim = ListingClaim::firstOrFail();

        $this->actingAs($this->member)->post($this->adminPath("/claims/{$claim->id}/approve"))->assertForbidden();
        $this->assertSame('pending', $claim->fresh()->status);
    }

    public function test_admin_claims_queue_renders(): void
    {
        $this->actingAs($this->member)->post(route('listing.claim.store', $this->listing), $this->validClaim());

        $this->actingAs($this->admin)
            ->get($this->adminPath('/claims'))
            ->assertOk()
            ->assertSee('Asha Patil')
            ->assertSee('Approve and hand over');
    }
}
