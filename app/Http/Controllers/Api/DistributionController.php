<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DistributionResource;
use App\Models\Distribution;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Target 87: API Pencatatan Penyaluran Bantuan. */
class DistributionController extends Controller
{
    /** Admin: semua penyaluran (opsional filter program). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'program_id' => 'nullable|integer|exists:programs,id',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $items = Distribution::with('program:id,title', 'admin:id,name')
            ->when($request->program_id, fn ($q, $id) => $q->where('program_id', $id))
            ->latest('distributed_at')
            ->paginate($request->integer('per_page', 15));

        return DistributionResource::collection($items);
    }

    /** Semua pengguna: transparansi penyaluran dana per program. */
    public function byProgram(Program $program): JsonResponse
    {
        $items = $program->distributions()->with('admin:id,name')->latest('distributed_at')->get();
        $distributed = (float) $items->sum('amount');

        return response()->json([
            'data' => [
                'collected_amount' => (float) $program->collected_amount,
                'distributed_amount' => $distributed,
                'available_amount' => (float) $program->collected_amount - $distributed,
                'distributions' => DistributionResource::collection($items)->resolve(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'program_id' => 'required|integer|exists:programs,id',
            'amount' => 'required|numeric|min:1',
            'recipient' => 'required|string|max:150',
            'description' => 'required|string|max:1000',
            'distributed_at' => 'required|date',
            'proof_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $proofPath = $request->hasFile('proof_image')
            ? $request->file('proof_image')->store('distributions', 'public')
            : null;

        try {
            $distribution = DB::transaction(function () use ($request, $data, $proofPath) {
                $program = Program::whereKey($data['program_id'])->lockForUpdate()->firstOrFail();

                $available = (float) $program->collected_amount
                    - (float) $program->distributions()->sum('amount');

                if ((float) $data['amount'] > $available) {
                    $formatted = number_format($available, 0, ',', '.');
                    throw ValidationException::withMessages([
                        'amount' => "Nominal melebihi dana yang tersedia (Rp {$formatted}).",
                    ]);
                }

                return Distribution::create([
                    'program_id' => $program->id,
                    'admin_id' => $request->user()->id,
                    'amount' => $data['amount'],
                    'recipient' => $data['recipient'],
                    'description' => $data['description'],
                    'proof_image' => $proofPath,
                    'distributed_at' => $data['distributed_at'],
                ]);
            });
        } catch (\Throwable $e) {
            if ($proofPath) {
                Storage::disk('public')->delete($proofPath);
            }
            throw $e;
        }

        return response()->json([
            'message' => 'Penyaluran bantuan berhasil dicatat.',
            'data' => new DistributionResource($distribution->load('program', 'admin')),
        ], 201);
    }

    public function show(Distribution $distribution): JsonResponse
    {
        return response()->json([
            'data' => new DistributionResource($distribution->load('program', 'admin')),
        ]);
    }

    public function destroy(Distribution $distribution): JsonResponse
    {
        if ($distribution->proof_image) {
            Storage::disk('public')->delete($distribution->proof_image);
        }
        $distribution->delete();

        return response()->json(['message' => 'Catatan penyaluran berhasil dihapus.']);
    }
}
