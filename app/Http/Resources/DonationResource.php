<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DonationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => (float) $this->amount,
            'message' => $this->message,
            'is_anonymous' => $this->is_anonymous,
            'status' => $this->status,
            'rejection_note' => $this->rejection_note,
            'verified_at' => $this->verified_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
            'program' => $this->whenLoaded('program', fn () => [
                'id' => $this->program->id,
                'title' => $this->program->title,
                'image_url' => $this->program->image_url,
            ]),
            'donor' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'payment' => $this->whenLoaded('payment', fn () => $this->payment ? [
                'payment_method' => $this->payment->payment_method,
                'bank_name' => $this->payment->bank_name,
                'account_name' => $this->payment->account_name,
                'proof_url' => $this->payment->proof_url,
                'uploaded_at' => $this->payment->uploaded_at?->toDateTimeString(),
            ] : null),
        ];
    }
}
