@extends('layouts.admin')

@section('title', 'Manajemen Staff')
@section('page_title', 'Manajemen Pengguna & Hak Akses')
@section('page_subtitle', 'Kelola akun Owner dan Admin Operasional saja (role lain telah dihapus)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Add Staff -->
    <form method="POST" action="{{ route('admin.users.store') }}" data-live-validate class="lg:col-span-4 bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-4">
        @csrf
        <h2 class="font-extrabold text-[#242124]">Tambah Akun Staff Baru</h2>
        <div data-field-group>
            <label class="block text-xs font-bold mb-1">Nama Lengkap *</label>
            <input type="text" name="name" value="{{ old('name') }}" required minlength="2" maxlength="60" data-label="Nama lengkap"
                placeholder="Nama lengkap staff" class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
        </div>
        <div data-field-group>
            <label class="block text-xs font-bold mb-1">Email *</label>
            <input type="email" name="email" value="{{ old('email') }}" required data-validate-type="email" data-label="Alamat email"
                placeholder="nama@domain.com" class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
        </div>
        <div data-field-group>
            <label class="block text-xs font-bold mb-1">No. HP / WhatsApp (Opsional)</label>
            <input type="text" name="phone" value="{{ old('phone') }}" data-validate-type="whatsapp" data-label="Nomor WhatsApp"
                placeholder="Contoh: 081234567890" class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
        </div>
        <div data-field-group>
            <label class="block text-xs font-bold mb-1">Role (Hanya Owner &amp; Admin) *</label>
            <select name="role_id" required data-label="Role" class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>{{ $role->display_name }}</option>
                @endforeach
            </select>
        </div>
        <div data-field-group>
            <label class="block text-xs font-bold mb-1">Kata Sandi *</label>
            <input type="password" name="password" id="create-staff-password" required minlength="8" data-validate-type="password" data-label="Kata sandi"
                placeholder="Minimal 8 karakter" class="w-full px-3.5 py-2.5 rounded-xl border border-[#242124]/15 text-sm">
            <ul id="password-rules-checklist" class="mt-2 space-y-1 text-[11px] text-[#242124]/65">
                <li data-rule="len">&bull; Minimal 8 karakter</li>
                <li data-rule="upper">&bull; Minimal 1 huruf besar (A-Z)</li>
                <li data-rule="num">&bull; Minimal 1 angka (0-9)</li>
                <li data-rule="sym">&bull; Minimal 1 simbol (! @ # $ %)</li>
            </ul>
        </div>
        <button type="submit" class="w-full py-3 rounded-xl brand-gradient text-white font-bold text-sm cursor-pointer">
            Buat Akun Staff
        </button>
    </form>

    <!-- Staff Table -->
    <div class="lg:col-span-8 bg-white rounded-2xl border border-[#8F1725]/10 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-[#242124]/10 flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-extrabold text-[#242124]">Daftar Pengguna Sistem</h2>
            <span class="text-xs font-semibold text-[#8F1725] bg-[#F8F1E9] px-3 py-1 rounded-full">Hanya Role Owner &amp; Admin</span>
        </div>
        <div class="divide-y divide-[#242124]/10">
            @foreach($users as $staff)
                <form method="POST" action="{{ route('admin.users.update', $staff) }}" data-live-validate class="p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-start text-xs">
                    @csrf
                    @method('PUT')
                    <div class="sm:col-span-3" data-field-group>
                        <input type="text" name="name" value="{{ $staff->name }}" required minlength="2" maxlength="60" data-label="Nama staff"
                            class="w-full px-2.5 py-1.5 rounded-lg border border-[#242124]/15 font-bold">
                    </div>
                    <div class="sm:col-span-3" data-field-group>
                        <input type="email" name="email" value="{{ $staff->email }}" required data-validate-type="email" data-label="Email"
                            class="w-full px-2.5 py-1.5 rounded-lg border border-[#242124]/15">
                    </div>
                    <div class="sm:col-span-2" data-field-group>
                        <input type="text" name="phone" value="{{ $staff->phone }}" data-validate-type="whatsapp" data-label="No. WA"
                            placeholder="0812..." class="w-full px-2.5 py-1.5 rounded-lg border border-[#242124]/15">
                    </div>
                    <div class="sm:col-span-2" data-field-group>
                        <select name="role_id" required data-label="Role" class="w-full px-2 py-1.5 rounded-lg border border-[#242124]/15 font-semibold">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" {{ $staff->role_id === $role->id ? 'selected' : '' }}>{{ $role->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2" data-field-group>
                        <input type="password" name="password" data-validate-type="password" data-label="Kata sandi baru" placeholder="Reset pass (opsional)"
                            class="w-full px-2.5 py-1.5 rounded-lg border border-[#242124]/15">
                    </div>
                    <div class="sm:col-span-12 flex items-center justify-end gap-3 pt-1">
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ $staff->is_active ? 'checked' : '' }} class="rounded text-[#8F1725]">
                            <span>Aktif</span>
                        </label>
                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#242124] text-white font-bold hover:bg-[#8F1725] cursor-pointer">Simpan</button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const pwdInput = document.getElementById('create-staff-password');
    const list = document.getElementById('password-rules-checklist');
    if (!pwdInput || !list) return;

    const updateChecklist = () => {
        const val = pwdInput.value || '';
        const checks = {
            len: val.length >= 8,
            upper: /[A-Z]/.test(val),
            num: /[0-9]/.test(val),
            sym: /[^A-Za-z0-9\s]/.test(val),
        };
        Object.entries(checks).forEach(([rule, ok]) => {
            const li = list.querySelector(`[data-rule="${rule}"]`);
            if (!li) return;
            li.className = ok ? 'text-emerald-700 font-bold' : 'text-[#242124]/65';
        });
    };

    pwdInput.addEventListener('input', updateChecklist);
});
</script>
@endpush
@endsection
