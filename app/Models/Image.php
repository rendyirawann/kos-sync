<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * Foto galeri milik kos atau tipe kamar (disk "public").
 *
 * @property int $id
 * @property string $path
 * @property string|null $caption
 * @property int $sort_order
 * @property-read string $url
 */
class Image extends Model
{
    protected $fillable = ['path', 'caption', 'sort_order'];

    protected $appends = ['url'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /** @return MorphTo<Model, $this> */
    public function imageable(): MorphTo
    {
        return $this->morphTo();
    }

    /** URL publik file gambar. */
    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
