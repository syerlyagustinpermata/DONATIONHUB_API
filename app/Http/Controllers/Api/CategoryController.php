<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Target 82: API Kategori Donasi (lihat: semua pengguna, kelola: admin). */
class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::withCount('programs')->orderBy('name')->get();

        return response()->json(['data' => CategoryResource::collection($categories)->resolve()]);
    }

    public function show(Category $category): JsonResponse
    {
        $category->loadCount('programs');

        return response()->json(['data' => new CategoryResource($category)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string|max:1000',
        ]);

        $category = Category::create($data);

        return response()->json([
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => new CategoryResource($category),
        ], 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
            'description' => 'nullable|string|max:1000',
        ]);

        $category->update($data);

        return response()->json([
            'message' => 'Kategori berhasil diperbarui.',
            'data' => new CategoryResource($category),
        ]);
    }

    public function destroy(Category $category): JsonResponse
    {
        if ($category->programs()->exists()) {
            return response()->json([
                'message' => 'Kategori tidak dapat dihapus karena masih dipakai oleh program donasi.',
            ], 409);
        }

        $category->delete();

        return response()->json(['message' => 'Kategori berhasil dihapus.']);
    }
}
