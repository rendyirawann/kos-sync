<?php

namespace App\Services;

use App\Enums\RoomStatus;
use App\Exceptions\BookingStateException;
use App\Models\Room;
use App\Models\RoomType;
use App\Support\ActivityRecorder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Logika simpan/hapus tipe kamar, termasuk pembuatan unit kamar massal.
 */
class RoomTypeService
{
    public function __construct(private readonly ImageService $images) {}

    /**
     * Buat atau perbarui tipe kamar.
     *
     * @param  array<string, mixed>  $data
     * @param  list<int>  $facilityIds
     * @param  list<UploadedFile>  $photos
     * @param  array{count?: int|null, prefix?: string|null, floor?: string|null}  $generate  buat unit kamar otomatis
     */
    public function save(RoomType $roomType, array $data, array $facilityIds, array $photos, array $generate = []): RoomType
    {
        $isNew = ! $roomType->exists;
        $before = $roomType->only(array_keys($data));

        DB::transaction(function () use ($roomType, $data, $facilityIds, $photos, $generate): void {
            $roomType->fill($data)->save();
            $roomType->facilities()->sync($facilityIds);

            if ($photos !== []) {
                $this->images->store($roomType, $photos);
            }

            if (! empty($generate['count'])) {
                $this->generateRooms($roomType, (int) $generate['count'], (string) ($generate['prefix'] ?? ''), $generate['floor'] ?? null);
            }
        });

        $isNew
            ? ActivityRecorder::created('kamar', 'Menambah tipe kamar ' . $roomType->name, $roomType->only(array_keys($data)), $roomType)
            : ActivityRecorder::updated('kamar', 'Mengubah tipe kamar ' . $roomType->name, $before, $roomType->only(array_keys($data)), $roomType);

        return $roomType;
    }

    /**
     * Buat N unit kamar dengan kode berurutan (mis. prefix "A-" → A-01, A-02, ...),
     * melewati kode yang sudah dipakai di kos yang sama.
     *
     * @return int jumlah kamar yang dibuat
     */
    public function generateRooms(RoomType $roomType, int $count, string $prefix, ?string $floor = null): int
    {
        $existing = Room::query()->where('property_id', $roomType->property_id)->pluck('code')->map(fn ($c) => mb_strtolower($c))->all();
        $created = 0;
        $number = 1;

        while ($created < $count && $number < 1000) {
            $code = $prefix . str_pad((string) $number, 2, '0', STR_PAD_LEFT);
            $number++;

            if (in_array(mb_strtolower($code), $existing, true)) {
                continue;
            }

            $roomType->rooms()->create([
                'property_id' => $roomType->property_id,
                'code' => $code,
                'floor' => $floor,
                'status' => RoomStatus::Available,
            ]);
            $created++;
        }

        return $created;
    }

    /**
     * Hapus tipe kamar. Ditolak jika sudah ada pemesanan.
     *
     * @throws BookingStateException
     */
    public function delete(RoomType $roomType): void
    {
        if ($roomType->rooms()->whereHas('bookings')->exists()) {
            throw new BookingStateException('Tipe kamar ini sudah memiliki riwayat pemesanan sehingga tidak bisa dihapus.');
        }

        DB::transaction(function () use ($roomType): void {
            $this->images->deleteAll($roomType);
            $roomType->delete();
        });

        ActivityRecorder::deleted('kamar', 'Menghapus tipe kamar ' . $roomType->name, $roomType->only(['name', 'price_monthly']));
    }
}
