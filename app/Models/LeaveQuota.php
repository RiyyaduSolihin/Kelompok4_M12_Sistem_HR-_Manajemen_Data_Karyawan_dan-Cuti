<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveQuota extends Model
{
    use HasFactory;

    public const DEFAULT_QUOTA = 12;

    protected $table = 'leave_quotas';

    protected $fillable = [
        'employee_id',
        'tahun',
        'jatah_cuti',
        'sisa_cuti',
    ];

    protected $casts = [
        'employee_id' => 'integer',
        'tahun' => 'integer',
        'jatah_cuti' => 'integer',
        'sisa_cuti' => 'integer',
    ];

    protected $appends = [
        'cuti_terpakai',
    ];

    /**
     * Jumlah hari cuti yang sudah terpakai pada tahun berjalan
     */
    public function getCutiTerpakaiAttribute(): int
    {
        return max(0, (int) $this->jatah_cuti - (int) $this->sisa_cuti);
    }

    /**
     * Relasi ke Karyawan (Employee)
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
