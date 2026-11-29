<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProgramResource;
use App\Models\Category;
use App\Models\Donation;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Target 81: API Dashboard Program Donasi. */
class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $active = fn () => Program::with('category')->where('status', 'active');

        $summary = [
            'active_programs' => Program::where('status', 'active')->count(),
            'total_collected' => (float) Program::sum('collected_amount'),
            'total_donors' => Donation::where('status', 'verified')->distinct('user_id')->count('user_id'),
        ];

        if ($request->user()->isAdmin()) {
            $summary['pending_donations'] = Donation::where('status', 'pending')->count();
        }

        return response()->json([
            'data' => [
                'summary' => $summary,
                'featured_programs' => ProgramResource::collection(
                    $active()->orderByDesc('collected_amount')->limit(5)->get()
                )->resolve(),
                'latest_programs' => ProgramResource::collection(
                    $active()->latest()->limit(10)->get()
                )->resolve(),
                'categories' => CategoryResource::collection(
                    Category::withCount(['programs' => fn ($q) => $q->where('status', 'active')])->orderBy('name')->get()
                )->resolve(),
            ],
        ]);
    }
}
