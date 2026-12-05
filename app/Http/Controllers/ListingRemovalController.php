<?php

namespace App\Http\Controllers;

use App\Models\ListingInvite;
use App\Services\ListingInviteService;

/**
 * The "don't want to be listed?" link in a claim invite. The GET only shows
 * a confirm button: mail scanners open links, so removal needs the POST.
 * The same page lets a business that removed its listing put it back.
 */
class ListingRemovalController extends Controller
{
    public function show(string $token)
    {
        return view('listing-removal.show', ['invite' => $this->invite($token)]);
    }

    public function destroy(string $token, ListingInviteService $service)
    {
        $invite = $this->invite($token);
        $service->takeDown($invite, 'link');

        return redirect()->route('listing.removal.show', $token);
    }

    public function restore(string $token, ListingInviteService $service)
    {
        $invite = $this->invite($token);
        if ($service->restore($invite)) {
            $service->alertAdmins($invite->fresh('listing'), 'restored');
            session()->flash('relisted', true);
        }

        return redirect()->route('listing.removal.show', $token);
    }

    private function invite(string $token): ListingInvite
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{20,64}$/', $token), 404);

        return ListingInvite::with('listing')->where('token', $token)->firstOrFail();
    }
}
