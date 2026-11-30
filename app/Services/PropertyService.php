<?php

namespace App\Services;

use App\Exceptions\BookingStateException;
use App\Models\Property;
use App\Support\ActivityRecorder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Logika simpan/hapus data kos beserta fasilitas bersama dan galeri.
 */
class PropertyService
{
    public function __construct(private readonly ImageService $images) {}

    /**
     * Buat atau perbarui kos.
     *
     * @param  array<string, mixed>  $data  data tervalidasi dari FormRequest
     * @param  list<int>  $facilityIds
     * @param  list<UploadedFile>  $photos
     */
    public function save(Property $property, array $data, array $facilityIds, array $photos): Property
    {
        $isNew = ! $property->exists;
        $before = $property->only(array_keys($data));

        DB::transaction(function () use ($property, $data, $facilityIds, $photos): void {
            $property->fill($data);

            if (array_key_exists('slug', $data) && blank($data['slug'])) {
                $property->slug = Property::uniqueSlug($property->name, $property->id);
            }

            $property->save();
            $property->facilities()->sync($facilityIds);

            if ($photos !== []) {
                $this->images->store($property, $photos);
            }
        });

        $isNew
            ? ActivityRecorder::created('kos', 'Menambah kos ' . $property->name, $property->only(array_keys($data)), $property)
            : ActivityRecorder::updated('kos', 'Mengubah kos ' . $property->name, $before, $property->only(array_keys($data)), $property);

        return $property;
    }

    /**
     * Hapus kos. Ditolak jika kos sudah punya riwayat pemesanan, supaya data
     * transaksi tidak hilang — sembunyikan saja (unpublish).
     *
     * @throws BookingStateException
     */
    public function delete(Property $property): void
    {
        if ($property->bookings()->exists()) {
            throw new BookingStateException('Kos ini sudah memiliki riwayat pemesanan sehingga tidak bisa dihapus. Nonaktifkan publikasinya saja.');
        }

        DB::transaction(function () use ($property): void {
            $property->roomTypes()->get()->each(fn ($type) => $this->images->deleteAll($type));
            $this->images->deleteAll($property);
            $property->delete();
        });

        ActivityRecorder::deleted('kos', 'Menghapus kos ' . $property->name, $property->only(['name', 'city', 'address']));
    }
}
