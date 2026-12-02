---
name: seo-page
description: Gunakan saat membuat atau mengubah halaman publik Kos Sync agar memiliki title, meta description, canonical, Open Graph, Twitter Card, JSON-LD, masuk sitemap.xml, dan aturan noindex yang benar.
---

# Halaman publik ber-SEO

## Langkah

1. View extends `frontend.layout` (otomatis memuat `partials/seo.blade.php` + JSON-LD Organization/WebSite/WebApplication).
2. Isi section:
```blade
@section('title', $property->name.' — '.$property->city)          {{-- → "Judul | Kos Sync", ±60 karakter --}}
@section('meta_description', Str::limit($ringkasan, 155))          {{-- unik per halaman --}}
@section('og_image', $property->images->first()?->url)             {{-- opsional, default og-image.png --}}
```
3. JSON-LD spesifik halaman lewat `@push('head')` dengan `json_encode(..., JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)` — contoh `LodgingBusiness` di `resources/views/frontend/property.blade.php`.
4. Daftarkan URL ke sitemap di `app/Http/Controllers/Frontend/SeoController::sitemap()` (hanya halaman GET publik tanpa auth). Cache `seo.sitemap` otomatis dibersihkan saat `Property` disimpan/dihapus (`AppServiceProvider::configureModels`) — tambahkan listener serupa untuk model baru.
5. Halaman privat/berisi data pribadi (status pesanan, tagihan): `@extends('frontend.layout', ['noindex' => true])` dan tambahkan path ke `config/seo.php` `private_paths` (robots.txt + header `X-Robots-Tag`).

## Struktur konten

- Satu `<h1>`, heading berurutan; `<html lang="id">` sudah dari layout.
- `<img>` dengan `alt` bermakna, `width`/`height`, `loading="lazy"` di bawah fold (`x-frontend.photo` sudah menangani).
- Link dengan teks jelas (bukan "klik di sini").

## Perilaku otomatis

- Canonical = URL tanpa query string.
- `APP_ENV` ≠ production → seluruh situs `noindex, nofollow` (meta + header) dan robots.txt `Disallow: /`.
- Status ≥ 400 → header `X-Robots-Tag: noindex`.

## Checklist

- [ ] Title & description unik; tidak melebihi ±60/155 karakter
- [ ] Halaman muncul di `/sitemap.xml` (atau sengaja tidak)
- [ ] Test: `$this->get(url)->assertSee('<link rel="canonical"', false)->assertSee('og:title', false)`

## Hindari

- Halaman berisi data penyewa tanpa `noindex`.
- Menulis meta tag manual di view (gunakan section).
