<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Services\ListingInviteService;
use Illuminate\Http\Request;
use RuntimeException;

class ListingInviteController extends Controller
{
    public function store(Request $request, Listing $listing, ListingInviteService $service)
    {
        $data = $request->validate([
            'invite_email' => ['required', 'email:rfc', 'max:191'],
            'confirm'      => ['accepted'],
        ], [
            'confirm.accepted' => 'Tick the box to confirm you have checked the address.',
        ]);

        try {
            $invite = $service->send($listing, $data['invite_email'], $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['invite_email' => $e->getMessage()])->withInput();
        }

        return back()->with('success', "Claim invite sent to {$invite->email} (ref {$invite->ref}).");
    }
}
