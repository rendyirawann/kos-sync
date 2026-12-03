<?php

namespace Database\Seeders;

use App\Models\Property;
use App\Models\RoomType;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pasang foto ilustrasi berlisensi bebas (Wikimedia Commons) ke kos & tipe kamar contoh.
 *
 * Sumber dan atribusi ada di database/seeders/demo-photos/CREDITS.md. Hanya untuk
 * APP_ENV=local; galeri yang sudah punya foto tidak disentuh (aman dijalankan ulang).
 */
class DemoPhotoSeeder extends Seeder
{
    public function run(): void
    {
        $dir = database_path('seeders/demo-photos');
        $photos = json_decode((string) file_get_contents($dir.'/photos.json'), true, flags: JSON_THROW_ON_ERROR);

        $added = 0;
        $skipped = [];

        foreach (collect($photos)->groupBy('target') as $target => $items) {
            $owner = $this->findTarget((string) $target);

            if ($owner === null || $owner->images()->exists()) {
                $skipped[] = $target;

                continue;
            }

            $folder = $owner instanceof Property
                ? 'kos/'.$owner->getKey()
                : 'kos/'.$owner->property_id.'/kamar/'.$owner->getKey();

            foreach ($items->values() as $order => $photo) {
                $path = Storage::disk('public')->putFileAs($folder, new File($dir.'/'.$photo['file']), Str::lower(Str::random(32)).'.jpg');

                $owner->images()->create([
                    'path' => $path,
                    'caption' => Str::limit($photo['caption'], 150, ''),
                    'sort_order' => $order,
                ]);
                $added++;
            }
        }

        $this->command->info("Foto demo ditambahkan: {$added}".($skipped ? ' (dilewati: '.implode(', ', $skipped).')' : ''));
    }

    /** "property:<slug>" atau "room_type:<slug kos>:<nama tipe>" → model. */
    private function findTarget(string $target): Property|RoomType|null
    {
        $parts = explode(':', $target, 3);

        return match ($parts[0]) {
            'property' => Property::query()->where('slug', $parts[1])->first(),
            'room_type' => RoomType::query()
                ->where('name', $parts[2] ?? '')
                ->whereHas('property', fn ($q) => $q->where('slug', $parts[1]))
                ->first(),
            default => null,
        };
    }
}
