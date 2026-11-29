<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Donation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Target 89 (bagian profil): lihat dan ubah profil pengguna. */
class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $verified = Donation::where('user_id', $user->id)->where('status', 'verified');

        return response()->json([
            'data' => [
                'user' => new UserResource($user),
                'stats' => [
                    'total_donations' => Donation::where('user_id', $user->id)->count(),
                    'verified_donations' => (clone $verified)->count(),
                    'verified_amount' => (float) (clone $verified)->sum('amount'),
                ],
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'email' => ['sometimes', 'required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => 'nullable|string|max:20',
            'current_password' => 'required_with:password|nullable|string',
            'password' => 'nullable|string|min:8',
        ]);

        // Cek manual (rule 'current_password' memakai guard web, bukan token Sanctum).
        if (! empty($data['password']) && ! Hash::check($data['current_password'] ?? '', $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Password saat ini salah.']);
        }

        unset($data['current_password']);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'data' => new UserResource($user->fresh()),
        ]);
    }
}