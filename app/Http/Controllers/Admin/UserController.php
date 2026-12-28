<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\InputValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $allowedRoles = [RoleName::Owner->value, RoleName::Admin->value];

        // Remove obsolete roles (dapur/packing/kurir) if any remain in DB
        $adminRoleId = Role::query()->where('name', RoleName::Admin->value)->value('id');
        $obsoleteRoleIds = Role::query()->whereNotIn('name', $allowedRoles)->pluck('id');
        if ($obsoleteRoleIds->isNotEmpty()) {
            User::query()->whereIn('email', [
                'dapur@miejebew.local',
                'packing@miejebew.local',
                'kurir@miejebew.local',
            ])->delete();

            if ($adminRoleId !== null) {
                User::query()->whereIn('role_id', $obsoleteRoleIds)->update(['role_id' => $adminRoleId]);
            }

            Role::query()->whereIn('id', $obsoleteRoleIds)->delete();
        }

        return view('admin.users.index', [
            'users' => User::query()->with('role')->orderBy('role_id')->orderBy('name')->get(),
            'roles' => Role::query()->whereIn('name', $allowedRoles)->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedRoleIds = Role::query()
            ->whereIn('name', [RoleName::Owner->value, RoleName::Admin->value])
            ->pluck('id')
            ->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'email' => array_merge(InputValidation::emailRules(true), ['unique:users,email']),
            'phone' => InputValidation::whatsappRules(false),
            'role_id' => ['required', 'integer', Rule::in($allowedRoleIds)],
            'password' => InputValidation::passwordRules(true),
        ], [
            'name.required' => 'Nama lengkap staff wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'name.max' => 'Nama lengkap maksimal 60 karakter.',
            'email.required' => 'Alamat email staff wajib diisi.',
            'email.unique' => 'Email tersebut sudah terdaftar untuk akun lain.',
            'role_id.required' => 'Pilih peran (Owner atau Admin) untuk akun ini.',
            'role_id.in' => 'Peran yang tersedia hanya Owner dan Admin.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        User::query()->create([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'role_id' => $validated['role_id'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return back()->with('success', "Akun {$validated['name']} berhasil dibuat.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $allowedRoleIds = Role::query()
            ->whereIn('name', [RoleName::Owner->value, RoleName::Admin->value])
            ->pluck('id')
            ->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'email' => array_merge(InputValidation::emailRules(true), [Rule::unique('users', 'email')->ignore($user->id)]),
            'phone' => InputValidation::whatsappRules(false),
            'role_id' => ['required', 'integer', Rule::in($allowedRoleIds)],
            'password' => InputValidation::passwordRules(false),
        ], [
            'name.required' => 'Nama lengkap staff wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'name.max' => 'Nama lengkap maksimal 60 karakter.',
            'email.required' => 'Alamat email staff wajib diisi.',
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'role_id.required' => 'Pilih peran (Owner atau Admin).',
            'role_id.in' => 'Peran yang tersedia hanya Owner dan Admin.',
        ]);

        $data = [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'role_id' => $validated['role_id'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        if ($user->id === $request->user()->id && ! $data['is_active']) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update($data);

        return back()->with('success', "Data pengguna {$user->name} diperbarui.");
    }
}
