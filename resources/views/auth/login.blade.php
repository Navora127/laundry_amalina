@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
<div class="mb-8">
    <p class="font-mono text-xs font-bold uppercase tracking-[0.2em] text-brand-600">Akses / 01</p>
    <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">Masuk ke akun Anda</h1>
    <p class="mt-2 text-sm text-slate-500">Pantau laundry dan kelola pesanan dengan mudah.</p>
</div>

@include('components.flash')

<form method="POST" action="{{ route('login') }}" class="space-y-5">
    @csrf
    <div>
        <label for="email" class="form-label">Email atau nomor WhatsApp</label>
        <input id="email" name="email" type="text" value="{{ old('email') }}" autocomplete="username" required autofocus class="form-input" placeholder="Email staff atau 08xxxxxxxxxx">
        @error('email')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password" class="form-label">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required class="form-input" placeholder="Masukkan password">
        @error('password')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <label class="flex items-center gap-2 text-sm text-slate-600">
        <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" @checked(old('remember'))>
        Ingat saya
    </label>
    <button type="submit" class="btn-primary w-full">Masuk</button>
</form>

<p class="mt-4 text-center text-xs leading-5 text-slate-500">
    Lupa password atau butuh bantuan? Hubungi helpdesk di
    <a href="mailto:info.amalina@gmail.com" class="font-semibold text-brand-700 hover:text-brand-800">info.amalina@gmail.com</a>.
</p>

<p class="mt-4 text-center text-sm text-slate-500">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:text-brand-800">Daftar sekarang</a></p>
@endsection
