<?php

namespace App\Http\Controllers\Backend\Kos;

use App\Http\Controllers\Controller;
use App\Models\Image;
use App\Models\Property;
use App\Models\RoomType;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Aksi galeri foto: hapus dan jadikan sampul.
 */
class ImageController extends Controller
{
    public function __construct(private readonly ImageService $images) {}

    public function cover(Image $image): RedirectResponse
    {
        $this->authorizeOwner($image);
        $this->images->makeCover($image);

        return back()->with('success', 'Foto sampul diperbarui.');
    }

    public function destroy(Image $image): RedirectResponse
    {
        $this->authorizeOwner($image);
        $this->images->delete($image);

        return back()->with('success', 'Foto dihapus.');
    }

    /** Foto hanya boleh diubah oleh yang berhak mengubah pemilik galerinya. */
    private function authorizeOwner(Image $image): void
    {
        $owner = $image->imageable;

        abort_unless($owner instanceof Property || $owner instanceof RoomType, 404);

        Gate::authorize('update', $owner);
    }
}
