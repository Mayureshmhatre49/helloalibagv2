<?php

namespace App\Http\Controllers;

use App\Models\ListingInvite;
use App\Services\ListingInviteService;

/**
 * The "don't want to be listed?" link in a claim invite. The GET only shows
 * a confirm button: mail scanners open links, so removal needs the POST.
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

    private function invite(string $token): ListingInvite
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{20,64}$/', $token), 404);

        return ListingInvite::with('listing')->where('token', $token)->firstOrFail();
    }
}
