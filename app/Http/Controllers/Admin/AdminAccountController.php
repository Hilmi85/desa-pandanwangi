<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AuditTrail;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.account', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], ['email.unique' => 'Email tersebut sudah digunakan akun lain.']);
        $old = $user->only(['name', 'email']);
        $user->fill($data)->save();
        app(AuditTrail::class)->record('update', $user, 'Mengubah profil pribadi', $old, $user->only(['name', 'email']));

        return back()->with('status', 'Profil berhasil diperbarui.');
    }
}
