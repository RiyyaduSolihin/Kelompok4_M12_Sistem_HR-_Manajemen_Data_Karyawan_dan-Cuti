@extends('layouts.employee', ['activeMenu' => 'pengajuan-cuti'])

@section('title', 'Pengajuan Cuti - Araya Business Hub')

@php
    $tahun = $tahun ?? (int) date('Y');
    $quotaSummary = $quotaSummary ?? [
        'is_set' => false,
        'jatah' => 0,
        'terpakai' => 0,
        'pending' => 0,
        'pending_count' => 0,
        'sisa' => 0,
    ];
    $leaveRequests = $leaveRequests ?? [];

    $statusBadges = [
        'pending' => ['label' => 'Pending', 'bg' => 'bg-[var(--pending-bg)]', 'fg' => 'text-[var(--pending-fg)]', 'dot' => 'bg-[var(--pending-solid)]'],
        'disetujui' => ['label' => 'Disetujui', 'bg' => 'bg-[var(--success-bg)]', 'fg' => 'text-[var(--success-fg)]', 'dot' => 'bg-[var(--success-solid)]'],
        'ditolak' => ['label' => 'Ditolak', 'bg' => 'bg-[var(--danger-bg)]', 'fg' => 'text-[var(--danger-fg)]', 'dot' => 'bg-[var(--danger-solid)]'],
    ];

    $formatTanggal = fn (string $tanggal): string => \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('j M Y');
@endphp

