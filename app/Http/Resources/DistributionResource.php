<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DistributionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'program' => $this->whenLoaded('program', fn () => [
                'id' => $this->program->id,
                'title' => $this->program->title,
            ]),
            'amount' => (float) $this->amount,
            'recipient' => $this->recipient,
            'description' => $this->description,
            'proof_url' => $this->proof_url,
            'distributed_at' => $this->distributed_at?->toDateString(),
            'recorded_by' => $this->whenLoaded('admin', fn () => $this->admin->name),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
