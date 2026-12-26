<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations (M12-US4: Pengajuan Cuti Karyawan & M12-US5: Persetujuan/Penolakan Cuti).
     *
     * Tabel `leave_requests` menyimpan pengajuan cuti karyawan dengan aturan:
     * - Relasi ke `employees.id` (`employee_id`)
     * - `tanggal_selesai >= tanggal_mulai` dan `jumlah_hari > 0`
     * - `status` bernilai huruf kecil standar (`menunggu`, `disetujui`, `ditolak`), default `menunggu`
     * - `alasan_penolakan` bersifat opsional (diisi Admin HR saat menolak pengajuan pada M12-US5)
     */
    public function up(): void
    {
        if (! Schema::hasTable('leave_requests')) {
            Schema::create('leave_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')
                    ->constrained('employees')
                    ->cascadeOnDelete();
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai');
                $table->unsignedInteger('jumlah_hari');
                $table->text('alasan_cuti');
                $table->string('status', 20)->default('menunggu');
                $table->text('alasan_penolakan')->nullable();
                $table->timestamps();

                $table->index(['employee_id', 'tanggal_mulai', 'tanggal_selesai'], 'leave_requests_employee_dates_index');
                $table->index('status', 'leave_requests_status_index');
            });

            // CHECK constraint di level database untuk PostgreSQL dan MySQL/MariaDB
            // (SQLite tidak mendukung ALTER TABLE ADD CONSTRAINT)
            if (in_array(DB::getDriverName(), ['pgsql', 'mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE leave_requests ADD CONSTRAINT chk_leave_requests_tanggal_valid CHECK (tanggal_selesai >= tanggal_mulai)');
                DB::statement('ALTER TABLE leave_requests ADD CONSTRAINT chk_leave_requests_jumlah_hari_positif CHECK (jumlah_hari > 0)');
                DB::statement("ALTER TABLE leave_requests ADD CONSTRAINT chk_leave_requests_status_valid CHECK (status IN ('menunggu', 'disetujui', 'ditolak'))");
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
