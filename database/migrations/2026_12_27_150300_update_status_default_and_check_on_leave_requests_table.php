<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyelaraskan default status tabel `leave_requests` menjadi 'pending'
     * sesuai spesifikasi M12-US4 (Pengajuan Cuti Karyawan) sekaligus mendukung
     * nilai status 'pending', 'menunggu', 'disetujui', 'ditolak', 'approved', 'rejected'.
     */
    public function up(): void
    {
        if (! Schema::hasTable('leave_requests')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE leave_requests DROP CONSTRAINT IF EXISTS chk_leave_requests_status_valid');
            DB::statement("ALTER TABLE leave_requests ALTER COLUMN status SET DEFAULT 'pending'");
            DB::statement("ALTER TABLE leave_requests ADD CONSTRAINT chk_leave_requests_status_valid CHECK (status IN ('pending', 'menunggu', 'disetujui', 'ditolak', 'approved', 'rejected'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            try {
                DB::statement('ALTER TABLE leave_requests DROP CHECK chk_leave_requests_status_valid');
            } catch (\Throwable) {
                // Abaikan jika constraint belum ada
            }
            DB::statement("ALTER TABLE leave_requests MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE leave_requests ADD CONSTRAINT chk_leave_requests_status_valid CHECK (status IN ('pending', 'menunggu', 'disetujui', 'ditolak', 'approved', 'rejected'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('leave_requests')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE leave_requests DROP CONSTRAINT IF EXISTS chk_leave_requests_status_valid');
            DB::statement("ALTER TABLE leave_requests ALTER COLUMN status SET DEFAULT 'menunggu'");
            DB::statement("ALTER TABLE leave_requests ADD CONSTRAINT chk_leave_requests_status_valid CHECK (status IN ('menunggu', 'disetujui', 'ditolak'))");
        }
    }
};
