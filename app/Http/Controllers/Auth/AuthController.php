<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Support\HomePath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $login = Str::lower(trim((string) $request->input('username')));
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $credentials = [
            $field => $login,
            'password' => (string) $request->input('password'),
            'aktif' => true,
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'username' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();
        assert($user instanceof User);

        return redirect()->intended(HomePath::for($user));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'nama_lengkap' => trim((string) $request->input('nama_lengkap')),
            'username' => Str::lower(trim((string) $request->input('username'))),
            'no_kontak' => $request->input('no_kontak'),
            'password' => (string) $request->input('password'),
            'role' => UserRole::Pemesan,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('catalog.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $locale = $request->session()->get('locale');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (is_string($locale)) {
            $request->session()->put('locale', $locale);
        }

        return redirect()->route('login')->with('status', __('Anda telah keluar.'));
    }
}
