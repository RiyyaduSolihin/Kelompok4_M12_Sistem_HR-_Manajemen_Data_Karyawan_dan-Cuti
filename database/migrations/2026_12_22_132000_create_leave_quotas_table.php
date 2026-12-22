<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations (M12-US3: Pengaturan Jatah Cuti Tahunan).
     *
     * Tabel `leave_quotas` menyimpan kuota cuti tahunan per karyawan (standar 12 hari/tahun)
     * beserta sisa cuti yang tersinkronisasi, dengan aturan:
     * - Satu karyawan hanya memiliki satu data kuota cuti per tahun (UNIQUE employee_id + tahun)
     * - jatah_cuti harus berupa bilangan bulat positif (> 0), standar 12 hari
     * - sisa_cuti berupa bilangan bulat non-negatif (>= 0) dan tidak melebihi jatah_cuti, standar 12 hari
     */
    public function up(): void
    {
        if (! Schema::hasTable('leave_quotas')) {
            Schema::create('leave_quotas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')
                    ->constrained('employees')
                    ->cascadeOnDelete();
                $table->unsignedSmallInteger('tahun');
                $table->unsignedInteger('jatah_cuti')->default(12);
                $table->unsignedInteger('sisa_cuti')->default(12);
                $table->timestamps();

                $table->unique(['employee_id', 'tahun'], 'leave_quotas_employee_tahun_unique');
                $table->index('tahun', 'leave_quotas_tahun_index');
            });

            // CHECK constraint di level database untuk menjamin bilangan bulat positif
            // pada PostgreSQL dan MySQL/MariaDB (SQLite tidak mendukung ALTER TABLE ADD CONSTRAINT)
            if (in_array(DB::getDriverName(), ['pgsql', 'mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE leave_quotas ADD CONSTRAINT chk_leave_quotas_tahun_valid CHECK (tahun >= 2000 AND tahun <= 2100)');
                DB::statement('ALTER TABLE leave_quotas ADD CONSTRAINT chk_leave_quotas_jatah_positif CHECK (jatah_cuti > 0)');
                DB::statement('ALTER TABLE leave_quotas ADD CONSTRAINT chk_leave_quotas_sisa_valid CHECK (sisa_cuti >= 0 AND sisa_cuti <= jatah_cuti)');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_quotas');
    }
};
