<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        assert($user instanceof User);

        return view('account.profile', ['user' => $user]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        assert($user instanceof User);

        $data = $request->validated();

        if ($user->google_id !== null) {
            unset($data['email']);
        }

        $user->update($data);

        return redirect()
            ->route('profile.edit')
            ->with('success', __('Profil berhasil diperbarui.'));
    }
}
