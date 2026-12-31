@php
    /*
     * DATA CONTOH (sementara) — tampilan saja.
     * Nanti diganti backend dengan data dari controller / API persetujuan cuti:
     * - $tahun             : tahun yang ditampilkan
     * - $hrNik             : NIK akun HR yang sedang login (pengajuannya sendiri dikecualikan)
     * - $m13SyncCount      : jumlah data cuti disetujui yang tersedia untuk Modul M13
     * - $m13ContractUrl    : URL endpoint kontrak M13 (tombol "Cek kontrak M13")
     * - $leaveRequests     : pengajuan cuti karyawan lain, setiap baris:
     *     ['id', 'nama', 'nik', 'divisi', 'tanggal_mulai' (Y-m-d), 'tanggal_selesai' (Y-m-d),
     *      'jumlah_hari', 'jatah_cuti', 'sisa_cuti', 'alasan_cuti', 'status' (pending|disetujui|ditolak), 'alasan_penolakan',
     *      'jabatan', 'tanggal_pengajuan' (Y-m-d)]
     */
    $tahun = $tahun ?? (int) date('Y');
    $hrNik = $hrNik ?? 'EMP-1001';
    $m13ContractUrl = $m13ContractUrl ?? '#';
    $leaveRequests = $leaveRequests ?? [
        ['id' => 102, 'tanggal_pengajuan' => $tahun.'-11-10', 'nama' => 'Budi Santoso', 'nik' => 'EMP-1004', 'jabatan' => 'Analis Data', 'divisi' => 'Teknologi Informasi', 'tanggal_mulai' => $tahun.'-11-16', 'tanggal_selesai' => $tahun.'-11-18', 'jumlah_hari' => 3, 'jatah_cuti' => 12, 'sisa_cuti' => 9, 'alasan_cuti' => 'Keperluan administrasi pribadi', 'status' => 'pending', 'alasan_penolakan' => null],
        ['id' => 104, 'tanggal_pengajuan' => $tahun.'-11-12', 'nama' => 'Andi Pratama', 'nik' => 'EMP-1002', 'jabatan' => 'Software Engineer', 'divisi' => 'Teknologi Informasi', 'tanggal_mulai' => $tahun.'-11-23', 'tanggal_selesai' => $tahun.'-11-25', 'jumlah_hari' => 3, 'jatah_cuti' => 12, 'sisa_cuti' => 12, 'alasan_cuti' => 'Menghadiri pernikahan saudara kandung di Yogyakarta', 'status' => 'pending', 'alasan_penolakan' => null],
        ['id' => 105, 'tanggal_pengajuan' => $tahun.'-11-28', 'nama' => 'Dewi Anggraini', 'nik' => 'EMP-1006', 'jabatan' => 'Staf Operasional', 'divisi' => 'Operasional', 'tanggal_mulai' => $tahun.'-12-07', 'tanggal_selesai' => $tahun.'-12-08', 'jumlah_hari' => 2, 'jatah_cuti' => 12, 'sisa_cuti' => 10, 'alasan_cuti' => 'Mengurus perpanjangan dokumen kependudukan', 'status' => 'pending', 'alasan_penolakan' => null],
        ['id' => 101, 'tanggal_pengajuan' => $tahun.'-08-01', 'nama' => 'Budi Santoso', 'nik' => 'EMP-1004', 'jabatan' => 'Analis Data', 'divisi' => 'Teknologi Informasi', 'tanggal_mulai' => $tahun.'-08-10', 'tanggal_selesai' => $tahun.'-08-12', 'jumlah_hari' => 3, 'jatah_cuti' => 12, 'sisa_cuti' => 9, 'alasan_cuti' => 'Acara keluarga di luar kota', 'status' => 'disetujui', 'alasan_penolakan' => null],
        ['id' => 100, 'tanggal_pengajuan' => $tahun.'-09-25', 'nama' => 'Sinta Maharani', 'nik' => 'EMP-1003', 'jabatan' => 'Staf Akuntansi', 'divisi' => 'Keuangan', 'tanggal_mulai' => $tahun.'-10-05', 'tanggal_selesai' => $tahun.'-10-07', 'jumlah_hari' => 3, 'jatah_cuti' => 12, 'sisa_cuti' => 9, 'alasan_cuti' => 'Istirahat dan keperluan keluarga', 'status' => 'disetujui', 'alasan_penolakan' => null],
        ['id' => 103, 'tanggal_pengajuan' => $tahun.'-08-25', 'nama' => 'Budi Santoso', 'nik' => 'EMP-1004', 'jabatan' => 'Analis Data', 'divisi' => 'Teknologi Informasi', 'tanggal_mulai' => $tahun.'-09-02', 'tanggal_selesai' => $tahun.'-09-04', 'jumlah_hari' => 3, 'jatah_cuti' => 12, 'sisa_cuti' => 9, 'alasan_cuti' => 'Liburan keluarga', 'status' => 'ditolak', 'alasan_penolakan' => 'Jadwal rilis proyek kuartal 3 sedang padat, silakan ajukan di minggu berikutnya.'],
    ];

    $statusCounts = collect($leaveRequests)->countBy('status');
    $pendingCount = $statusCounts->get('pending', 0);
    $approvedCount = $statusCounts->get('disetujui', 0);
    $rejectedCount = $statusCounts->get('ditolak', 0);
    $m13SyncCount = $m13SyncCount ?? $approvedCount;
    $divisions = collect($leaveRequests)->pluck('divisi')->unique()->sort()->values();

    $statusBadges = [
        'pending' => ['label' => 'Pending', 'bg' => 'bg-[#FFFBEB] ring-1 ring-[#FDE68A]', 'fg' => 'text-[#D97706]', 'dot' => 'bg-[#F59E0B]'],
        'disetujui' => ['label' => 'Disetujui', 'bg' => 'bg-[#ECFDF5] ring-1 ring-[#A7F3D0]', 'fg' => 'text-[#047857]', 'dot' => 'bg-[#059669]'],
        'ditolak' => ['label' => 'Ditolak', 'bg' => 'bg-[#FEF2F2] ring-1 ring-[#FECACA]', 'fg' => 'text-[#B91C1C]', 'dot' => 'bg-[#DC2626]'],
    ];

    $namaBulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $formatTanggal = function (string $tanggal) use ($namaBulan): string {
        $date = \Carbon\Carbon::parse($tanggal);

        return $date->day.' '.$namaBulan[$date->month].' '.$date->year;
    };
