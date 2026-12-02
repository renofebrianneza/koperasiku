<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        // Foto profil: unggah baru (mengganti yang lama) atau hapus.
        if ($request->hasFile('foto')) {
            $this->hapusFotoLama($user->foto);
            $file = $request->file('foto');
            $nama = 'user-'.$user->id.'-'.time().'.'.$file->extension();
            $file->move(public_path('uploads/foto-profil'), $nama);
            $user->foto = 'uploads/foto-profil/'.$nama;
        } elseif ($request->boolean('hapus_foto')) {
            $this->hapusFotoLama($user->foto);
            $user->foto = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /** Hapus file foto lama; hanya yang berada di folder uploads/foto-profil. */
    private function hapusFotoLama(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/foto-profil/') && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
