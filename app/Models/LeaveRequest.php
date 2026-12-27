<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    /**
     * Daftar status yang dianggap masih aktif / mengunci rentang tanggal cuti
     * (pengajuan dengan status ditolak/rejected tidak dianggap bertabrakan).
     *
     * @var array<int, string>
     */
    public const ACTIVE_OVERLAP_STATUSES = [
        'pending',
        'menunggu',
        'disetujui',
        'approved',
    ];

    /**
     * Daftar status yang masih menunggu persetujuan HR.
     *
     * @var array<int, string>
     */
    public const PENDING_STATUSES = [
        'pending',
        'menunggu',
    ];

    protected $table = 'leave_requests';

    protected $fillable = [
        'employee_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_hari',
        'alasan_cuti',
        'status',
        'alasan_penolakan',
    ];

    protected $casts = [
        'employee_id' => 'integer',
        'tanggal_mulai' => 'date:Y-m-d',
        'tanggal_selesai' => 'date:Y-m-d',
        'jumlah_hari' => 'integer',
    ];

    /**
     * Relasi ke Karyawan (Employee)
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Cek apakah pengajuan masih berstatus pending
     */
    public function isPending(): bool
    {
        return in_array(strtolower((string) $this->status), self::PENDING_STATUSES, true);
    }
}
