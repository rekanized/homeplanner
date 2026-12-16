<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        $setup = ! User::exists();
        if (! $setup && Setting::get('auth_mode', 'manual') !== 'google') {
            return redirect()->route('login')->with('error', 'Google sign-in is disabled.');
        }

        if (! $setup) {
            session()->forget('google_setup');
        }
        $pending = session()->has('google_setup') ? decrypt(session('google_setup')) : [];
        $clientId = $setup ? ($pending['google_client_id'] ?? null) : Setting::get('google_client_id');
        $redirectUri = $setup ? ($pending['google_redirect_uri'] ?? null) : Setting::get('google_redirect_uri');

        if (! $clientId || ! $redirectUri) {
            $route = $setup ? 'setup.index' : 'login';

            return redirect()->route($route)->with('error', 'Google OAuth not configured.');
        }

        $state = Str::random(64);
        session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid profile email',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(Request $request)
    {
        $pending = $request->session()->pull('google_setup');
        $setup = $pending !== null;
        $needsSetup = ! User::exists();
        $failureRoute = $needsSetup ? 'setup.index' : 'login';
        $expectedState = $request->session()->pull('google_oauth_state');
        $providedState = $request->input('state');

        if (! is_string($expectedState) || ! is_string($providedState) || $expectedState === '' || ! hash_equals($expectedState, $providedState)) {
            return redirect()->route($failureRoute)->with('error', 'Google sign-in could not be verified. Please try again.');
        }

        if ($request->filled('error')) {
            return redirect()->route($failureRoute)->with('error', 'Google sign-in was cancelled or denied.');
        }

        if ($setup !== $needsSetup || (! $setup && Setting::get('auth_mode') !== 'google')) {
            return redirect()->route($failureRoute)->with('error', 'Google sign-in is disabled.');
        }

        $code = $request->input('code');
        if (! is_string($code) || $code === '') {
            return redirect()->route($failureRoute)->with('error', 'Google sign-in failed (no authorization code).');
        }

        $credentials = $setup ? decrypt($pending) : Setting::getMany([
            'google_client_id' => null,
            'google_client_secret' => null,
            'google_redirect_uri' => null,
        ]);

        // Exchange code for token
        try {
            $response = Http::asForm()->connectTimeout(5)->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'client_id' => $credentials['google_client_id'],
                'client_secret' => $credentials['google_client_secret'],
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => $credentials['google_redirect_uri'],
            ]);
        } catch (ConnectionException) {
            return redirect()->route($failureRoute)->with('error', 'Google sign-in is temporarily unavailable. Please try again.');
        }

        if ($response->failed()) {
            return redirect()->route($failureRoute)->with('error', 'Google sign-in could not be completed.');
        }

        $tokenData = $response->json();
        $accessToken = $tokenData['access_token'] ?? null;
        if (! is_string($accessToken) || $accessToken === '') {
            return redirect()->route($failureRoute)->with('error', 'Google returned an invalid sign-in response.');
        }

        // Get User Info
        try {
            $userResponse = Http::withToken($accessToken)
                ->connectTimeout(5)
                ->timeout(15)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (ConnectionException) {
            return redirect()->route($failureRoute)->with('error', 'Google sign-in is temporarily unavailable. Please try again.');
        }

        if ($userResponse->failed()) {
            return redirect()->route($failureRoute)->with('error', 'Google user information could not be retrieved.');
        }

        $googleUser = $userResponse->json();
        $email = Str::lower(trim((string) ($googleUser['email'] ?? '')));
        $googleId = (string) ($googleUser['sub'] ?? '');

        if ($email === '' || $googleId === '' || ($googleUser['email_verified'] ?? false) !== true) {
            return redirect()->route($failureRoute)->with('error', 'Google did not provide a verified email address.');
        }

        $fallbackName = trim(implode(' ', array_filter([
            $googleUser['given_name'] ?? null,
            $googleUser['family_name'] ?? null,
        ])));
        $name = trim((string) ($googleUser['name'] ?? $fallbackName));

        $user = DB::transaction(function () use ($setup, $credentials, $googleId, $email, $name, $googleUser) {
            if ($setup) {
                if (User::lockForUpdate()->exists()) {
                    return null;
                }
                foreach ($credentials as $key => $value) {
                    Setting::set($key, $value, 'auth');
                }
                Setting::set('auth_mode', 'google', 'auth');
                Setting::set('google_first_user_email', $email, 'auth');
                Setting::set('google_allowed_emails', $email, 'auth');
                $user = new User(['email' => $email, 'is_admin' => true]);
            } else {
                // A linked Google account keeps its identity even when its email changes.
                $user = User::where('google_id', $googleId)->lockForUpdate()->first();
                if (! $user) {
                    $user = User::whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
                    if ($user?->google_id !== null) {
                        return null;
                    }
                    if (! $user) {
                        $allowed = collect(explode(',', Setting::get('google_allowed_emails', '')))
                            ->map(fn ($address) => Str::lower(trim($address)));
                        if (! $allowed->containsStrict($email)) {
                            return null;
                        }
                        $user = new User(['email' => $email]);
                    }
                }
            }

            $user->name = $name !== '' ? $name : Str::before($email, '@');
            $user->google_id = $googleId;
            $user->avatar = $googleUser['picture'] ?? null;
            $user->email_verified_at ??= now();
            $user->save();

            return $user;
        }, 3);

        if (! $user) {
            return redirect()->route('login')->with('error', 'This Google account is not authorized for this household.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->to('/');
    }
}
