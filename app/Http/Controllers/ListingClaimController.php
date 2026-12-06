<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ListingClaim;
use App\Services\ListingClaimService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ListingClaimController extends Controller
{
    public function __construct(private ListingClaimService $claims) {}

    public function create(Request $request, Listing $listing)
    {
        abort_unless($listing->status === 'approved', 404);

        $listing->load(['category', 'area', 'creator.role']);

        $myClaim = $listing->claims()->where('user_id', $request->user()->id)->latest()->first();

        return view('listing.claim', [
            'listing'      => $listing,
            'myClaim'      => $myClaim,
            'claimable'    => $listing->isClaimable(),
            // Another person's pending claim no longer blocks this one (nor is it revealed).
            'roles'        => ListingClaim::ROLES,
        ]);
    }

    public function store(Request $request, Listing $listing)
    {
        abort_unless($listing->status === 'approved', 404);

        $data = $request->validate([
            'claimant_name'  => ['required', 'string', 'max:120'],
            'claimant_role'  => ['required', Rule::in(array_keys(ListingClaim::ROLES))],
            'business_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'business_email' => ['required', 'email', 'max:255'],
            'proof'          => ['nullable', 'string', 'max:500'],
            'message'        => ['nullable', 'string', 'max:2000'],
            'confirm'        => ['accepted'],
        ], [
            'business_phone.regex' => 'Please enter a valid phone number.',
            'confirm.accepted'     => 'Please confirm you are authorised to manage this business.',
        ]);

        $this->claims->submit($listing, $request->user(), $data);
        \App\Support\Analytics::queue('claim_listing', \App\Support\Analytics::listingParams($listing));

        return redirect()->route('listing.claim', $listing)
            ->with('success', 'Thank you! Your claim has been sent. We usually verify claims within 2 working days and will email you the outcome.');
    }
}
