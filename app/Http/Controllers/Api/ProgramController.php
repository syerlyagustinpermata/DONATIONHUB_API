<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProgramResource;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Target 83: API CRUD Program Donasi dan Target Dana (store/update/destroy: admin).
 * Target 84: API Search, Filter, dan Detail Program (index/show: semua pengguna).
 */
class ProgramController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer|exists:categories,id',
            'status' => 'nullable|in:draft,active,completed,closed',
            'sort' => 'nullable|in:latest,deadline,target,collected',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $query = Program::with('category')
            ->when($request->search, function ($q, $search) {
                $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%"));
            })
            ->when($request->category_id, fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status));

        // Donatur tidak melihat program berstatus draft.
        if (! $request->user()->isAdmin()) {
            $query->where('status', '!=', 'draft');
        }

        match ($request->input('sort', 'latest')) {
            'deadline' => $query->orderBy('end_date'),
            'target' => $query->orderByDesc('target_amount'),
            'collected' => $query->orderByDesc('collected_amount'),
            default => $query->latest(),
        };

        return ProgramResource::collection($query->paginate($request->integer('per_page', 10)));
    }

    public function show(Request $request, Program $program): JsonResponse
    {
        if ($program->status === 'draft' && ! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Program tidak ditemukan.'], 404);
        }

        $program->load('category');

        $recentDonors = $program->donations()
            ->where('status', 'verified')
            ->with('user:id,name')
            ->latest('verified_at')
            ->limit(5)
            ->get()
            ->map(fn ($d) => [
                'name' => $d->is_anonymous ? 'Anonim' : $d->user->name,
                'amount' => (float) $d->amount,
                'message' => $d->message,
                'date' => $d->verified_at?->toDateString(),
            ]);

        return response()->json([
            'data' => array_merge(
                (new ProgramResource($program))->resolve(),
                ['recent_donors' => $recentDonors]
            ),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id' => 'required|integer|exists:categories,id',
            'title' => 'required|string|max:150',
            'description' => 'required|string',
            'target_amount' => 'required|numeric|min:1|max:999999999999',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'nullable|in:draft,active,completed,closed',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('programs', 'public');
        }

        $data['created_by'] = $request->user()->id;
        $data['status'] = $data['status'] ?? 'draft';

        $program = Program::create($data)->load('category');

        return response()->json([
            'message' => 'Program donasi berhasil dibuat.',
            'data' => new ProgramResource($program),
        ], 201);
    }

    /**
     * Route menerima PUT, PATCH, dan POST (POST + field _method=PUT) agar bisa
     * dipakai dengan multipart/form-data saat mengunggah gambar baru.
     */
    public function update(Request $request, Program $program): JsonResponse
    {
        $data = $request->validate([
            'category_id' => 'sometimes|required|integer|exists:categories,id',
            'title' => 'sometimes|required|string|max:150',
            'description' => 'sometimes|required|string',
            'target_amount' => 'sometimes|required|numeric|min:1|max:999999999999',
            'start_date' => 'sometimes|required|date',
            'end_date' => 'sometimes|required|date',
            'status' => 'sometimes|required|in:draft,active,completed,closed',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $start = Carbon::parse($data['start_date'] ?? $program->start_date);
        $end = Carbon::parse($data['end_date'] ?? $program->end_date);
        if ($end->lt($start)) {
            return response()->json([
                'message' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
                'errors' => ['end_date' => ['Tanggal berakhir tidak boleh sebelum tanggal mulai.']],
            ], 422);
        }

        if ($request->hasFile('image')) {
            if ($program->image) {
                Storage::disk('public')->delete($program->image);
            }
            $data['image'] = $request->file('image')->store('programs', 'public');
        } else {
            unset($data['image']);
        }

        $program->update($data);

        return response()->json([
            'message' => 'Program donasi berhasil diperbarui.',
            'data' => new ProgramResource($program->fresh('category')),
        ]);
    }

    public function destroy(Program $program): JsonResponse
    {
        if ($program->donations()->exists() || $program->distributions()->exists()) {
            return response()->json([
                'message' => 'Program sudah memiliki donasi/penyaluran dan tidak dapat dihapus. Ubah statusnya menjadi closed.',
            ], 409);
        }

        if ($program->image) {
            Storage::disk('public')->delete($program->image);
        }
        $program->delete();

        return response()->json(['message' => 'Program donasi berhasil dihapus.']);
    }
}
