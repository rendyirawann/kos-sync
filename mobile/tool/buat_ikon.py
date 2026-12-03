"""Membuat logo & ikon peluncur aplikasi Kos Sync.

Jalankan dari folder mobile:
    python tool/buat_ikon.py && dart run flutter_launcher_icons

Logo digambar ulang secara vektor (geometri sama dengan public/logo-icon.svg di
aplikasi web, kanvas 64x64): atap rumah, titik amber, huruf K dan S. Digambar
4x lebih besar lalu diperkecil (supersampling) supaya tepinya halus.

Berkas yang dihasilkan di mobile/assets/logo/:

  app_icon.png             1024 px, latar gradasi penuh (iOS & ikon Android lama)
  app_icon_foreground.png  1024 px, tanda putih transparan di zona aman ikon
                           adaptif Android (latarnya warna solid di pubspec)
  logo_mark.png            512 px, kotak membulat transparan untuk di dalam aplikasi
  splash_logo.png          768 px, tanda putih untuk layar pembuka (latar teal)
"""

import os

from PIL import Image, ImageDraw

_DIR = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(os.path.dirname(_DIR), 'assets', 'logo')

TEAL_TERANG = (0x14, 0xB8, 0xA6)
TEAL_GELAP = (0x0F, 0x76, 0x6E)
AMBER = (0xF5, 0x9E, 0x0B)
PUTIH = (255, 255, 255)
SS = 4  # faktor supersampling

# --- Geometri logo pada kanvas 64x64 (dari logo-icon.svg) -------------------
ATAP = [(11.5, 28.5), (32, 13), (52.5, 28.5)]
ATAP_TEBAL = 4.6
TITIK = ((46.5, 15), 3.6)
K_TEGAK = [(18.5, 34), (18.5, 51)]
K_SIKU = [(29, 34), (20, 42.5), (29, 51)]
HURUF_TEBAL = 3.8
# Huruf S: lima kurva Bezier kubik (titik absolut hasil konversi path SVG relatif).
S_KURVA = [
    ((46.0, 36.6), (44.9, 34.8), (42.9, 33.8), (40.6, 33.8)),
    ((40.6, 33.8), (37.5, 33.8), (35.3, 35.6), (35.3, 38.1)),
    ((35.3, 38.1), (35.3, 44.0), (46.3, 41.4), (46.3, 47.4)),
    ((46.3, 47.4), (46.3, 50.1), (43.9, 52.0), (40.6, 52.0)),
    ((40.6, 52.0), (38.1, 52.0), (35.9, 50.9), (34.7, 49.0)),
]


def bezier(p0, p1, p2, p3, langkah=40):
    titik = []
    for i in range(langkah + 1):
        t = i / langkah
        u = 1 - t
        x = u ** 3 * p0[0] + 3 * u * u * t * p1[0] + 3 * u * t * t * p2[0] + t ** 3 * p3[0]
        y = u ** 3 * p0[1] + 3 * u * u * t * p1[1] + 3 * u * t * t * p2[1] + t ** 3 * p3[1]
        titik.append((x, y))
    return titik


def garis(draw, titik, tebal, warna, skala, geser):
    """Goresan tebal berujung & bersambungan bulat (setara stroke-linecap/linejoin: round).

    Dibuat dengan menstempel lingkaran rapat di sepanjang jalur. draw.line()
    Pillow menghasilkan "duri" di sambungan kurva yang terdiri dari banyak
    segmen pendek, jadi tidak dipakai.
    """
    pts = [(geser[0] + x * skala, geser[1] + y * skala) for x, y in titik]
    r = max(0.5, tebal * skala / 2)
    jarak = max(0.5, r / 4)
    for (x0, y0), (x1, y1) in zip(pts, pts[1:]):
        panjang = ((x1 - x0) ** 2 + (y1 - y0) ** 2) ** 0.5
        n = max(1, int(panjang / jarak))
        for i in range(n + 1):
            x, y = x0 + (x1 - x0) * i / n, y0 + (y1 - y0) * i / n
            draw.ellipse((x - r, y - r, x + r, y + r), fill=warna)


def gambar_tanda(draw, skala, geser=(0, 0), warna=PUTIH, titik_amber=True):
    garis(draw, ATAP, ATAP_TEBAL, warna, skala, geser)
    garis(draw, K_TEGAK, HURUF_TEBAL, warna, skala, geser)
    garis(draw, K_SIKU, HURUF_TEBAL, warna, skala, geser)
    s = []
    for kurva in S_KURVA:
        s.extend(bezier(*kurva) if not s else bezier(*kurva)[1:])
    garis(draw, s, HURUF_TEBAL, warna, skala, geser)
    if titik_amber:
        (cx, cy), r = TITIK
        cx, cy, r = geser[0] + cx * skala, geser[1] + cy * skala, r * skala
        draw.ellipse((cx - r, cy - r, cx + r, cy + r), fill=AMBER)


def gradasi(ukuran):
    """Gradasi diagonal teal terang (kiri atas) → teal gelap (kanan bawah)."""
    img = Image.new('RGB', (ukuran, ukuran))
    px = img.load()
    for y in range(ukuran):
        for x in range(ukuran):
            t = (x + y) / (2 * (ukuran - 1))
            px[x, y] = tuple(round(a + (b - a) * t) for a, b in zip(TEAL_TERANG, TEAL_GELAP))
    return img


def ikon_penuh(ukuran):
    """Latar gradasi penuh tanpa sudut membulat — iOS/Android memberi topeng sendiri."""
    besar = ukuran * SS
    img = gradasi(besar // 8).resize((besar, besar), Image.BICUBIC).convert('RGBA')
    gambar_tanda(ImageDraw.Draw(img), besar / 64)
    return img.resize((ukuran, ukuran), Image.LANCZOS).convert('RGB')


def ikon_adaptif(ukuran):
    """Tanda putih di zona aman (~62% tengah) di atas latar transparan."""
    besar = ukuran * SS
    img = Image.new('RGBA', (besar, besar), (0, 0, 0, 0))
    skala = besar * 0.62 / 64
    geser = ((besar - 64 * skala) / 2, (besar - 64 * skala) / 2 + besar * 0.01)
    gambar_tanda(ImageDraw.Draw(img), skala, geser)
    return img.resize((ukuran, ukuran), Image.LANCZOS)


def logo_kotak(ukuran):
    """Kotak membulat (rx 15/64) bergradasi + tanda, latar transparan."""
    besar = ukuran * SS
    isi = gradasi(besar // 8).resize((besar, besar), Image.BICUBIC).convert('RGBA')
    topeng = Image.new('L', (besar, besar), 0)
    ImageDraw.Draw(topeng).rounded_rectangle((0, 0, besar - 1, besar - 1), radius=round(besar * 15 / 64), fill=255)
    img = Image.new('RGBA', (besar, besar), (0, 0, 0, 0))
    img.paste(isi, (0, 0), topeng)
    gambar_tanda(ImageDraw.Draw(img), besar / 64)
    return img.resize((ukuran, ukuran), Image.LANCZOS)


def main():
    os.makedirs(OUT, exist_ok=True)
    ikon_penuh(1024).save(os.path.join(OUT, 'app_icon.png'), optimize=True)
    ikon_adaptif(1024).save(os.path.join(OUT, 'app_icon_foreground.png'), optimize=True)
    logo_kotak(512).save(os.path.join(OUT, 'logo_mark.png'), optimize=True)
    ikon_adaptif(768).save(os.path.join(OUT, 'splash_logo.png'), optimize=True)
    print('Selesai:', ', '.join(sorted(os.listdir(OUT))))


if __name__ == '__main__':
    main()
