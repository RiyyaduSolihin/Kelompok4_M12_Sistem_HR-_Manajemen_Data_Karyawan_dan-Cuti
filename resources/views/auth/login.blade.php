<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Login HR - Araya Business Hub</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center bg-[var(--bg)] px-4 py-10 antialiased">

    <main class="w-full max-w-[460px] bg-[var(--surface)] border border-[var(--line)] rounded-[var(--radius-lg)] shadow-[var(--shadow)] px-6 sm:px-8 py-8">
        <h1 class="text-center text-2xl font-bold font-head text-[var(--text)] tracking-tight mb-8">
            LOGIN HR
        </h1>

        <form action="#" method="POST" class="flex flex-col">
            @csrf

            <!-- Username -->
            <div class="mb-5">
                <label for="username" class="block text-sm font-semibold text-[var(--text)] mb-2">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="{{ old('username') }}"
                    placeholder="Username..."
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
            </div>

            <!-- Tautan login karyawan -->
            <a href="#" class="self-start mt-2 text-xs text-[var(--primary)] hover:underline">
                Login untuk Karyawan
            </a>

            <!-- Tombol login -->
            <button
                type="submit"
                class="w-full h-[var(--control-h)] mt-8 bg-[var(--primary)] hover:bg-[var(--primary-hover)] text-[var(--on-primary)] text-sm font-semibold tracking-wide rounded-[var(--radius-sm)] transition cursor-pointer"
            >
                LOGIN
            </button>
        </form>
    </main>

</body>
</html>
