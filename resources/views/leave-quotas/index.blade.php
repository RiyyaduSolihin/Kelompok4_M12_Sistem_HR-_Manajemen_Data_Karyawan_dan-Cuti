@extends('layouts.app')

@section('title', 'Jatah Cuti Tahunan - Araya Business Hub')

@php
    /*
     * DATA CONTOH (sementara) — tampilan saja.
     * Nanti diganti backend dengan data dari controller / API jatah cuti:
     * - $tahun        : tahun yang sedang ditampilkan
     * - $years        : daftar pilihan tahun
     * - $defaultQuota : jatah cuti standar (12 hari)
     * - $quotaRows    : karyawan aktif + jatah cuti pada $tahun
     *                   (jatah_cuti = null berarti "Belum diatur")
     */
    $tahun = $tahun ?? (int) date('Y');
    $years = $years ?? [$tahun + 1, $tahun, $tahun - 1];
    $defaultQuota = $defaultQuota ?? 12;
    $quotaRows = $quotaRows ?? [
        ['id' => 1, 'nik' => 'EMP-1001', 'nama' => 'Rani Kusumawati', 'jabatan' => 'HR Manager', 'divisi' => 'SDM', 'jatah_cuti' => 12, 'terpakai' => 2],
        ['id' => 2, 'nik' => 'EMP-1002', 'nama' => 'Andi Pratama', 'jabatan' => 'Software Engineer', 'divisi' => 'Teknologi Informasi', 'jatah_cuti' => 12, 'terpakai' => 0],
        ['id' => 3, 'nik' => 'EMP-1003', 'nama' => 'Sinta Maharani', 'jabatan' => 'Staff Keuangan', 'divisi' => 'Keuangan', 'jatah_cuti' => 12, 'terpakai' => 3],
        ['id' => 4, 'nik' => 'EMP-1004', 'nama' => 'Budi Santoso', 'jabatan' => 'Analis Data', 'divisi' => 'Teknologi Informasi', 'jatah_cuti' => null, 'terpakai' => 0],
        ['id' => 5, 'nik' => 'EMP-1005', 'nama' => 'Lestari Wulandari', 'jabatan' => 'Spesialis Rekrutmen', 'divisi' => 'SDM', 'jatah_cuti' => 12, 'terpakai' => 0],
        ['id' => 6, 'nik' => 'EMP-1006', 'nama' => 'Dewi Anggraini', 'jabatan' => 'Staff Operasional', 'divisi' => 'Operasional', 'jatah_cuti' => null, 'terpakai' => 0],
        ['id' => 7, 'nik' => 'EMP-1007', 'nama' => 'Rizky Pratama', 'jabatan' => 'Admin Gudang', 'divisi' => 'Logistik', 'jatah_cuti' => 12, 'terpakai' => 1],
    ];
    $divisions = collect($quotaRows)->pluck('divisi')->unique()->sort()->values();
@endphp

