<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    private const PESAN = [
        'nama.required' => 'Nama lengkap wajib diisi.',
        'nama.string' => 'Nama lengkap harus berupa teks.',
        'nama.max' => 'Nama lengkap maksimal 100 karakter.',
        'email.required' => 'Email wajib diisi.',
        'email.email' => 'Format email tidak valid.',
        'email.max' => 'Email maksimal 150 karakter.',
        'email.unique' => 'Email sudah digunakan oleh akun lain.',
        'password.string' => 'Kata sandi harus berupa teks.',
        'password.min' => 'Kata sandi baru minimal 8 karakter.',
        'password.max' => 'Kata sandi baru maksimal 72 karakter.',
        'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        'current_password.required_with' => 'Kata sandi saat ini wajib diisi.',
        'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
        'kolom.required' => 'Kolom wajib diisi.',
        'kolom.in' => 'Kolom tidak valid.',
    ];

    private function aturan($user): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id_user, 'id_user')],
            'password' => ['nullable', 'string', 'min:8', 'max:72', 'confirmed'],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
        ];
    }

    public function cek(Request $request)
    {
        $user = $request->user();
        abort_unless($user->status_akun === 'aktif', 403);
        $kolom = $request->validate(['kolom' => ['required', Rule::in(['nama', 'email'])]], self::PESAN)['kolom'];
        $validator = Validator::make(
            [$kolom => $request->input('nilai')],
            [$kolom => $this->aturan($user)[$kolom]],
            self::PESAN
        );
        return response()->json(['pesan' => $validator->errors()->first($kolom) ?: null]);
    }

    public function edit(Request $request)
    {
        abort_unless($request->user()->status_akun === 'aktif', 403);

        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        abort_unless($user->status_akun === 'aktif', 403);
        $data = $request->validate($this->aturan($user), self::PESAN);
        $user->fill(['nama' => $data['nama'], 'email' => $data['email']]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return back()->with('success', 'Profil berhasil disimpan.');
    }
}
