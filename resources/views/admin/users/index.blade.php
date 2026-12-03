@extends('layouts.admin')

@section('title', 'Manajemen Staff')
@section('page_title', 'Manajemen Pengguna & Hak Akses')
@section('page_subtitle', 'Kelola akun Owner, Admin/Kasir, Dapur, Packing, dan Kurir')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Add Staff -->
    <form method="POST" action="{{ route('admin.users.store') }}" class="lg:col-span-4 bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-4">
        @csrf
        <h2 class="font-extrabold text-[#242124]">Tambah Akun Staff Baru</h2>
        <div>
            <label class="block text-xs font-bold mb-1">Nama Lengkap *</label>
            <input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
        </div>
        <div>
            <label class="block text-xs font-bold mb-1">Email *</label>
            <input type="email" name="email" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
        </div>
        <div>
            <label class="block text-xs font-bold mb-1">No. HP / WA</label>
            <input type="text" name="phone" class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
        </div>
        <div>
            <label class="block text-xs font-bold mb-1">Role *</label>
            <select name="role_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
                @foreach($roles as $role)
                    <option value="{{ $role->id }}">{{ $role->display_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold mb-1">Kata Sandi (min. 8 karakter) *</label>
            <input type="password" name="password" required minlength="8" class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
        </div>
        <button type="submit" class="w-full py-3 rounded-xl brand-gradient text-white font-bold text-sm cursor-pointer">
            Buat Akun Staff
        </button>
    </form>

    <!-- Staff Table -->
    <div class="lg:col-span-8 bg-white rounded-2xl border border-[#8F1725]/10 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-[#242124]/10">
            <h2 class="font-extrabold text-[#242124]">Daftar Pengguna Sistem</h2>
        </div>
        <div class="divide-y divide-[#242124]/10">
            @foreach($users as $staff)
                <form method="POST" action="{{ route('admin.users.update', $staff) }}" class="p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center text-xs">
                    @csrf
                    @method('PUT')
                    <div class="sm:col-span-3">
                        <input type="text" name="name" value="{{ $staff->name }}" required class="w-full px-2.5 py-1.5 rounded-lg border border-[#242124]/15 font-bold">
                    </div>
                    <div class="sm:col-span-3">
                        <input type="email" name="email" value="{{ $staff->email }}" required class="w-full px-2.5 py-1.5 rounded-lg border border-[#242124]/15">
                    </div>
                    <div class="sm:col-span-2">
                        <select name="role_id" class="w-full px-2 py-1.5 rounded-lg border border-[#242124]/15 font-semibold">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" {{ $staff->role_id === $role->id ? 'selected' : '' }}>{{ $role->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <input type="password" name="password" placeholder="Reset pass (opsional)" class="w-full px-2.5 py-1.5 rounded-lg border border-[#242124]/15">
                    </div>
                    <div class="sm:col-span-2 flex items-center justify-end gap-2">
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ $staff->is_active ? 'checked' : '' }} class="rounded text-[#8F1725]">
                            <span>Aktif</span>
                        </label>
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#242124] text-white font-bold hover:bg-[#8F1725] cursor-pointer">Simpan</button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
</div>
@endsection
