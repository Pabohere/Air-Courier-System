<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DamageReport extends Model
{
    public $timestamps = false;
    protected $fillable = ['shipment_id', 'staff_id', 'submission_key', 'remarks', 'photos', 'created_at'];
    protected function casts(): array { return ['photos' => 'array', 'created_at' => 'datetime']; }
    protected static function booted(): void
    {
        static::creating(fn (self $report) => $report->created_at ??= now('UTC')->format('Y-m-d H:i:s'));
        static::updating(fn () => throw new \LogicException('Historical records are append-only.'));
        static::deleting(fn () => throw new \LogicException('Historical records cannot be deleted.'));
    }
    public function staff() { return $this->belongsTo(User::class); }
}
