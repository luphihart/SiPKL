@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="mx-auto grid grid-cols-1 gap-6 lg:grid-cols-2 max-w-4xl">
    <div class="surface-card rounded-2xl p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">Informasi Profil</h2>
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                <input type="email" value="{{ $user->email }}" disabled class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon / WA</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Profil <span class="font-normal text-slate-500">(1 foto JPG/PNG/WebP, maks 10 MB — digunakan juga pada Kartu Siswa)</span></label>
                <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp" class="w-full text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold">
            </div>
            <button type="submit" class="rounded-xl btn-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-95 cursor-pointer">
                Simpan Profil
            </button>
        </form>
    </div>

    <div class="surface-card rounded-2xl p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">Ubah Kata Sandi</h2>
        <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Saat Ini</label>
                <input type="password" name="current_password" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru</label>
                <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                <input type="password" name="password_confirmation" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                Perbarui Kata Sandi
            </button>
        </form>
    </div>
</div>
@endsection
