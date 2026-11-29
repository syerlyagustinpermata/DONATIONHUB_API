<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Payment extends Model
{
    protected $fillable = [
        'donation_id', 'payment_method', 'bank_name', 'account_name',
        'proof_image', 'uploaded_at',
    ];

    protected $casts = ['uploaded_at' => 'datetime'];

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function getProofUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->proof_image);
    }
}
