<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function index()
    {
        return view('pages.profile');
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $request->merge([
            'username' => strtolower(trim((string) $request->input('username'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username,'.$user->id],
            'nim' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:100'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ], [
            'username.unique' => 'Username ini sudah digunakan oleh pengguna lain.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $updateData = [
            'name' => trim($data['name']),
            'username' => $data['username'],
            'nim' => $data['nim'] !== null ? trim($data['nim']) : null,
            'phone' => $data['phone'] !== null ? trim($data['phone']) : null,
            'position' => $data['position'] !== null ? trim($data['position']) : null,
        ];

        $passwordChanged = $request->filled('password');
        if ($passwordChanged) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $user->update($updateData);

        if ($passwordChanged) {
            $request->session()->regenerate();
        }

        return back()->with('status', 'Profil dan password Anda berhasil diperbarui.');
    }
}