@section('content')
<div class="space-y-6">

    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="text-xs text-[var(--text-muted)] mb-1">
                <span>SDM &amp; cuti</span>
                <span class="mx-1">/</span>
                <span class="text-[var(--text)] font-medium">Pengajuan cuti</span>
            </nav>
            <h1 class="text-[28px] font-bold font-head text-[var(--text)] tracking-tight">
                Pengajuan cuti
            </h1>
            <p class="mt-1 text-sm text-[var(--text-muted)]">
                Ajukan cuti tahunan dan pantau status persetujuan Anda. Sisa cuti baru berkurang setelah pengajuan disetujui.
            </p>
        </div>

        <div class="shrink-0">
            <button
                type="button"
                onclick="openLeaveModal('modal-ajukan-cuti')"
                class="inline-flex items-center gap-2 h-[40px] px-4 rounded-[var(--radius-sm)] bg-[var(--primary)] text-white text-sm font-semibold hover:bg-[var(--primary-hover)] transition cursor-pointer shadow-sm"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Ajukan cuti</span>
            </button>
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
                <p class="text-sm font-semibold text-[var(--danger-fg)]">Pengajuan cuti gagal dikirim</p>
                <ul class="mt-1 text-xs text-[var(--danger-fg)] list-disc pl-4">
                    @foreach($errors->all() as $errorMessage)
                        <li>{{ $errorMessage }}</li>
                    @endforeach
                </ul>
            </div>
            <button onclick="this.parentElement.remove()" class="text-[var(--danger-fg)] hover:opacity-75 text-lg font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    @if(isset($quotaSummary['is_set']) && ! $quotaSummary['is_set'])
        <div class="bg-[var(--pending-bg)] border-l-4 border-[var(--pending-solid)] p-4 rounded-[var(--radius-sm)]">
            <p class="text-sm font-semibold text-[var(--pending-fg)]">
                Jatah cuti tahun {{ $tahun }} Anda belum diatur oleh Admin HR. Hubungi Admin HR untuk penetapan kuota cuti tahunan.
            </p>
        </div>
    @endif

    <!-- Kartu Ringkasan Jatah Cuti -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Jatah cuti tahunan -->
        <div class="bg-[var(--surface)] border border-[var(--line)] rounded-[var(--radius-lg)] p-5">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm text-[var(--text-muted)]">Jatah cuti tahunan ({{ $tahun }})</p>
                <span class="w-8 h-8 shrink-0 rounded-[var(--radius-sm)] bg-[var(--surface-2)] text-[var(--text-muted)] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-[28px] font-bold font-head text-[var(--text)] tabular-nums">{{ $quotaSummary['jatah'] }} hari</p>
            <p class="mt-1 text-xs text-[var(--text-muted)]">Standar tahunan</p>
        </div>

        <!-- Cuti terpakai -->
        <div class="bg-[var(--surface)] border border-[var(--line)] rounded-[var(--radius-lg)] p-5">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm text-[var(--text-muted)]">Cuti terpakai (Disetujui)</p>
                <span class="w-8 h-8 shrink-0 rounded-[var(--radius-sm)] bg-[var(--surface-2)] text-[var(--text-muted)] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-[28px] font-bold font-head text-[var(--text)] tabular-nums">{{ $quotaSummary['terpakai'] }} hari</p>
            <p class="mt-1 text-xs text-[var(--text-muted)]">Status disetujui</p>
        </div>

        <!-- Menunggu persetujuan -->
        <div class="bg-[var(--surface)] border border-[var(--line)] rounded-[var(--radius-lg)] p-5">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm text-[var(--text-muted)]">Menunggu persetujuan (Pending)</p>
                <span class="w-8 h-8 shrink-0 rounded-[var(--radius-sm)] bg-[var(--pending-bg)] text-[var(--pending-solid)] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-[28px] font-bold font-head text-[var(--pending-solid)] tabular-nums">{{ $quotaSummary['pending'] }} hari</p>
            <p class="mt-1 text-xs text-[var(--text-muted)]">{{ $quotaSummary['pending_count'] }} pengajuan pending</p>
        </div>

        <!-- Sisa cuti tersedia -->
        <div class="bg-[var(--surface)] border border-[var(--primary-soft)] rounded-[var(--radius-lg)] p-5 ring-1 ring-[var(--primary-soft)]">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm font-semibold text-[var(--primary)]">Sisa cuti tersedia</p>
                <span class="w-8 h-8 shrink-0 rounded-[var(--radius-sm)] bg-[var(--success-bg)] text-[var(--success-solid)] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-[28px] font-bold font-head text-[var(--success-solid)] tabular-nums">{{ $quotaSummary['sisa'] }} hari</p>
            <p class="mt-1 text-xs text-[var(--text-muted)]">Belum dipotong pengajuan pending</p>
        </div>
    </div>

    <!-- Riwayat Pengajuan Cuti -->
    <div class="bg-[var(--surface)] border border-[var(--line)] rounded-[var(--radius-lg)] overflow-hidden">
        <div class="px-6 py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold font-head text-[var(--text)]">Riwayat pengajuan cuti</h2>
                <p id="leave-summary-text" class="text-xs text-[var(--text-muted)] mt-0.5">
                    Menampilkan {{ count($leaveRequests) }} dari {{ count($leaveRequests) }} pengajuan cuti tahun {{ $tahun }}.
                </p>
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
                        id="leave-search"
                        oninput="filterLeaveTable()"
                        placeholder="Cari alasan atau tanggal..."
                        class="w-full h-[40px] pl-9 pr-3 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] placeholder-[var(--text-muted)] focus:outline-none focus:border-[var(--primary)] transition"
                    >
                </div>
                <select
                    id="leave-filter-status"
                    onchange="filterLeaveTable()"
                    class="w-full sm:w-44 h-[40px] px-3 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] focus:outline-none focus:border-[var(--primary)] transition cursor-pointer"
                >
                    <option value="">Semua status</option>
                    <option value="pending">Pending</option>
                    <option value="disetujui">Disetujui</option>
                    <option value="ditolak">Ditolak</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[var(--surface-2)] border-y border-[var(--line)] text-xs font-semibold text-[var(--text-muted)] font-head">
                        <th class="py-3 px-6 w-20">ID</th>
                        <th class="py-3 px-4">Periode cuti</th>
                        <th class="py-3 px-4">Jumlah hari</th>
                        <th class="py-3 px-4">Alasan cuti</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Keterangan / Alasan penolakan</th>
                        <th class="py-3 pr-6 pl-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--line)] text-sm">
                    @forelse($leaveRequests as $leave)
                        @php
                            $badge = $statusBadges[$leave['status']] ?? $statusBadges['pending'];
                            $periode = $formatTanggal($leave['tanggal_mulai']).' – '.$formatTanggal($leave['tanggal_selesai']);
                        @endphp
                        <tr class="hover:bg-[var(--surface-2)] transition leave-row"
                            data-search="{{ strtolower($leave['alasan_cuti'].' '.$periode.' '.$leave['tanggal_mulai'].' '.$leave['tanggal_selesai']) }}"
                            data-status="{{ $leave['status'] }}">
                            <td class="py-4 px-6 font-mono text-xs font-semibold text-[var(--text-muted)]">#{{ $leave['id'] }}</td>
                            <td class="py-4 px-4">
                                <p class="font-semibold text-[var(--text)] whitespace-nowrap">{{ $periode }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-[var(--text-muted)]">{{ $leave['tanggal_mulai'] }} s.d. {{ $leave['tanggal_selesai'] }}</p>
                            </td>
                            <td class="py-4 px-4 text-[var(--text)] tabular-nums whitespace-nowrap">{{ $leave['jumlah_hari'] }} hari</td>
                            <td class="py-4 px-4 text-[var(--text)]">{{ $leave['alasan_cuti'] }}</td>
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center gap-1.5 h-[24px] px-2.5 rounded-full text-xs font-semibold {{ $badge['bg'] }} {{ $badge['fg'] }}">
                                    <span class="w-2 h-2 rounded-full {{ $badge['dot'] }}"></span>
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="py-4 px-4 max-w-[280px]">
                                @if($leave['status'] === 'pending')
                                    <span class="italic text-[var(--text-muted)]">Menunggu persetujuan</span>
                                @elseif($leave['status'] === 'ditolak')
                                    <span class="block truncate text-[var(--danger-fg)]" title="{{ $leave['alasan_penolakan'] }}">{{ $leave['alasan_penolakan'] ?? '—' }}</span>
                                @else
                                    <span class="text-[var(--text-muted)]">—</span>
                                @endif
                            </td>
                            <td class="py-4 pr-6 pl-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-3">
                                    <button
                                        type="button"
                                        onclick="openLeaveDetail(@js([
                                            'id' => $leave['id'],
                                            'periode' => $periode,
                                            'jumlah_hari' => $leave['jumlah_hari'],
                                            'alasan_cuti' => $leave['alasan_cuti'],
                                            'status' => $badge['label'],
                                            'keterangan' => $leave['status'] === 'pending' ? 'Menunggu persetujuan HR' : ($leave['alasan_penolakan'] ?? '—'),
                                        ]))"
                                        class="text-sm font-semibold text-[var(--primary)] hover:underline cursor-pointer"
                                    >
                                        Lihat
                                    </button>
                                    @if($leave['status'] === 'pending')
                                        <form action="{{ route('portal.leave-requests.destroy', $leave['id']) }}" method="POST" onsubmit="return confirm('Batalkan pengajuan cuti ini?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm font-semibold text-[var(--danger-fg)] hover:underline cursor-pointer">
                                                Batalkan
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-sm text-[var(--text-muted)]">
                                Belum ada pengajuan cuti. Klik <strong>Ajukan cuti</strong> untuk membuat pengajuan pertama.
                            </td>
                        </tr>
                    @endforelse
                    <tr id="leave-empty-filter" class="hidden">
                        <td colspan="7" class="py-12 text-center text-sm text-[var(--text-muted)]">
                            Tidak ada pengajuan yang cocok dengan pencarian atau filter.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="p-4 px-6 border-t border-[var(--line)] flex items-center justify-between text-xs text-[var(--text-muted)]">
            <span id="leave-footer-count">Menampilkan {{ count($leaveRequests) > 0 ? '1–'.count($leaveRequests) : '0' }} dari {{ count($leaveRequests) }} pengajuan</span>
            <div class="inline-flex items-center gap-1 font-head">
                <span class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-muted)] cursor-not-allowed opacity-40">‹</span>
                <span class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-sm)] bg-[var(--primary)] text-white font-semibold text-xs shadow-sm">1</span>
                <span class="w-7 h-7 flex items-center justify-center rounded-[var(--radius-sm)] text-[var(--text-muted)] cursor-not-allowed opacity-40">›</span>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: AJUKAN CUTI                         -->
