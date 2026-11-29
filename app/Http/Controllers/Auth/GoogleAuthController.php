<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\HomePath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): SymfonyRedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            Log::warning('Google OAuth callback gagal.', ['exception' => $exception]);

            return $this->failed();
        }

        assert($googleUser instanceof SocialiteUser);

        $googleId = $googleUser->getId();
        $email = $googleUser->getEmail();

        if ($googleId === '') {
            return $this->failed();
        }

        if (! is_string($email) || $email === '' || ! $this->emailIsVerified($googleUser)) {
            return $this->failed();
        }

        $email = Str::lower($email);

        $user = User::where('google_id', $googleId)->first();

        if ($user !== null && ! $user->hasRole(UserRole::Pemesan)) {
            return $this->failed();
        }

        if ($user === null) {
            $user = User::where('email', $email)->first();

            // Akun staf atau akun yang sudah terikat ke Google lain tidak boleh ditautkan (BR-047, BR-048).
            if ($user !== null && (! $user->hasRole(UserRole::Pemesan) || $user->google_id !== null)) {
                return $this->failed();
            }

            $user ??= User::create([
                'nama_lengkap' => $this->displayName($googleUser, $email),
                'username' => $this->uniqueUsername($email),
                'email' => $email,
                'google_id' => $googleId,
                'password' => null,
                'role' => UserRole::Pemesan,
                'aktif' => true,
            ]);

            if ($user->google_id === null) {
                $user->google_id = $googleId;
                $user->save();
            }
        }

        if (! $user->aktif) {
            return $this->failed();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(HomePath::for($user));
    }

    private function emailIsVerified(SocialiteUser $googleUser): bool
    {
        return (bool) filter_var($googleUser->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    private function displayName(SocialiteUser $googleUser, string $email): string
    {
        $name = $googleUser->getName() ?: Str::before($email, '@');

        return Str::limit((string) $name, 100, '');
    }

    private function uniqueUsername(string $email): string
    {
        $base = preg_replace('/[^a-z0-9_-]+/', '', Str::lower(Str::before($email, '@'))) ?? '';
        $base = trim(Str::substr($base, 0, 40), '-_');

        if ($base === '') {
            $base = 'pemesan';
        }

        $username = $base;
        $suffix = 1;

        while (User::where('username', $username)->exists()) {
            $suffix++;
            $tail = '-'.$suffix;
            $username = Str::substr($base, 0, 50 - strlen($tail)).$tail;
        }

        return $username;
    }

    private function failed(): RedirectResponse
    {
        return redirect()
            ->route('login')
            ->withErrors(['google' => __('Masuk dengan Google gagal. Silakan coba lagi atau masuk dengan username dan kata sandi.')]);
    }
}
