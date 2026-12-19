<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

/**
 * Catégories (CDC 10.1) – liste utilisée par les filtres (US5 / EF4).
 */
class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'categories' => Category::orderBy('position')->orderBy('name')->get(['id', 'name', 'slug', 'icon']),
        ]);
    }
}