@endphp

@extends('layouts.app', ['activeMenu' => 'persetujuan-cuti', 'pendingApprovalCount' => $pendingCount, 'searchPlaceholder' => 'Cari nama karyawan, NIK, divisi, atau alasan...'])

@section('title', 'Persetujuan Cuti - Araya Business Hub')

@section('content')
<div class="space-y-6">

    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="text-xs text-[var(--text-muted)] mb-1">
                <span>SDM &amp; cuti</span>
                <span class="mx-1">/</span>
                <span class="text-[var(--text)] font-medium">Persetujuan cuti</span>
            </nav>
            <h1 class="text-[28px] font-bold font-head text-[var(--text)] tracking-tight">
                Persetujuan cuti
            </h1>
            <p class="mt-1 text-sm text-[var(--text-muted)]">
                Tinjau pengajuan cuti karyawan lain. Sisa cuti karyawan otomatis berkurang setelah pengajuan disetujui dan disinkronkan ke Modul M13.
            </p>
        </div>

        <div class="shrink-0">
            <a
                href="{{ $m13ContractUrl }}"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-2 h-[40px] px-4 rounded-[var(--radius-sm)] border border-[#CBD5E1] bg-white text-[#1E3A8A] text-sm font-semibold hover:bg-[#EFF6FF] transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                </svg>
                <span>Cek kontrak M13</span>
            </a>
        </div>
    </div>

    <!-- Notifikasi -->
    @if(session('success'))
        <div class="bg-[var(--success-bg)] border-l-4 border-[var(--success-solid)] p-4 rounded-[var(--radius-sm)] flex items-center justify-between">
            <p class="text-sm font-semibold text-[var(--success-fg)]">{{ session('success') }}</p>
            <button onclick="this.parentElement.remove()" class="text-[var(--success-fg)] hover:opacity-75 text-lg font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-[var(--danger-bg)] border-l-4 border-[var(--danger-solid)] p-4 rounded-[var(--radius-sm)] flex items-start justify-between">
            <div>
                <p class="text-sm font-semibold text-[var(--danger-fg)]">Gagal memproses pengajuan cuti</p>
                <ul class="mt-1 text-xs text-[var(--danger-fg)] list-disc pl-4">
                    @foreach($errors->all() as $errorMessage)
                        <li>{{ $errorMessage }}</li>
                    @endforeach
                </ul>
            </div>
            <button onclick="this.parentElement.remove()" class="text-[var(--danger-fg)] hover:opacity-75 text-lg font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Kartu Ringkasan -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Menunggu persetujuan -->
        <div class="bg-white border border-[#FDE68A] rounded-[var(--radius-lg)] p-5">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm font-semibold text-[#B45309]">Menunggu persetujuan</p>
                <span class="w-8 h-8 shrink-0 rounded-full bg-[#FFFBEB] text-[#D97706] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-[28px] leading-tight font-bold font-head text-[#D97706] tabular-nums">{{ $pendingCount }} pengajuan</p>
            <p class="mt-1 text-sm text-[#475569]">Status pending (karyawan lain)</p>
        </div>

        <!-- Disetujui -->
        <div class="bg-white border border-[#E2E8F0] rounded-[var(--radius-lg)] p-5">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm font-medium text-[#475569]">Disetujui ({{ $tahun }})</p>
                <span class="w-8 h-8 shrink-0 rounded-full bg-[#ECFDF5] text-[#059669] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-[28px] leading-tight font-bold font-head text-[#047857] tabular-nums">{{ $approvedCount }} pengajuan</p>
            <p class="mt-1 text-sm text-[#475569]">Sisa cuti otomatis terpotong</p>
        </div>

        <!-- Ditolak -->
        <div class="bg-white border border-[#E2E8F0] rounded-[var(--radius-lg)] p-5">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm font-medium text-[#475569]">Ditolak ({{ $tahun }})</p>
                <span class="w-8 h-8 shrink-0 rounded-full bg-[#FEF2F2] text-[#DC2626] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-[28px] leading-tight font-bold font-head text-[#0F172A] tabular-nums">{{ $rejectedCount }} pengajuan</p>
            <p class="mt-1 text-sm text-[#475569]">Alasan tercatat · sisa cuti tetap</p>
        </div>

        <!-- Sinkron Kontrak M13 -->
        <div class="bg-white border border-[#BFDBFE] rounded-[var(--radius-lg)] p-5">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm font-semibold text-[#1E3A8A]">Sinkron Kontrak M13</p>
                <span class="w-8 h-8 shrink-0 rounded-full bg-[#EFF6FF] text-[#1E3A8A] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-[28px] leading-tight font-bold font-head text-[#1E3A8A] tabular-nums">{{ $m13SyncCount }} data</p>
            <p class="mt-1 font-mono text-xs text-[#475569]">GET /api/leaves/approved</p>
        </div>
    </div>

    <!-- Daftar Pengajuan -->
    <div class="bg-white border border-[#E2E8F0] rounded-[var(--radius-lg)] overflow-hidden">
        <div class="px-6 pt-5 pb-4 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <!-- Tab Status -->
                <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-[var(--radius-sm)] bg-[#F1F5F9] border border-[#E2E8F0] self-start" role="tablist">
                    @foreach([
                        'pending' => 'Pending ('.$pendingCount.')',
                        'disetujui' => 'Disetujui ('.$approvedCount.')',
                        'ditolak' => 'Ditolak ('.$rejectedCount.')',
                        'semua' => 'Semua ('.count($leaveRequests).')',
                    ] as $tabKey => $tabLabel)
                        <button
                            type="button"
                            role="tab"
                            data-tab="{{ $tabKey }}"
                            onclick="setApprovalTab('{{ $tabKey }}')"
                            class="approval-tab h-[34px] px-4 rounded-[var(--radius-sm)] text-sm transition cursor-pointer {{ $tabKey === 'pending' ? 'bg-white text-[#1E3A8A] font-semibold shadow-sm' : 'text-[#334155] font-medium hover:text-[#0F172A]' }}"
                        >
                            {{ $tabLabel }}
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="relative w-full sm:w-64">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[var(--text-muted)]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                            </svg>
                        </div>
                        <input
                            type="text"
                            id="approval-search"
                            oninput="filterApprovalTable()"
                            placeholder="Cari NIK, nama, atau alasan..."
                            class="w-full h-[40px] pl-9 pr-3 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] placeholder-[var(--text-muted)] focus:outline-none focus:border-[var(--primary)] transition"
                        >
                    </div>
                    <select
                        id="approval-filter-divisi"
                        onchange="filterApprovalTable()"
                        class="w-full sm:w-48 h-[40px] px-3 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] focus:outline-none focus:border-[var(--primary)] transition cursor-pointer"
                    >
                        <option value="">Semua divisi</option>
                        @foreach($divisions as $division)
                            <option value="{{ $division }}">{{ $division }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <p id="approval-tab-info" class="text-[13px] text-[#475569]">
                Menampilkan pengajuan berstatus <strong class="text-[#D97706]">pending</strong> milik karyawan lain (pengajuan milik akun sendiri {{ $hrNik }} otomatis dikecualikan).
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#F8FAFC] border-y border-[#E2E8F0] text-[13px] font-semibold text-[#334155]">
                        <th class="py-3 px-6 w-20">ID</th>
                        <th class="py-3 px-4">Karyawan</th>
                        <th class="py-3 px-4">Periode cuti</th>
                        <th class="py-3 px-4">Jumlah hari</th>
                        <th class="py-3 px-4">Sisa cuti</th>
                        <th class="py-3 px-4">Alasan cuti</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 pr-6 pl-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] text-sm">
                    @foreach($leaveRequests as $leave)
                        @php
                            $badge = $statusBadges[$leave['status']] ?? $statusBadges['pending'];
                            $periode = $formatTanggal($leave['tanggal_mulai']).' – '.$formatTanggal($leave['tanggal_selesai']);
                        @endphp
                        <tr class="hover:bg-[#F8FAFC] transition approval-row"
                            data-status="{{ $leave['status'] }}"
                            data-divisi="{{ $leave['divisi'] }}"
                            data-search="{{ strtolower($leave['nik'].' '.$leave['nama'].' '.$leave['alasan_cuti']) }}"
                            @if($leave['status'] !== 'pending') style="display: none" @endif>
                            <td class="py-4 px-6 font-mono text-xs font-bold text-[#64748B]">#{{ $leave['id'] }}</td>
                            <td class="py-4 px-4">
                                <p class="font-semibold text-[#0F172A] whitespace-nowrap">{{ $leave['nama'] }}</p>
                                <p class="mt-0.5 text-xs text-[#64748B] whitespace-nowrap"><span class="font-mono">{{ $leave['nik'] }}</span> · {{ $leave['divisi'] }}</p>
                            </td>
                            <td class="py-4 px-4">
                                <p class="font-medium text-[#0F172A] whitespace-nowrap">{{ $periode }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-[#94A3B8] whitespace-nowrap">{{ $leave['tanggal_mulai'] }} s.d. {{ $leave['tanggal_selesai'] }}</p>
                            </td>
                            <td class="py-4 px-4 font-semibold text-[#0F172A] tabular-nums whitespace-nowrap">{{ $leave['jumlah_hari'] }} hari</td>
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center h-[24px] px-2.5 rounded-full text-xs font-semibold bg-[#F1F5F9] text-[#0F172A] tabular-nums whitespace-nowrap">{{ $leave['sisa_cuti'] }} hari</span>
                            </td>
                            <td class="py-4 px-4 max-w-[240px]">
                                <span class="block truncate text-[#334155]" title="{{ $leave['alasan_cuti'] }}">{{ $leave['alasan_cuti'] }}</span>
                            </td>
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center gap-1.5 h-[24px] px-2.5 rounded-full text-xs font-semibold {{ $badge['bg'] }} {{ $badge['fg'] }}">
                                    <span class="w-2 h-2 rounded-full {{ $badge['dot'] }}"></span>
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="py-4 pr-6 pl-4 text-right">
                                <button
                                    type="button"
                                    onclick="openReviewModal(@js([
                                        'id' => $leave['id'],
                                        'nama' => $leave['nama'],
                                        'inisial' => collect(explode(' ', $leave['nama']))->take(2)->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))->join(''),
                                        'nik' => $leave['nik'],
                                        'jabatan_divisi' => collect([$leave['jabatan'] ?? null, $leave['divisi']])->filter()->join(' · '),
                                        'diajukan' => isset($leave['tanggal_pengajuan']) ? $formatTanggal($leave['tanggal_pengajuan']) : null,
                                        'tanggal_mulai' => $formatTanggal($leave['tanggal_mulai']),
                                        'tanggal_selesai' => $formatTanggal($leave['tanggal_selesai']),
                                        'jumlah_hari' => $leave['jumlah_hari'],
                                        'jatah_cuti' => $leave['jatah_cuti'] ?? null,
                                        'sisa_cuti' => $leave['sisa_cuti'],
                                        'alasan_cuti' => $leave['alasan_cuti'],
                                        'status' => $leave['status'],
                                        'status_label' => $badge['label'],
                                        'badge_class' => $badge['bg'].' '.$badge['fg'],
                                        'badge_dot' => $badge['dot'],
                                        'alasan_penolakan' => $leave['alasan_penolakan'],
                                        'approve_url' => $leave['approve_url'] ?? route('persetujuan-cuti.approve', $leave['id']),
                                        'reject_url' => $leave['reject_url'] ?? route('persetujuan-cuti.reject', $leave['id']),
                                    ]))"
                                    class="{{ $leave['status'] === 'pending'
                                        ? 'inline-flex items-center h-[32px] px-4 rounded-[var(--radius-sm)] bg-[#1E3A8A] text-white text-[13px] font-semibold hover:bg-[#1E40AF]'
                                        : 'inline-flex items-center h-[32px] px-4 rounded-[var(--radius-sm)] bg-[#EFF6FF] text-[#1E3A8A] text-[13px] font-semibold hover:bg-[#DBEAFE]' }} transition cursor-pointer"
                                >
                                    {{ $leave['status'] === 'pending' ? 'Tinjau' : 'Detail' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                    <tr id="approval-empty" class="{{ $pendingCount > 0 ? 'hidden' : '' }}">
                        <td colspan="8" class="py-12 text-center text-sm text-[var(--text-muted)]">
                            Tidak ada pengajuan cuti yang cocok.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="p-4 px-6 border-t border-[#E2E8F0] flex items-center justify-between text-[13px] text-[#475569]">
            <span id="approval-footer-count">{{ $pendingCount > 0 ? 'Menampilkan 1–'.$pendingCount.' dari '.$pendingCount.' pengajuan pending' : 'Menampilkan 0 pengajuan pending' }}</span>
            <div class="inline-flex items-center gap-1 font-head">
                <span class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-muted)] cursor-not-allowed opacity-40">‹</span>
                <span class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-sm)] bg-[#1E3A8A] text-white font-semibold text-xs shadow-sm">1</span>
                <span class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-muted)] cursor-not-allowed opacity-40">›</span>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: DETAIL / TINJAU PENGAJUAN CUTI      -->