@section('content')
<div class="space-y-6">

    <!-- Header Halaman: Breadcrumb, Judul, Pilih Tahun & Tombol Aksi Utama -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <nav class="text-xs text-[var(--text-muted)] mb-1">
                <span>SDM &amp; cuti</span>
                <span class="mx-1">/</span>
                <span class="text-[var(--text)] font-medium">Jatah cuti tahunan</span>
            </nav>
            <h1 class="text-[28px] font-bold font-head text-[var(--text)] tracking-tight">
                Jatah cuti tahunan
            </h1>
            <p class="mt-1 text-sm text-[var(--text-muted)]">
                Atur kuota cuti tahunan per karyawan aktif (standar {{ $defaultQuota }} hari/tahun). Karyawan nonaktif otomatis dikecualikan.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-3 shrink-0">
            <!-- Pilih Tahun -->
            <form action="{{ route('jatah-cuti.index') }}" method="GET">
                <label for="tahun-select" class="sr-only">Tahun</label>
                <select
                    id="tahun-select"
                    name="tahun"
                    onchange="this.form.submit()"
                    class="w-full sm:w-40 h-[40px] px-3 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] focus:outline-none focus:border-[var(--primary)] transition cursor-pointer"
                >
                    @foreach($years as $year)
                        <option value="{{ $year }}" @selected($year === $tahun)>Tahun {{ $year }}</option>
                    @endforeach
                </select>
            </form>

            <!-- Terapkan Standar 12 Hari (action diisi backend) -->
            <form action="#" method="POST">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <button
                    type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 h-[40px] px-4 rounded-[var(--radius-sm)] bg-[var(--primary)] text-white text-sm font-semibold hover:bg-[var(--primary-hover)] transition cursor-pointer shadow-sm whitespace-nowrap"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Terapkan standar {{ $defaultQuota }} hari</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Notifikasi Berhasil -->
    @if(session('success'))
        <div class="bg-[var(--success-bg)] border-l-4 border-[var(--success-solid)] p-4 rounded-[var(--radius-sm)] flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="w-5 h-5 rounded-full bg-[var(--success-solid)] text-white flex items-center justify-center text-xs font-bold">✓</span>
                <p class="text-sm font-semibold text-[var(--success-fg)]">{{ session('success') }}</p>
            </div>
            <button onclick="this.parentElement.remove()" class="text-[var(--success-fg)] hover:opacity-75 text-lg font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Notifikasi Gagal -->
    @if($errors->any())
        <div class="bg-[var(--danger-bg)] border-l-4 border-[var(--danger-solid)] p-4 rounded-[var(--radius-sm)] flex items-start justify-between">
            <div class="flex items-start gap-3">
                <span class="w-5 h-5 rounded-full bg-[var(--danger-solid)] text-white flex items-center justify-center text-xs font-bold shrink-0">✕</span>
                <div>
                    <p class="text-sm font-semibold text-[var(--danger-fg)]">Gagal menyimpan jatah cuti</p>
                    <ul class="mt-1 text-xs text-[var(--danger-fg)] list-disc pl-4">
                        @foreach($errors->all() as $errorMessage)
                            <li>{{ $errorMessage }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button onclick="this.parentElement.remove()" class="text-[var(--danger-fg)] hover:opacity-75 text-lg font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    <!-- Baris Alat: Pencarian dan Filter -->
    <div class="flex flex-col sm:flex-row items-center gap-3">
        <div class="relative w-full sm:w-80">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[var(--text-muted)]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                </svg>
            </div>
            <input
                type="text"
                id="quota-search"
                oninput="filterQuotaTable()"
                placeholder="Cari NIK atau nama..."
                class="w-full h-[40px] pl-9 pr-3 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] placeholder-[var(--text-muted)] focus:outline-none focus:border-[var(--primary)] focus:ring-1 focus:ring-[var(--primary)] transition"
            >
        </div>

        <div class="w-full sm:w-48">
            <select
                id="quota-filter-divisi"
                onchange="filterQuotaTable()"
                class="w-full h-[40px] px-3 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] focus:outline-none focus:border-[var(--primary)] transition cursor-pointer"
            >
                <option value="">Semua divisi</option>
                @foreach($divisions as $division)
                    <option value="{{ $division }}">{{ $division }}</option>
                @endforeach
            </select>
        </div>

        <div class="w-full sm:w-48">
            <select
                id="quota-filter-status"
                onchange="filterQuotaTable()"
                class="w-full h-[40px] px-3 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] focus:outline-none focus:border-[var(--primary)] transition cursor-pointer"
            >
                <option value="">Semua status</option>
                <option value="diatur">Sudah diatur</option>
                <option value="belum">Belum diatur</option>
            </select>
        </div>
    </div>

    <!-- Tabel Jatah Cuti -->
    <div class="bg-[var(--surface)] border border-[var(--line)] rounded-[var(--radius-lg)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[var(--surface-2)] border-b border-[var(--line)] text-xs font-semibold text-[var(--text-muted)] font-head">
                        <th class="py-3 px-6 w-32">NIK</th>
                        <th class="py-3 px-4">Nama karyawan</th>
                        <th class="py-3 px-4">Jabatan</th>
                        <th class="py-3 px-4">Divisi</th>
                        <th class="py-3 px-4">Tahun</th>
                        <th class="py-3 px-4">Jatah cuti</th>
                        <th class="py-3 px-4">Terpakai</th>
                        <th class="py-3 px-4">Sisa cuti</th>
                        <th class="py-3 pr-6 pl-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--line)] text-sm">
                    @forelse($quotaRows as $row)
                        @php
                            $isSet = $row['jatah_cuti'] !== null;
                            $sisaCuti = $isSet ? $row['jatah_cuti'] - $row['terpakai'] : null;
                        @endphp
                        <tr class="h-[48px] hover:bg-[var(--surface-2)] transition quota-row"
                            data-nik="{{ strtolower($row['nik']) }}"
                            data-nama="{{ strtolower($row['nama']) }}"
                            data-divisi="{{ $row['divisi'] }}"
                            data-status="{{ $isSet ? 'diatur' : 'belum' }}">

                            <td class="py-3 px-6 font-mono text-xs text-[var(--text-muted)] font-medium tabular-nums">{{ $row['nik'] }}</td>
                            <td class="py-3 px-4 font-semibold text-[var(--text)]">{{ $row['nama'] }}</td>
                            <td class="py-3 px-4 text-[var(--text)]">{{ $row['jabatan'] }}</td>
                            <td class="py-3 px-4 text-[var(--text)]">{{ $row['divisi'] }}</td>
                            <td class="py-3 px-4 text-[var(--text)] tabular-nums">{{ $tahun }}</td>

                            <!-- Jatah Cuti -->
                            <td class="py-3 px-4 tabular-nums">
                                @if($isSet)
                                    <span class="text-[var(--text)]">{{ $row['jatah_cuti'] }} hari</span>
                                @else
                                    <span class="italic text-[var(--text-muted)]">Belum diatur</span>
                                @endif
                            </td>

                            <!-- Terpakai -->
                            <td class="py-3 px-4 text-[var(--text)] tabular-nums">{{ $row['terpakai'] }} hari</td>

                            <!-- Sisa Cuti -->
                            <td class="py-3 px-4">
                                @if(! $isSet)
                                    <span class="inline-flex items-center gap-1.5 h-[24px] px-2.5 rounded-full text-xs font-semibold bg-[var(--neutral-bg)] text-[var(--neutral-fg)]">
                                        <span class="w-2 h-2 rounded-full bg-[var(--neutral-solid)]"></span>
                                        Belum diatur
                                    </span>
                                @elseif($sisaCuti > 0)
                                    <span class="inline-flex items-center gap-1.5 h-[24px] px-2.5 rounded-full text-xs font-semibold bg-[var(--success-bg)] text-[var(--success-fg)]">
                                        <span class="w-2 h-2 rounded-full bg-[var(--success-solid)]"></span>
                                        {{ $sisaCuti }} hari
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 h-[24px] px-2.5 rounded-full text-xs font-semibold bg-[var(--pending-bg)] text-[var(--pending-fg)]">
                                        <span class="w-2 h-2 rounded-full bg-[var(--pending-solid)]"></span>
                                        Habis
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-3 pr-6 pl-4 text-right whitespace-nowrap">
                                <button
                                    type="button"
                                    onclick="openQuotaModal(@js([
                                        'url' => '#',
                                        'nama' => $row['nama'],
                                        'nik' => $row['nik'],
                                        'jatah' => $row['jatah_cuti'] ?? $defaultQuota,
                                        'terpakai' => $row['terpakai'],
                                    ]))"
                                    class="text-sm font-semibold text-[var(--primary)] hover:underline transition cursor-pointer"
                                >
                                    Atur jatah
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-sm text-[var(--text-muted)]">
                                Belum ada karyawan aktif.
                            </td>
                        </tr>
                    @endforelse
                    <tr id="quota-empty-filter" class="hidden">
                        <td colspan="9" class="py-12 text-center text-sm text-[var(--text-muted)]">
                            Tidak ada karyawan yang cocok dengan pencarian atau filter.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Footer Tabel: Jumlah Data & Halaman -->
        <div class="p-4 border-t border-[var(--line)] bg-[var(--surface)] flex items-center justify-between text-xs text-[var(--text-muted)]">
            <span id="quota-footer-count">
                Menampilkan 1–{{ count($quotaRows) }} dari {{ count($quotaRows) }} karyawan aktif
            </span>
            <div class="inline-flex items-center gap-1 font-head">
                <span class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-muted)] cursor-not-allowed opacity-40">‹</span>
                <span class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-sm)] bg-[var(--primary)] text-white font-semibold text-xs shadow-sm">1</span>
                <span class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-muted)] cursor-not-allowed opacity-40">›</span>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: ATUR JATAH CUTI                     -->
