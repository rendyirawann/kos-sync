<?php

namespace App\Services;

use App\Models\Image;
use App\Models\Property;
use App\Models\RoomType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan, menghapus dan mengurutkan foto galeri kos / tipe kamar.
 *
 * File disimpan di disk "public" dengan nama acak dan ekstensi hasil deteksi
 * isi file (bukan dari nama klien), sehingga tidak bisa dieksekusi/ditebak.
 */
class ImageService
{
    private const DISK = 'public';

    /**
     * Simpan beberapa foto untuk pemilik galeri.
     *
     * @param  list<UploadedFile>  $files
     */
    public function store(Property|RoomType $owner, array $files): void
    {
        $directory = $owner instanceof Property
            ? 'kos/' . $owner->getKey()
            : 'kos/' . $owner->property_id . '/kamar/' . $owner->getKey();

        $order = (int) $owner->images()->max('sort_order');

        foreach ($files as $file) {
            $name = Str::lower(Str::random(32)) . '.' . ($file->guessExtension() ?: 'jpg');
            $path = $file->storeAs($directory, $name, self::DISK);

            $owner->images()->create([
                'path' => $path,
                'sort_order' => ++$order,
            ]);
        }
    }

    /** Hapus satu foto beserta filenya. */
    public function delete(Image $image): void
    {
        Storage::disk(self::DISK)->delete($image->path);
        $image->delete();
    }

    /** Hapus seluruh foto milik sebuah galeri (dipakai saat kos/tipe kamar dihapus). */
    public function deleteAll(Property|RoomType $owner): void
    {
        $owner->images()->get()->each(fn (Image $image) => $this->delete($image));
    }

    /** Jadikan foto ini sampul (urutan pertama). */
    public function makeCover(Image $image): void
    {
        DB::transaction(function () use ($image): void {
            Image::query()
                ->where('imageable_type', $image->imageable_type)
                ->where('imageable_id', $image->imageable_id)
                ->whereKeyNot($image->getKey())
                ->increment('sort_order');

            $image->update(['sort_order' => 0]);
        });
    }
}
