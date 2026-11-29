<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DonationResource;
use App\Models\Donation;
use App\Models\Notification;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Target 85: API Pengiriman Donasi dan Upload Bukti Pembayaran.
 * Target 88 (bagian status): detail donasi menampilkan status verifikasi.
 * Target 89 (bagian riwayat): riwayat donasi milik pengguna.
 */
class DonationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'program_id' => 'required|integer|exists:programs,id',
            'amount' => 'required|numeric|min:1000|max:1000000000',
            'message' => 'nullable|string|max:500',
            'is_anonymous' => 'nullable|in:0,1,true,false',
            'payment_method' => 'required|string|max:50',
            'bank_name' => 'nullable|string|max:50',
            'account_name' => 'nullable|string|max:100',
            'proof_image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $program = Program::findOrFail($data['program_id']);

        if ($program->status !== 'active' || $program->end_date->lt(today())) {
            return response()->json(['message' => 'Program donasi ini sedang tidak menerima donasi.'], 422);
        }

        $proofPath = $request->file('proof_image')->store('payments', 'public');

        try {
            $donation = DB::transaction(function () use ($request, $data, $program, $proofPath) {
                $donation = Donation::create([
                    'user_id' => $request->user()->id,
                    'program_id' => $program->id,
                    'amount' => $data['amount'],
                    'message' => $data['message'] ?? null,
                    'is_anonymous' => $request->boolean('is_anonymous'),
                    'status' => 'pending',
                ]);

                $donation->payment()->create([
                    'payment_method' => $data['payment_method'],
                    'bank_name' => $data['bank_name'] ?? null,
                    'account_name' => $data['account_name'] ?? null,
                    'proof_image' => $proofPath,
                    'uploaded_at' => now(),
                ]);

                // Beri tahu semua admin bahwa ada donasi baru yang perlu diverifikasi.
                $nominal = number_format((float) $data['amount'], 0, ',', '.');
                User::where('role', 'admin')->get()->each(function (User $admin) use ($donation, $request, $program, $nominal) {
                    Notification::create([
                        'user_id' => $admin->id,
                        'donation_id' => $donation->id,
                        'title' => 'Donasi Baru Menunggu Verifikasi',
                        'message' => "{$request->user()->name} berdonasi Rp {$nominal} untuk \"{$program->title}\".",
                    ]);
                });

                return $donation;
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($proofPath);
            throw $e;
        }

        return response()->json([
            'message' => 'Donasi berhasil dikirim dan menunggu verifikasi admin.',
            'data' => new DonationResource($donation->load('program', 'payment')),
        ], 201);
    }

    /** Riwayat donasi milik pengguna yang sedang login. */
    public function history(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => 'nullable|in:pending,verified,rejected',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $donations = $request->user()->donations()
            ->with('program:id,title,image', 'payment')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($request->integer('per_page', 10));

        return DonationResource::collection($donations);
    }

    /** Detail + status satu donasi (hanya pemilik atau admin). */
    public function show(Request $request, Donation $donation): JsonResponse
    {
        if ($donation->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke donasi ini.'], 403);
        }

        return response()->json([
            'data' => new DonationResource($donation->load('program', 'payment', 'user')),
        ]);
    }
}