<!-- ========================================== -->
<div id="modal-atur-jatah" onclick="if (event.target === this) closeQuotaModal()" class="fixed inset-0 z-50 hidden bg-black/40 flex items-center justify-center p-4">
    <div class="bg-[var(--surface)] border border-[var(--line)] rounded-[var(--radius-lg)] w-full max-w-md shadow-[var(--shadow)] overflow-hidden">
        <div class="px-6 py-4 border-b border-[var(--line)]">
            <h3 class="text-lg font-bold font-head text-[var(--text)]">Atur jatah cuti</h3>
            <p class="text-xs text-[var(--text-muted)] mt-0.5">
                <span id="quota-emp-nik" class="font-mono"></span> · <span id="quota-emp-name"></span> · Tahun {{ $tahun }}
            </p>
        </div>
        <!-- action diisi backend (lihat data 'url' di tombol Atur jatah) -->
        <form id="quota-form" action="#" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="tahun" value="{{ $tahun }}">

            <div>
                <label for="quota-jatah" class="block text-sm font-semibold text-[var(--text)] mb-1">
                    Jatah cuti (hari) <span class="text-[var(--danger-solid)]">*</span>
                </label>
                <input
                    type="number"
                    id="quota-jatah"
                    name="jatah_cuti"
                    min="1"
                    max="365"
                    step="1"
                    required
                    class="w-full h-[40px] px-3 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] focus:outline-none focus:border-[var(--primary)]"
                >
                <p class="mt-1 text-xs text-[var(--text-muted)]">
                    Sudah terpakai <strong id="quota-terpakai" class="text-[var(--text)]">0</strong> hari. Sisa cuti akan dihitung otomatis.
                </p>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-[var(--line)]">
                <button
                    type="button"
                    onclick="closeQuotaModal()"
                    class="h-[40px] px-4 rounded-[var(--radius-sm)] border border-[var(--line-strong)] text-sm font-semibold text-[var(--text)] hover:bg-[var(--surface-2)] cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="h-[40px] px-4 rounded-[var(--radius-sm)] bg-[var(--primary)] text-white text-sm font-semibold hover:bg-[var(--primary-hover)] transition cursor-pointer"
                >
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openQuotaModal(data) {
        document.getElementById('quota-form').action = data.url;
        document.getElementById('quota-emp-name').textContent = data.nama;
        document.getElementById('quota-emp-nik').textContent = data.nik;
        document.getElementById('quota-terpakai').textContent = data.terpakai;

        const jatahInput = document.getElementById('quota-jatah');
        jatahInput.value = data.jatah;
        jatahInput.min = Math.max(1, data.terpakai);

        document.getElementById('modal-atur-jatah').classList.remove('hidden');
        jatahInput.focus();
    }

    function closeQuotaModal() {
        document.getElementById('modal-atur-jatah').classList.add('hidden');
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeQuotaModal();
        }
    });

    function filterQuotaTable() {
        const search = document.getElementById('quota-search').value.toLowerCase().trim();
        const divisi = document.getElementById('quota-filter-divisi').value;
        const status = document.getElementById('quota-filter-status').value;

        const rows = document.querySelectorAll('.quota-row');
        let visibleCount = 0;

        rows.forEach((row) => {
            const matchSearch = row.dataset.nik.includes(search) || row.dataset.nama.includes(search);
            const matchDivisi = ! divisi || row.dataset.divisi === divisi;
            const matchStatus = ! status || row.dataset.status === status;
            const isVisible = matchSearch && matchDivisi && matchStatus;

            row.style.display = isVisible ? '' : 'none';
            visibleCount += isVisible ? 1 : 0;
        });

        document.getElementById('quota-empty-filter').classList.toggle('hidden', visibleCount > 0 || rows.length === 0);
        document.getElementById('quota-footer-count').textContent = `Menampilkan ${visibleCount} dari ${rows.length} karyawan aktif`;
    }
</script>
@endpush
