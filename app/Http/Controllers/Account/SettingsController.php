<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        assert($user instanceof User);

        return view('account.settings', ['user' => $user]);
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        if (! $user->hasPassword()) {
            return redirect()
                ->route('settings.edit')
                ->with('error', __('Akun ini masuk melalui Google sehingga belum memiliki kata sandi.'));
        }

        $user->update([
            'password' => (string) $request->validated('password'),
        ]);

        return redirect()
            ->route('settings.edit')
            ->with('success', __('Kata sandi berhasil diperbarui.'));
    }
}
