<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()->load(['studentProfile.major', 'studentProfile.schoolClass', 'supervisorProfile.company'])]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'avatar.image' => 'Foto profil harus berupa gambar (JPG, PNG, atau WebP).',
            'avatar.mimes' => 'Foto profil harus berupa gambar (JPG, PNG, atau WebP).',
            'avatar.max' => 'Ukuran foto profil maksimal 10 MB.',
        ]);

        $updates = [
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
        ];

        $oldAvatar = null;
        if ($request->hasFile('avatar')) {
            $oldAvatar = $user->avatar_path;
            $updates['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($updates);
        if ($oldAvatar && $oldAvatar !== $user->avatar_path) {
            Storage::disk('public')->delete($oldAvatar);
        }
        AuditLogService::log('profile.updated', "{$user->name} memperbarui profil.", $user);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update(['password' => $validated['password']]);
        $request->session()->regenerate();
        AuditLogService::log('profile.password_changed', "{$user->name} mengubah kata sandi.", $user);

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
