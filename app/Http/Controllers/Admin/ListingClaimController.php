<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ListingClaim;
use App\Services\ListingClaimService;
use Illuminate\Http\Request;

class ListingClaimController extends Controller
{
    public function __construct(private ListingClaimService $claims) {}

    public function index(Request $request)
    {
        $status = $request->input('status', 'pending');

        $query = ListingClaim::with(['listing.category', 'user.role', 'reviewer'])
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->latest();

        $claims = $query->paginate(20)->withQueryString();

        // Other claims (any status) per listing, so the reviewer can spot repeat or competing claims.
        $otherCounts = ListingClaim::selectRaw('listing_id, count(*) as n')
            ->whereIn('listing_id', $claims->pluck('listing_id'))
            ->groupBy('listing_id')
            ->pluck('n', 'listing_id');

        return view('admin.claims.index', compact('claims', 'status', 'otherCounts'));
    }

    public function approve(Request $request, ListingClaim $claim)
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:500']]);

        $ok = $this->claims->approve($claim, $request->user(), $data['admin_note'] ?? null);

        return back()->with($ok ? 'success' : 'error', $ok
            ? "Claim approved. \"{$claim->listing->title}\" now belongs to {$claim->claimant_name}."
            : 'This claim could not be approved: it was already reviewed or the listing has already been claimed.');
    }

    public function reject(Request $request, ListingClaim $claim)
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'max:500']], [
            'admin_note.required' => 'Please give a reason. It is included in the email to the claimant.',
        ]);

        $ok = $this->claims->reject($claim, $request->user(), $data['admin_note']);

        return back()->with($ok ? 'success' : 'error', $ok ? 'Claim rejected and the claimant has been emailed.' : 'This claim was already reviewed.');
    }
}
