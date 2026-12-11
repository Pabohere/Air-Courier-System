<?php

namespace App\Models;

use App\Services\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = ['receipt_snapshot', 'cash_tendered', 'change_amount', 'remark', 'branch_id', 'shipment_id', 'payment_method_id', 'original_payment_id', 'type', 'amount', 'currency', 'payment_date', 'reference', 'reason', 'submission_key', 'staff_id'];

    protected function casts(): array
    {
        return ['receipt_snapshot' => 'array', 'cash_tendered' => 'decimal:2', 'change_amount' => 'decimal:2', 'amount' => 'decimal:2', 'payment_date' => 'date', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $payment): void {
            $payment->created_at ??= now('UTC')->format('Y-m-d H:i:s');
        });

        static::updating(fn () => throw new \LogicException('Historical records are append-only.'));
        static::deleting(fn () => throw new \LogicException('Historical records cannot be deleted.'));
    }

    public $timestamps = false;

    public function signedCents(): int
    {
        return Money::cents($this->amount) * ($this->type === 'refund' ? -1 : 1);
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
