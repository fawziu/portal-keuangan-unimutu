<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::where('role', 'bendahara')
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'jabatan' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'bendahara',
            'jabatan' => $validated['jabatan'] ?? 'Bendahara Universitas',
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', "Akun Bendahara {$validated['name']} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if (! $user->isBendahara()) {
            abort(403, 'Hanya akun Bendahara yang dapat dikelola.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'jabatan' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => 'bendahara',
            'jabatan' => $validated['jabatan'] ?? $user->jabatan,
            'is_active' => $user->id === $request->user()->id ? true : $request->boolean('is_active', false),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        return redirect()
            ->route('users.index')
            ->with('success', "Data akun Bendahara {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if (! $user->isBendahara()) {
            abort(403, 'Hanya akun Bendahara yang dapat dikelola.');
        }

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.']);
        }

        if ($user->transaksi()->exists() || $user->transferKas()->exists() || $user->rekonsiliasi()->exists()) {
            $user->update(['is_active' => false]);
            return redirect()
                ->route('users.index')
                ->with('success', "Akun Bendahara {$user->name} memiliki riwayat transaksi sehingga dinonaktifkan alih-alih dihapus permanen.");
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', "Akun Bendahara {$name} berhasil dihapus.");
    }
}