<!-- ========================================== -->
<div id="modal-ajukan-cuti" onclick="if (event.target === this) closeLeaveModal('modal-ajukan-cuti')" class="fixed inset-0 z-50 hidden bg-black/40 flex items-center justify-center p-4">
    <div class="bg-[var(--surface)] border border-[var(--line)] rounded-[var(--radius-lg)] w-full max-w-lg shadow-[var(--shadow)] overflow-hidden">
        <div class="px-6 py-4 border-b border-[var(--line)]">
            <h3 class="text-lg font-bold font-head text-[var(--text)]">Ajukan cuti</h3>
            <p class="text-xs text-[var(--text-muted)] mt-0.5">Sisa cuti tersedia: <strong class="text-[var(--text)]">{{ $quotaSummary['sisa'] }} hari</strong></p>
        </div>
        <form action="{{ route('portal.leave-requests.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="tanggal_mulai" class="block text-sm font-semibold text-[var(--text)] mb-1">
                        Tanggal mulai <span class="text-[var(--danger-solid)]">*</span>
                    </label>
                    <input
                        type="date"
                        id="tanggal_mulai"
                        name="tanggal_mulai"
                        value="{{ old('tanggal_mulai') }}"
                        required
                        onchange="updateJumlahHari()"
                        class="w-full h-[40px] px-3 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] focus:outline-none focus:border-[var(--primary)]"
                    >
                </div>
                <div>
                    <label for="tanggal_selesai" class="block text-sm font-semibold text-[var(--text)] mb-1">
                        Tanggal selesai <span class="text-[var(--danger-solid)]">*</span>
                    </label>
                    <input
                        type="date"
                        id="tanggal_selesai"
                        name="tanggal_selesai"
                        value="{{ old('tanggal_selesai') }}"
                        required
                        onchange="updateJumlahHari()"
                        class="w-full h-[40px] px-3 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] focus:outline-none focus:border-[var(--primary)]"
                    >
                </div>
            </div>
            <p id="jumlah-hari-info" class="text-xs text-[var(--text-muted)]">Pilih tanggal untuk melihat jumlah hari cuti.</p>

            <div>
                <label for="alasan_cuti" class="block text-sm font-semibold text-[var(--text)] mb-1">
                    Alasan cuti <span class="text-[var(--danger-solid)]">*</span>
                </label>
                <textarea
                    id="alasan_cuti"
                    name="alasan_cuti"
                    rows="3"
                    maxlength="255"
                    required
                    placeholder="Contoh: Acara keluarga di luar kota"
                    class="w-full px-3 py-2 text-sm bg-[var(--surface)] border border-[var(--line-strong)] rounded-[var(--radius-sm)] text-[var(--text)] placeholder-[var(--text-muted)] focus:outline-none focus:border-[var(--primary)]"
                >{{ old('alasan_cuti') }}</textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-[var(--line)]">
                <button
                    type="button"
                    onclick="closeLeaveModal('modal-ajukan-cuti')"
                    class="h-[40px] px-4 rounded-[var(--radius-sm)] border border-[var(--line-strong)] text-sm font-semibold text-[var(--text)] hover:bg-[var(--surface-2)] cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="h-[40px] px-4 rounded-[var(--radius-sm)] bg-[var(--primary)] text-white text-sm font-semibold hover:bg-[var(--primary-hover)] transition cursor-pointer"
                >
                    Kirim pengajuan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: DETAIL PENGAJUAN CUTI               -->
