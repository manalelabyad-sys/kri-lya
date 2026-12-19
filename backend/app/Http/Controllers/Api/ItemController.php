<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Annonces (CDC 5.2, 5.3) – US3, US4, US5.
 */
class ItemController extends Controller
{
    /**
     * US5 / EF4 – Recherche publique avec filtres
     * (mots-clés, catégorie, ville, prix min/max) et tri.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'city' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', Rule::in(['price_asc', 'price_desc', 'recent'])],
        ]);

        $query = Item::query()->published()->with(['owner:id,name,avatar_path', 'category:id,name,slug'])
            ->filter($filters);

        match ($filters['sort'] ?? null) {
            'price_asc' => $query->orderBy('price_per_day'),
            'price_desc' => $query->orderByDesc('price_per_day'),
            default => $query->orderByDesc('created_at'),
        };

        $page = $query->paginate(12)->withQueryString();

        return response()->json([
            'items' => $page->items(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    /** Détail d'une annonce (public). */
    public function show(Item $item): JsonResponse
    {
        abort_unless($item->status === 'published', 404);

        $item->increment('views_count');
        $item->load(['owner:id,name,avatar_path,city,created_at', 'category:id,name,slug']);

        return response()->json(['item' => $item]);
    }

    /** US3 / EF2 – Publication d'une annonce. */
    public function store(StoreItemRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['owner_id'] = $request->user()->id;
        $data['status'] = $data['status'] ?? 'published';
        $data['photos'] = $this->storePhotos($request);

        $item = Item::create($data);
        $item->load(['owner:id,name,avatar_path', 'category:id,name,slug']);

        return response()->json(['item' => $item], 201);
    }

    /** US4 / EF3 – Modification (RG1 : propriétaire uniquement). */
    public function update(UpdateItemRequest $request, Item $item): JsonResponse
    {
        $data = $request->validated();

        $newPhotos = $this->storePhotos($request);
        if ($newPhotos !== null) {
            $this->deletePhotos($item);
            $data['photos'] = $newPhotos;
        } else {
            unset($data['photos']);
        }

        $item->update($data);
        $item->load(['owner:id,name,avatar_path', 'category:id,name,slug']);

        return response()->json([
            'item' => $item,
            'message' => 'Annonce mise à jour.',
        ]);
    }

    /** US4 / EF3 – Suppression (RG1 : propriétaire uniquement). */
    public function destroy(Request $request, Item $item): JsonResponse
    {
        abort_unless($request->user()->can('delete', $item), 403);

        $this->deletePhotos($item);
        $item->delete();

        return response()->json(['message' => 'Annonce supprimée.']);
    }

    /**
     * Téléversement des photos vers storage/app/public/items.
     *
     * @return list<string>|null null si aucune photo envoyée
     */
    private function storePhotos(Request $request): ?array
    {
        if (! $request->hasFile('photos')) {
            return null;
        }

        $paths = [];
        foreach ($request->file('photos') as $photo) {
            $paths[] = $photo->store('items', 'public');
        }

        return $paths;
    }

    private function deletePhotos(Item $item): void
    {
        foreach ($item->photos ?? [] as $path) {
            Storage::disk('public')->delete($path);
        }
    }
}