<!-- ========================================== -->
<div id="modal-tinjau-cuti" onclick="if (event.target === this) closeReviewModal()" class="fixed inset-0 z-50 hidden bg-[#0F172A]/40 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="bg-white rounded-[var(--radius-lg)] w-full max-w-[600px] max-h-[90vh] flex flex-col shadow-[0_20px_50px_rgba(15,23,42,0.25)] overflow-hidden">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-[#E2E8F0] flex items-start justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold font-head text-[#0F172A]">Detail pengajuan cuti</h3>
                <p class="mt-1 font-mono text-xs text-[#475569]"><span id="review-id"></span><span id="review-diajukan-wrap"> · Diajukan <span id="review-diajukan"></span></span></p>
            </div>
            <button type="button" onclick="closeReviewModal()" class="text-[#64748B] hover:text-[#0F172A] cursor-pointer" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Isi -->
        <div class="px-6 py-5 space-y-5 overflow-y-auto">
            <!-- Karyawan -->
            <div class="flex items-center justify-between gap-4 pb-5 border-b border-[#E2E8F0]">
                <div class="flex items-center gap-3 min-w-0">
                    <span id="review-inisial" class="w-12 h-12 shrink-0 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-[#1E3A8A] text-sm font-bold flex items-center justify-center"></span>
                    <div class="min-w-0">
                        <p id="review-nama" class="font-semibold text-[#0F172A]"></p>
                        <p class="mt-0.5 text-sm text-[#475569]"><span id="review-nik" class="font-mono text-xs"></span> · <span id="review-jabatan-divisi"></span></p>
                    </div>
                </div>
                <span id="review-badge" class="inline-flex items-center gap-1.5 h-[26px] px-3 rounded-full text-sm font-medium shrink-0">
                    <span id="review-badge-dot" class="w-1.5 h-1.5 rounded-full"></span>
                    <span id="review-badge-label"></span>
                </span>
            </div>

            <!-- Tanggal & jumlah hari -->
            <div class="grid grid-cols-3 gap-3">
                <div class="px-3 py-2.5 rounded-[var(--radius-sm)] bg-[#F8FAFC] border border-[#E2E8F0]">
                    <p class="text-sm text-[#64748B]">Tanggal mulai</p>
                    <p id="review-tanggal-mulai" class="mt-0.5 text-sm font-semibold text-[#0F172A]"></p>
                </div>
                <div class="px-3 py-2.5 rounded-[var(--radius-sm)] bg-[#F8FAFC] border border-[#E2E8F0]">
                    <p class="text-sm text-[#64748B]">Tanggal selesai</p>
                    <p id="review-tanggal-selesai" class="mt-0.5 text-sm font-semibold text-[#0F172A]"></p>
                </div>
                <div class="px-3 py-2.5 rounded-[var(--radius-sm)] bg-[#F8FAFC] border border-[#E2E8F0]">
                    <p class="text-sm text-[#64748B]">Jumlah hari</p>
                    <p id="review-jumlah" class="mt-0.5 text-sm font-semibold text-[#1E3A8A]"></p>
                </div>
            </div>

            <!-- Alasan cuti -->
            <div>
                <p class="text-sm font-semibold text-[#0F172A]">Alasan pengajuan cuti</p>
                <p id="review-alasan" class="mt-2 px-4 py-3.5 rounded-[var(--radius-sm)] bg-[#F8FAFC] border border-[#E2E8F0] text-sm text-[#334155]"></p>
            </div>

            <!-- Pending: ringkasan sisa cuti -->
            <div id="review-panel-pending" class="hidden rounded-[var(--radius-sm)] border border-[#BFDBFE] bg-[#F5F8FF] p-4 space-y-3">
                <p class="text-sm font-semibold text-[#1E3A8A]">Ringkasan Sisa Cuti Karyawan (Tahun {{ $tahun }})</p>
                <div class="grid grid-cols-3 divide-x divide-[#E2E8F0] rounded-[var(--radius-sm)] border border-[#E2E8F0] bg-white py-3 text-center">
                    <div>
                        <p class="text-xs text-[#475569]">Jatah {{ $tahun }}</p>
                        <p id="review-jatah" class="mt-1 text-base font-bold text-[#0F172A]"></p>
                    </div>
                    <div>
                        <p class="text-xs text-[#475569]">Sisa saat ini</p>
                        <p id="review-sisa" class="mt-1 text-base font-bold text-[#0F172A]"></p>
                    </div>
                    <div>
                        <p class="text-xs text-[#475569]">Jika disetujui</p>
                        <p id="review-sisa-setelah" class="mt-1 text-base font-bold text-[#047857]"></p>
                    </div>
                </div>
                <p id="review-sisa-info" class="text-xs text-[#475569]"></p>
            </div>

            <!-- Disetujui -->
            <div id="review-panel-disetujui" class="hidden rounded-[var(--radius-sm)] border border-[#A7F3D0] bg-[#ECFDF5] p-4 text-sm text-[#047857] space-y-1">
                <p class="font-semibold">Status: Disetujui</p>
                <p class="leading-relaxed">
                    Sisa cuti karyawan saat ini adalah <strong id="review-disetujui-sisa"></strong><span id="review-disetujui-jatah"></span>.
                    Data cuti ini sudah tersedia pada kontrak <code class="font-mono text-xs font-bold">GET /api/leaves/approved</code> untuk Modul M13.
                </p>
            </div>

            <!-- Ditolak -->
            <div id="review-panel-ditolak" class="hidden rounded-[var(--radius-sm)] border border-[#FECACA] bg-[#FEF2F2] p-4 text-sm text-[#B91C1C] space-y-1">
                <p class="font-semibold">Status: Ditolak (Sisa cuti tetap <span id="review-ditolak-sisa"></span>)</p>
                <p class="leading-relaxed"><strong>Alasan penolakan:</strong> <span id="review-penolakan"></span></p>
            </div>

            <!-- Form penolakan (muncul setelah klik Tolak; action diisi backend) -->
            <form id="review-reject-form" action="#" method="POST" class="hidden space-y-2">
                @csrf
                @method('PATCH')
                <label for="alasan_penolakan" class="block text-sm font-semibold text-[#0F172A]">
                    Alasan penolakan <span class="text-[#DC2626]">*</span>
                </label>
                <textarea
                    id="alasan_penolakan"
                    name="alasan_penolakan"
                    rows="3"
                    maxlength="255"
                    required
                    placeholder="Contoh: Bertepatan dengan jadwal rilis proyek"
                    class="w-full px-3 py-2 text-sm bg-white border border-[#CBD5E1] rounded-[var(--radius-sm)] text-[#0F172A] placeholder-[#94A3B8] focus:outline-none focus:border-[#DC2626]"
                ></textarea>
            </form>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 border-t border-[#E2E8F0] bg-white flex items-center justify-end gap-3">
            <button type="button" onclick="closeReviewModal()" id="review-btn-tutup" class="h-[44px] px-5 rounded-[var(--radius-sm)] border border-[#CBD5E1] bg-white text-sm font-semibold text-[#0F172A] hover:bg-[#F1F5F9] transition cursor-pointer">
                Tutup
            </button>

            <!-- Aksi pengajuan pending -->
            <div id="review-decision-buttons" class="hidden items-center gap-3">
                <button type="button" onclick="toggleRejectForm(true)" class="h-[44px] px-5 rounded-[var(--radius-sm)] border border-[#FECACA] bg-[#FEF2F2] text-sm font-semibold text-[#DC2626] hover:bg-[#FEE2E2] transition cursor-pointer">
                    Tolak
                </button>
                <form id="review-approve-form" action="#" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="h-[44px] px-5 rounded-[var(--radius-sm)] bg-[#059669] text-white text-sm font-semibold hover:bg-[#047857] transition cursor-pointer">
                        Setujui
                    </button>
                </form>
            </div>

            <!-- Aksi saat mengisi alasan penolakan -->
            <div id="review-reject-buttons" class="hidden items-center gap-3">
                <button type="button" onclick="toggleRejectForm(false)" class="h-[44px] px-5 rounded-[var(--radius-sm)] border border-[#CBD5E1] bg-white text-sm font-semibold text-[#0F172A] hover:bg-[#F1F5F9] transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" form="review-reject-form" class="h-[44px] px-5 rounded-[var(--radius-sm)] bg-[#DC2626] text-white text-sm font-semibold hover:bg-[#B91C1C] transition cursor-pointer">
                    Kirim penolakan
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const APPROVAL_HR_NIK = @js($hrNik);
    const APPROVAL_YEAR = @js($tahun);
    let currentApprovalTab = 'pending';

    const APPROVAL_TAB_INFO = {
        pending: `Menampilkan pengajuan berstatus <strong class="text-[#D97706]">pending</strong> milik karyawan lain (pengajuan milik akun sendiri ${APPROVAL_HR_NIK} otomatis dikecualikan).`,
        disetujui: 'Menampilkan pengajuan berstatus <strong class="text-[#047857]">disetujui</strong>. Seluruh data ini otomatis tersedia pada kontrak <code class="font-mono text-[#1E3A8A]">GET /api/leaves/approved</code> untuk Modul M13.',
        ditolak: 'Menampilkan pengajuan berstatus <strong class="text-[#B91C1C]">ditolak</strong> beserta catatan alasan penolakan (sisa cuti karyawan tidak berubah).',
        semua: `Menampilkan seluruh riwayat pengajuan cuti milik karyawan lain pada tahun ${APPROVAL_YEAR}.`,
    };

    const APPROVAL_FOOTER_LABEL = {
        pending: 'pengajuan pending',
        disetujui: 'pengajuan disetujui',
        ditolak: 'pengajuan ditolak',
        semua: 'pengajuan',
    };

    function setApprovalTab(tab) {
        currentApprovalTab = tab;

        document.querySelectorAll('.approval-tab').forEach((button) => {
            const isActive = button.dataset.tab === tab;
            button.classList.toggle('bg-white', isActive);
            button.classList.toggle('text-[#1E3A8A]', isActive);
            button.classList.toggle('font-semibold', isActive);
            button.classList.toggle('shadow-sm', isActive);
            button.classList.toggle('text-[#334155]', ! isActive);
            button.classList.toggle('font-medium', ! isActive);
            button.classList.toggle('hover:text-[#0F172A]', ! isActive);
        });

        document.getElementById('approval-tab-info').innerHTML = APPROVAL_TAB_INFO[tab];
        filterApprovalTable();
    }

    function filterApprovalTable() {
        const search = document.getElementById('approval-search').value.toLowerCase().trim();
        const divisi = document.getElementById('approval-filter-divisi').value;
        let visibleCount = 0;

        document.querySelectorAll('.approval-row').forEach((row) => {
            const matchTab = currentApprovalTab === 'semua' || row.dataset.status === currentApprovalTab;
            const isVisible = matchTab && row.dataset.search.includes(search) && (! divisi || row.dataset.divisi === divisi);
            row.style.display = isVisible ? '' : 'none';
            visibleCount += isVisible ? 1 : 0;
        });

        document.getElementById('approval-empty').classList.toggle('hidden', visibleCount > 0);
        document.getElementById('approval-footer-count').textContent = visibleCount > 0
            ? `Menampilkan 1–${visibleCount} dari ${visibleCount} ${APPROVAL_FOOTER_LABEL[currentApprovalTab]}`
            : `Menampilkan 0 ${APPROVAL_FOOTER_LABEL[currentApprovalTab]}`;
    }

    let isReviewPending = false;

    function setReviewText(id, value) {
        document.getElementById(id).textContent = value ?? '';
    }

    function openReviewModal(data) {
        isReviewPending = data.status === 'pending';

        setReviewText('review-id', `#${data.id}`);
        setReviewText('review-diajukan', data.diajukan);
        document.getElementById('review-diajukan-wrap').classList.toggle('hidden', ! data.diajukan);
        setReviewText('review-inisial', data.inisial);
        setReviewText('review-nama', data.nama);
        setReviewText('review-nik', data.nik);
        setReviewText('review-jabatan-divisi', data.jabatan_divisi);
        setReviewText('review-tanggal-mulai', data.tanggal_mulai);
        setReviewText('review-tanggal-selesai', data.tanggal_selesai);
        setReviewText('review-jumlah', `${data.jumlah_hari} hari`);
        setReviewText('review-alasan', data.alasan_cuti);

        document.getElementById('review-badge').className = `inline-flex items-center gap-1.5 h-[26px] px-3 rounded-full text-sm font-medium shrink-0 ${data.badge_class}`;
        document.getElementById('review-badge-dot').className = `w-1.5 h-1.5 rounded-full ${data.badge_dot}`;
        setReviewText('review-badge-label', data.status_label);

        document.getElementById('review-panel-pending').classList.toggle('hidden', data.status !== 'pending');
        document.getElementById('review-panel-disetujui').classList.toggle('hidden', data.status !== 'disetujui');
        document.getElementById('review-panel-ditolak').classList.toggle('hidden', data.status !== 'ditolak');

        if (data.status === 'pending') {
            const sisaSetelah = data.sisa_cuti - data.jumlah_hari;
            setReviewText('review-jatah', data.jatah_cuti !== null ? `${data.jatah_cuti} hari` : '-');
            setReviewText('review-sisa', `${data.sisa_cuti} hari`);
            setReviewText('review-sisa-setelah', `${sisaSetelah} hari`);
            document.getElementById('review-sisa-setelah').classList.toggle('text-[#DC2626]', sisaSetelah < 0);
            document.getElementById('review-sisa-setelah').classList.toggle('text-[#047857]', sisaSetelah >= 0);

            const info = document.getElementById('review-sisa-info');
            info.replaceChildren();
            if (sisaSetelah >= 0) {
                const potong = document.createElement('strong');
                potong.className = 'text-[#0F172A]';
                potong.textContent = `${data.jumlah_hari} hari`;
                const tetap = document.createElement('strong');
                tetap.className = 'text-[#0F172A]';
                tetap.textContent = `${data.sisa_cuti} hari`;
                info.append('Sisa cuti otomatis dikurangi ', potong, ' saat disetujui, atau tetap ', tetap, ' bila ditolak.');
            } else {
                info.textContent = `Sisa cuti tidak mencukupi (kurang ${Math.abs(sisaSetelah)} hari).`;
            }
            info.classList.toggle('text-[#DC2626]', sisaSetelah < 0);

            document.getElementById('review-approve-form').action = data.approve_url;
            document.getElementById('review-reject-form').action = data.reject_url;
        }

        if (data.status === 'disetujui') {
            setReviewText('review-disetujui-sisa', `${data.sisa_cuti} hari`);
            setReviewText('review-disetujui-jatah', data.jatah_cuti !== null ? ` (dari jatah ${data.jatah_cuti} hari)` : '');
        }

        if (data.status === 'ditolak') {
            setReviewText('review-ditolak-sisa', `${data.sisa_cuti} hari`);
            setReviewText('review-penolakan', data.alasan_penolakan ?? '-');
        }

        toggleRejectForm(false);
        document.getElementById('modal-tinjau-cuti').classList.remove('hidden');
    }

    function toggleRejectForm(isOpen) {
        const showDecision = isReviewPending && ! isOpen;
        const showReject = isReviewPending && isOpen;

        document.getElementById('review-reject-form').classList.toggle('hidden', ! showReject);
        document.getElementById('review-decision-buttons').classList.toggle('hidden', ! showDecision);
        document.getElementById('review-decision-buttons').classList.toggle('flex', showDecision);
        document.getElementById('review-reject-buttons').classList.toggle('hidden', ! showReject);
        document.getElementById('review-reject-buttons').classList.toggle('flex', showReject);
        document.getElementById('review-btn-tutup').classList.toggle('hidden', showReject);

        if (showReject) {
            document.getElementById('alasan_penolakan').focus();
        } else {
            document.getElementById('alasan_penolakan').value = '';
        }
    }

    function closeReviewModal() {
        document.getElementById('modal-tinjau-cuti').classList.add('hidden');
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeReviewModal();
        }
    });
</script>
@endpush