<!-- ========================================== -->
<div id="modal-detail-cuti" onclick="if (event.target === this) closeLeaveModal('modal-detail-cuti')" class="fixed inset-0 z-50 hidden bg-black/40 flex items-center justify-center p-4">
    <div class="bg-[var(--surface)] border border-[var(--line)] rounded-[var(--radius-lg)] w-full max-w-md shadow-[var(--shadow)] overflow-hidden">
        <div class="px-6 py-4 border-b border-[var(--line)] flex items-center justify-between">
            <h3 class="text-lg font-bold font-head text-[var(--text)]">Detail pengajuan <span id="detail-id" class="font-mono text-base text-[var(--text-muted)]"></span></h3>
            <button type="button" onclick="closeLeaveModal('modal-detail-cuti')" class="text-[var(--text-muted)] hover:text-[var(--text)] text-xl font-bold cursor-pointer">&times;</button>
        </div>
        <dl class="p-6 space-y-3 text-sm">
            <div class="flex justify-between gap-4"><dt class="text-[var(--text-muted)]">Periode cuti</dt><dd id="detail-periode" class="font-semibold text-[var(--text)] text-right"></dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[var(--text-muted)]">Jumlah hari</dt><dd id="detail-jumlah" class="text-[var(--text)] text-right"></dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[var(--text-muted)]">Alasan cuti</dt><dd id="detail-alasan" class="text-[var(--text)] text-right"></dd></div>
            <div class="flex justify-between gap-4"><dt class="text-[var(--text-muted)]">Status</dt><dd id="detail-status" class="font-semibold text-[var(--text)] text-right"></dd></div>
            <div class="pt-3 border-t border-[var(--line)]">
                <dt class="text-[var(--text-muted)]">Keterangan / Alasan penolakan</dt>
                <dd id="detail-keterangan" class="mt-1 text-[var(--text)]"></dd>
            </div>
        </dl>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openLeaveModal(id) {
        document.getElementById(id).classList.remove('hidden');
    }

    function closeLeaveModal(id) {
        document.getElementById(id).classList.add('hidden');
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeLeaveModal('modal-ajukan-cuti');
            closeLeaveModal('modal-detail-cuti');
        }
    });

    function openLeaveDetail(data) {
        document.getElementById('detail-id').textContent = `#${data.id}`;
        document.getElementById('detail-periode').textContent = data.periode;
        document.getElementById('detail-jumlah').textContent = `${data.jumlah_hari} hari`;
        document.getElementById('detail-alasan').textContent = data.alasan_cuti;
        document.getElementById('detail-status').textContent = data.status;
        document.getElementById('detail-keterangan').textContent = data.keterangan;
        openLeaveModal('modal-detail-cuti');
    }

    function updateJumlahHari() {
        const mulai = document.getElementById('tanggal_mulai').value;
        const selesai = document.getElementById('tanggal_selesai').value;
        const info = document.getElementById('jumlah-hari-info');

        if (! mulai || ! selesai) {
            info.textContent = 'Pilih tanggal untuk melihat jumlah hari cuti.';
            return;
        }

        const jumlahHari = Math.round((new Date(selesai) - new Date(mulai)) / 86400000) + 1;
        info.textContent = jumlahHari > 0
            ? `Jumlah hari cuti: ${jumlahHari} hari.`
            : 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
        info.classList.toggle('text-[var(--danger-fg)]', jumlahHari <= 0);
    }

    function filterLeaveTable() {
        const search = document.getElementById('leave-search').value.toLowerCase().trim();
        const status = document.getElementById('leave-filter-status').value;
        const rows = document.querySelectorAll('.leave-row');
        let visibleCount = 0;

        rows.forEach((row) => {
            const isVisible = row.dataset.search.includes(search) && (! status || row.dataset.status === status);
            row.style.display = isVisible ? '' : 'none';
            visibleCount += isVisible ? 1 : 0;
        });

        document.getElementById('leave-empty-filter').classList.toggle('hidden', visibleCount > 0 || rows.length === 0);
        document.getElementById('leave-footer-count').textContent = `Menampilkan ${visibleCount} dari ${rows.length} pengajuan`;
    }
</script>
@endpush
