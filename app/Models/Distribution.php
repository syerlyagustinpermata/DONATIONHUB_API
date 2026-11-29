<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Distribution extends Model
{
    protected $fillable = [
        'program_id', 'admin_id', 'amount', 'recipient', 'description',
        'proof_image', 'distributed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'distributed_at' => 'date',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function getProofUrlAttribute(): ?string
    {
        return $this->proof_image ? Storage::disk('public')->url($this->proof_image) : null;
    }
}
