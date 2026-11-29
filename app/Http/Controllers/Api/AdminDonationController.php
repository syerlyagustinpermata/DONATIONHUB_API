<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DonationResource;
use App\Models\Donation;
use App\Models\Notification;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/** Target 86: API Verifikasi Donasi oleh Admin. */
class AdminDonationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => 'nullable|in:pending,verified,rejected',
            'program_id' => 'nullable|integer|exists:programs,id',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $donations = Donation::with('program:id,title,image', 'user:id,name,email', 'payment')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->program_id, fn ($q, $id) => $q->where('program_id', $id))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return DonationResource::collection($donations);
    }

    public function verify(Request $request, Donation $donation): JsonResponse
    {
        $data = $request->validate([
            'status' => 'required|in:verified,rejected',
            'rejection_note' => 'required_if:status,rejected|nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request, $data, $donation) {
            // Kunci baris agar dua admin tidak memproses donasi yang sama bersamaan.
            $locked = Donation::whereKey($donation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                abort(409, 'Donasi ini sudah diproses sebelumnya.');
            }

            $locked->update([
                'status' => $data['status'],
                'rejection_note' => $data['status'] === 'rejected' ? $data['rejection_note'] : null,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            $program = Program::whereKey($locked->program_id)->lockForUpdate()->firstOrFail();
            $nominal = number_format((float) $locked->amount, 0, ',', '.');

            if ($data['status'] === 'verified') {
                $program->increment('collected_amount', $locked->amount);
                $program->refresh();

                // Target tercapai -> program otomatis ditandai selesai.
                if ($program->status === 'active' && $program->collected_amount >= $program->target_amount) {
                    $program->update(['status' => 'completed']);
                }

                $title = 'Donasi Diverifikasi';
                $message = "Donasi Rp {$nominal} untuk \"{$program->title}\" telah diverifikasi. Terima kasih atas kebaikan Anda!";
            } else {
                $title = 'Donasi Ditolak';
                $message = "Donasi Rp {$nominal} untuk \"{$program->title}\" ditolak. Alasan: {$data['rejection_note']}";
            }

            Notification::create([
                'user_id' => $locked->user_id,
                'donation_id' => $locked->id,
                'title' => $title,
                'message' => $message,
            ]);
        });

        return response()->json([
            'message' => $data['status'] === 'verified' ? 'Donasi berhasil diverifikasi.' : 'Donasi ditolak.',
            'data' => new DonationResource($donation->fresh()->load('program', 'user', 'payment')),
        ]);
    }
}
