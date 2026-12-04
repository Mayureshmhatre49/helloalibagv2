<?php

namespace App\Http\Controllers;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    /**
     * Show the enrollment QR code. A secret is only ever revealed while the
     * account has NO secret yet; once a secret exists (confirmed, or a legacy
     * unconfirmed one) the user must pass the challenge instead. The pending
     * secret lives in the session and is persisted only after a valid OTP.
     */
    public function setup(Request $request)
    {
        $user = $request->user();

        if ($user->two_factor_secret || $user->two_factor_confirmed_at) {
            return session('2fa.verified')
                ? redirect()->route('admin.dashboard')
                : redirect()->route('2fa.challenge');
        }

        $google2fa = app('pragmarx.google2fa');

        $secret = $request->session()->get('2fa.pending_secret');
        if (!$secret) {
            $secret = $google2fa->generateSecretKey();
            $request->session()->put('2fa.pending_secret', $secret);
        }

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd()
        );
        $qrSvg = (new Writer($renderer))->writeString($qrCodeUrl);

        return view('auth.2fa.setup', [
            'secret' => $secret,
            'qrSvg' => $qrSvg,
        ]);
    }

    public function confirmSetup(Request $request)
    {
        $request->validate([
            'one_time_password' => 'required|string|size:6',
        ]);

        $user = $request->user();

        // Already enrolled: enrollment cannot be redone from here.
        if ($user->two_factor_secret || $user->two_factor_confirmed_at) {
            return redirect()->route('2fa.challenge');
        }

        $secret = $request->session()->get('2fa.pending_secret');
        if (!$secret) {
            return redirect()->route('2fa.setup');
        }

        $google2fa = app('pragmarx.google2fa');

        $valid = $google2fa->verifyKey($secret, $request->input('one_time_password'));

        if (!$valid) {
            return back()->withErrors(['one_time_password' => 'Invalid code. Please try again.']);
        }

        $user->update([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ]);
        $request->session()->forget('2fa.pending_secret');
        $request->session()->regenerate();
        session(['2fa.verified' => true]);

        return redirect()->intended(route('admin.dashboard'))->with('success', '2FA enabled successfully.');
    }

    public function challenge()
    {
        return view('auth.2fa.challenge');
    }

    public function verify(Request $request)
    {
        $request->validate([
            'one_time_password' => 'required|string|size:6',
        ]);

        $user = $request->user();

        if (!$user->two_factor_secret) {
            return redirect()->route('2fa.setup');
        }

        $google2fa = app('pragmarx.google2fa');

        $valid = $google2fa->verifyKey($user->two_factor_secret, $request->input('one_time_password'));

        if (!$valid) {
            return back()->withErrors(['one_time_password' => 'Invalid code. Please try again.']);
        }

        $request->session()->regenerate();
        session(['2fa.verified' => true]);

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * Disabling (and therefore re-enrolling) requires an already 2FA-verified
     * session, the account password AND a valid current OTP.
     */
    public function disable(Request $request)
    {
        $request->validate([
            'one_time_password' => 'required|string|size:6',
            'password' => 'required|current_password',
        ]);

        $user = $request->user();

        if (!$user->two_factor_secret || !session('2fa.verified')) {
            return redirect()->route('2fa.challenge');
        }

        $google2fa = app('pragmarx.google2fa');

        $valid = $google2fa->verifyKey($user->two_factor_secret, $request->input('one_time_password'));

        if (!$valid) {
            return back()->withErrors(['one_time_password' => 'Invalid code. Please try again.']);
        }

        $user->update([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ]);
        session()->forget('2fa.verified');

        return redirect()->back()->with('success', '2FA has been disabled.');
    }
}
