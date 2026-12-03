<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PropertyGender;
use App\Http\Resources\V1\PropertyResource;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

/**
 * Daftar & detail kos yang dipublikasikan.
 */
class PropertyController extends ApiController
{
    #[OA\Get(
        path: '/properties',
        operationId: 'listProperties',
        summary: 'Daftar kos',
        tags: ['Publik'],
        parameters: [new OA\QueryParameter(name: 'q', description: 'Cari nama, kota, kecamatan, atau alamat', required: false, schema: new OA\Schema(type: 'string', maxLength: 100)), new OA\QueryParameter(name: 'gender', description: 'Tipe kos', required: false, schema: new OA\Schema(type: 'string', enum: ['putra', 'putri', 'campur']))],
        responses: [
            new OA\Response(response: 200, description: 'Kos yang dipublikasikan', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Property')), new OA\Property(property: 'meta', properties: [new OA\Property(property: 'total', type: 'integer')], type: 'object')])])),
            new OA\Response(response: 422, ref: '#/components/responses/ValidationError'),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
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

    #[OA\Get(
        path: '/properties/{property}',
        operationId: 'showProperty',
        summary: 'Detail kos + tipe kamar & kamar kosong',
        tags: ['Publik'],
        parameters: [new OA\PathParameter(name: 'property', description: 'Slug kos', required: true, schema: new OA\Schema(type: 'string'), example: 'kos-melati')],
        responses: [
            new OA\Response(response: 200, description: 'Detail kos', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Property')])])),
            new OA\Response(response: 404, ref: '#/components/responses/NotFound'),
        ],
    )]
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
