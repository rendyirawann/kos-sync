<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Support\WhatsApp;
use Illuminate\View\View;

/**
 * Halaman detail kos: galeri, fasilitas bersama, tipe kamar dan kamar tersedia.
 */
class PropertyController extends Controller
{
    public function show(Property $property): View
    {
        abort_unless($property->is_published, 404);

        $property->load([
            'images',
            'facilities',
            'roomTypes' => fn ($q) => $q
                ->with(['facilities', 'images', 'availableRooms'])
                ->withCount(['rooms', 'availableRooms as available_rooms_count']),
        ]);

        return view('frontend.property', [
            'property' => $property,
            'availableTotal' => $property->roomTypes->sum('available_rooms_count'),
            'waLink' => WhatsApp::link(
                WhatsApp::ownerNumber($property),
                'Halo, saya ingin bertanya tentang kamar di ' . $property->name . '.',
            ),
        ]);
    }
}
