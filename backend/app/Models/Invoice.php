<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $guarded = ['id'];

    protected $appends = ['effective_status'];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'invoice_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'last_send_attempt_at' => 'datetime',
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'tax_rate' => 'integer',
            'tax_amount' => 'integer',
            'total' => 'integer',
            'send_count' => 'integer',
            'version' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function getEffectiveStatusAttribute(): string
    {
        return $this->status === 'issued' && $this->due_date->lt(today())
            ? 'overdue'
            : $this->status;
    }
}
