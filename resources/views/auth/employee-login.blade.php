<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Login Karyawan - Araya Business Hub</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center bg-[var(--bg)] px-4 py-10 antialiased">

    <main class="w-full max-w-[460px] bg-[var(--surface)] border border-[var(--line)] rounded-[var(--radius-lg)] shadow-[var(--shadow)] px-6 sm:px-8 py-8">
        <h1 class="text-center text-2xl font-bold font-head text-[var(--text)] tracking-tight mb-2">
            LOGIN KARYAWAN
        </h1>
        <p class="text-center text-xs text-[var(--text-muted)] mb-6">
            Masuk menggunakan <strong>Email</strong> atau <strong>NIK Karyawan</strong> Anda untuk mengajukan dan memantau cuti.
        </p>

        @if(session('status'))
            <div class="mb-5 bg-[var(--success-bg)] border-l-4 border-[var(--success-solid)] p-3 rounded-[var(--radius-sm)] text-xs font-semibold text-[var(--success-fg)]">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 bg-[var(--danger-bg)] border-l-4 border-[var(--danger-solid)] p-3 rounded-[var(--radius-sm)] text-xs font-semibold text-[var(--danger-fg)]">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('employee.login.authenticate') }}" method="POST" class="flex flex-col">
            @csrf

            <!-- Email atau NIK Karyawan -->
            <div class="mb-5">
                <label for="identifier" class="block text-sm font-semibold text-[var(--text)] mb-2">Email atau NIK Karyawan</label>
                <input
                    type="text"
                    id="identifier"
                    name="identifier"
                    value="{{ old('identifier') }}"
                    placeholder="Contoh: EMP-1004 atau budi@araya.com"
                    autocomplete="username"
                    required
                    autofocus
                    class="w-full h-[44px] px-3 bg-[var(--surface)] text-[var(--text)] border border-[var(--line)] rounded-[var(--radius-sm)] placeholder:text-[var(--line-strong)] focus:outline-none focus:border-[var(--primary)] focus:ring-2 focus:ring-[var(--primary-soft)] transition"
                >
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-sm font-semibold text-[var(--text)] mb-2">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Password..."
                    autocomplete="current-password"
                    required
                    class="w-full h-[44px] px-3 bg-[var(--surface)] text-[var(--text)] border border-[var(--line)] rounded-[var(--radius-sm)] placeholder:text-[var(--line-strong)] focus:outline-none focus:border-[var(--primary)] focus:ring-2 focus:ring-[var(--primary-soft)] transition"
                >
                <p class="mt-1.5 text-[11px] text-[var(--text-muted)]">
                    Karyawan baru yang belum memiliki akun dapat masuk menggunakan <strong>NIK</strong> sebagai username dan password awal.
                </p>
            </div>

            <!-- Tautan kembali ke login HR -->
            <a href="{{ route('login') }}" class="self-start mt-3 text-xs text-[var(--primary)] hover:underline">
                &larr; Kembali ke Login HR
            </a>

            <!-- Tombol login -->
            <button
                type="submit"
                class="w-full h-[var(--control-h)] mt-7 bg-[var(--primary)] hover:bg-[var(--primary-hover)] text-[var(--on-primary)] text-sm font-semibold tracking-wide rounded-[var(--radius-sm)] transition cursor-pointer"
            >
                LOGIN KARYAWAN
            </button>
        </form>
    </main>

</body>
</html>
