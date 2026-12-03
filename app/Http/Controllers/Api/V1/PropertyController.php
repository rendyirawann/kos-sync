<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PropertyGender;
use App\Http\Resources\V1\PropertyResource;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Daftar & detail kos yang dipublikasikan.
 */
class PropertyController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', Rule::enum(PropertyGender::class)],
        ], [], ['q' => 'kata kunci', 'gender' => 'tipe kos']);

        $term = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $properties = Property::query()
            ->published()
            ->with(['images', 'facilities'])
            ->withListingStats()
            ->when($filters['gender'] ?? null, fn ($q, $gender) => $q->where('gender_type', $gender))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(city) LIKE ?', [$like])
                ->orWhereRaw('LOWER(COALESCE(district, \'\')) LIKE ?', [$like])
                ->orWhereRaw('LOWER(address) LIKE ?', [$like])))
            ->ordered()
            ->get();

        return $this->ok(PropertyResource::collection($properties), meta: ['total' => $properties->count()]);
    }

    public function show(Property $property): JsonResponse
    {
        abort_unless($property->is_published, 404, 'Kos tidak ditemukan.');

        $property->load([
            'images',
            'facilities',
            'roomTypes' => fn ($q) => $q
                ->with(['facilities', 'images', 'availableRooms'])
                ->withCount(['rooms', 'availableRooms as available_rooms_count']),
        ])->loadCount(['rooms', 'rooms as available_rooms_count' => fn ($q) => $q->available()]);

        return $this->ok(new PropertyResource($property));
    }
}
