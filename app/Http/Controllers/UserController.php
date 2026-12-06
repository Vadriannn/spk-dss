<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::with('role')->orderBy('id')->get();
        $roles = Role::orderBy('id')->get();

        return view('users.index', compact('users', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:users,nama'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'roles_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $role = Role::findOrFail($data['roles_id']);

        User::create([
            'nama' => $data['nama'],
            'email' => $data['email'],
            'roles_id' => $role->id,
            'password' => Hash::make($data['password']),
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Akun pengguna ' . $data['nama'] . ' (' . $role->nama . ') berhasil dibuat.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('users', 'nama')->ignore($user->id)],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'roles_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $newRole = Role::findOrFail($data['roles_id']);
        $managerRoleId = Role::managerRole()->id;

        if ($user->isManager() && $newRole->kode !== 'manager' && User::where('roles_id', $managerRoleId)->count() <= 1) {
            return redirect()->route('users.index')
                ->withErrors(['roles_id' => 'Sistem harus memiliki minimal 1 akun berstatus Manager.']);
        }

        $updates = [
            'nama' => $data['nama'],
            'email' => $data['email'],
            'roles_id' => $newRole->id,
        ];

        if (! empty($data['password'])) {
            $updates['password'] = Hash::make($data['password']);
        }

        $user->update($updates);

        return redirect()->route('users.index')
            ->with('success', 'Akun ' . $user->nama . ' berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('users.index')
                ->withErrors(['hapus' => 'Anda tidak dapat menghapus akun yang sedang Anda gunakan.']);
        }

        $managerRoleId = Role::managerRole()->id;
        if ($user->isManager() && User::where('roles_id', $managerRoleId)->count() <= 1) {
            return redirect()->route('users.index')
                ->withErrors(['hapus' => 'Sistem harus menyisakan minimal 1 akun Manager.']);
        }

        $nama = $user->nama;
        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'Akun ' . $nama . ' berhasil dihapus.');
    }
}
