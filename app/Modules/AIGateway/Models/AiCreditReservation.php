<?php

namespace App\Modules\AIGateway\Models;

use Illuminate\Database\Eloquent\Model;

/** T-248: hold sementara atas kredit semasa panggilan AI sedang berjalan. */
class AiCreditReservation extends Model
{
    public const STATUS_HELD = 'held';
    public const STATUS_SETTLED = 'settled';
    public const STATUS_RELEASED = 'released';

    protected $table = 'ai_credit_reservations';

    protected $fillable = ['tenant_id', 'reference', 'amount', 'settled_amount', 'status', 'description'];

    protected $casts = [
        'amount' => 'decimal:2',
        'settled_amount' => 'decimal:2',
    ];

    /** Hold yang masih aktif dan belum luput (10 minit) — elak hold terkunci selepas proses mati. */
    public function scopeAktif($query)
    {
        return $query->where('status', self::STATUS_HELD)
            ->where('created_at', '>=', now()->subMinutes(10));
    }
}
