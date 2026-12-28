<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Portal Karyawan - Araya Business Hub')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $authUser = auth()->user();
    $authEmployee = $authUser?->employee;
    $portalUser = $portalUser ?? [
        'nama' => $authEmployee?->nama ?? $authUser?->name ?? 'Karyawan',
        'nik' => $authEmployee?->nik ?? '-',
        'email' => $authUser?->email ?? '-',
    ];
    $navActiveClass = 'flex items-center gap-3 px-3 py-2 rounded-[var(--radius-sm)] text-sm font-semibold bg-[var(--primary-soft)] text-[var(--primary)]';
    $navIdleClass = 'flex items-center gap-3 px-3 py-2 rounded-[var(--radius-sm)] text-sm font-normal text-[var(--text)] hover:bg-[var(--surface-2)] transition';
    $activeMenu = $activeMenu ?? 'pengajuan-cuti';
@endphp
<body class="min-h-screen flex flex-col antialiased">

    <!-- Top Navbar -->
    <header class="h-[56px] bg-[var(--surface)] border-b border-[var(--line)] px-4 sm:px-6 flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-3 w-auto lg:w-[240px]">
            <button
                type="button"
                onclick="toggleEmployeeSidebar()"
                class="lg:hidden w-9 h-9 flex items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-muted)] hover:bg-[var(--surface-2)] transition cursor-pointer"
                title="Buka menu navigasi"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>

            <a href="{{ route('portal.leave-requests.index') }}" class="text-xl font-bold font-head text-[var(--primary)] tracking-tight whitespace-nowrap">
                Araya Business Hub
            </a>
        </div>

        <!-- Pencarian Global -->
        <div class="hidden sm:block flex-1 max-w-xl mx-4 lg:mx-8">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[var(--text-muted)]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                    </svg>
                </div>
                <input
                    type="text"
                    placeholder="Cari riwayat cuti, alasan, atau tanggal..."
                    class="w-full h-[40px] pl-9 pr-4 text-sm bg-[var(--surface)] border border-[var(--line)] rounded-[var(--radius-sm)] text-[var(--text)] placeholder-[var(--text-muted)] focus:outline-none focus:ring-2 focus:ring-[var(--primary)] transition"
                >
            </div>
        </div>

        <!-- Notifikasi & Profil -->
        <div class="flex items-center gap-2 sm:gap-4">
            <button type="button" class="w-9 h-9 rounded-full flex items-center justify-center text-[var(--text-muted)] hover:bg-[var(--surface-2)] transition relative cursor-pointer" title="Notifikasi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                </svg>
                <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[var(--pending-solid)] ring-2 ring-[var(--surface)]"></span>
            </button>

            <div class="flex items-center gap-2.5 py-1 pl-1 pr-3 rounded-full border border-[var(--line)]">
                <div class="w-8 h-8 rounded-full bg-[var(--primary-soft)] text-[var(--primary)] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                    </svg>
                </div>
                <div class="hidden sm:flex flex-col leading-tight">
                    <span class="text-sm font-semibold text-[var(--text)]">{{ $portalUser['nama'] }}</span>
                    <span class="text-[11px] text-[var(--text-muted)]">Karyawan · {{ $portalUser['nik'] }}</span>
                </div>
            </div>
        </div>
    </header>

    <div class="flex-1 flex relative">
        <!-- Backdrop sidebar mobile -->
        <div id="employee-sidebar-backdrop" onclick="toggleEmployeeSidebar()" class="fixed inset-0 bg-black/30 z-40 hidden lg:hidden"></div>

        <!-- Sidebar Portal Karyawan -->
        <aside id="employee-sidebar" class="w-[240px] shrink-0 bg-[var(--surface)] border-r border-[var(--line)] py-5 px-3 flex flex-col justify-between fixed lg:static inset-y-0 left-0 z-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 lg:transition-none shadow-lg lg:shadow-none h-full lg:h-auto lg:min-h-[calc(100vh-56px)]">
            <div class="space-y-6">
                <div>
                    <h3 class="px-3 text-xs font-semibold text-[var(--text-muted)] tracking-wider mb-2 font-head uppercase">
                        Portal karyawan
                    </h3>
                    <nav class="space-y-1">
                        <a href="{{ route('portal.leave-requests.index') }}" class="{{ $activeMenu === 'pengajuan-cuti' ? $navActiveClass : $navIdleClass }}">
                            <svg class="w-4 h-4 shrink-0 {{ $activeMenu === 'pengajuan-cuti' ? '' : 'text-[var(--text-muted)]' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>
                            <span>Pengajuan cuti</span>
                        </a>
                        <a href="#" class="{{ $activeMenu === 'ringkasan-jatah' ? $navActiveClass : $navIdleClass }}">
                            <svg class="w-4 h-4 shrink-0 {{ $activeMenu === 'ringkasan-jatah' ? '' : 'text-[var(--text-muted)]' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                            <span>Ringkasan jatah cuti</span>
                        </a>
                    </nav>
                </div>

                <div>
                    <h3 class="px-3 text-xs font-semibold text-[var(--text-muted)] tracking-wider mb-2 font-head uppercase">
                        Akun
                    </h3>
                    <nav class="space-y-1">
                        <a href="#" class="{{ $activeMenu === 'pengaturan' ? $navActiveClass : $navIdleClass }}">
                            <svg class="w-4 h-4 shrink-0 text-[var(--text-muted)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <span>Pengaturan</span>
                        </a>

                        <!-- Keluar -->
                        <form action="{{ route('employee.logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="{{ $navIdleClass }} w-full text-left cursor-pointer">
                                <svg class="w-4 h-4 shrink-0 text-[var(--text-muted)]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                </svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </nav>
                </div>
            </div>

            <!-- Info Akun yang Sedang Login -->
            <div class="mt-6 border border-[var(--line)] rounded-[var(--radius-sm)] px-3 py-2.5">
                <p class="flex items-center gap-2 text-xs font-semibold text-[var(--text)]">
                    <span class="w-2 h-2 rounded-full bg-[var(--success-solid)]"></span>
                    Masuk sebagai: Karyawan
                </p>
                <p class="mt-0.5 pl-4 text-xs text-[var(--text-muted)] truncate">{{ $portalUser['email'] }}</p>
            </div>
        </aside>

        <main class="flex-1 p-4 sm:p-6 overflow-y-auto min-w-0">
            <div class="max-w-[1280px] mx-auto">
                @yield('content')
            </div>
        </main>
    </div>

    <script>
        function toggleEmployeeSidebar() {
            document.getElementById('employee-sidebar')?.classList.toggle('-translate-x-full');
            document.getElementById('employee-sidebar-backdrop')?.classList.toggle('hidden');
        }
    </script>

    @stack('scripts')
</body>
</html>
