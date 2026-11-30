<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * robots.txt dan sitemap.xml dinamis (tanpa rate limit ketat, dicache).
 */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        if (app()->isProduction()) {
            $lines[] = 'Allow: /';

            foreach (config('seo.private_paths') as $path) {
                $lines[] = 'Disallow: ' . $path;
            }
        } else {
            // Lingkungan local/staging tidak boleh terindeks sama sekali.
            $lines[] = 'Disallow: /';
        }

        $lines[] = '';
        $lines[] = 'Sitemap: ' . route('sitemap');

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember('seo.sitemap', (int) config('seo.sitemap_ttl'), function (): string {
            $latest = Property::query()->published()->max('updated_at');

            $urls = [
                ['loc' => route('home'), 'lastmod' => $latest, 'priority' => '1.0', 'changefreq' => 'daily'],
                ['loc' => route('booking.lookup'), 'lastmod' => null, 'priority' => '0.3', 'changefreq' => 'yearly'],
            ];

            Property::query()->published()->ordered()->get(['slug', 'updated_at'])->each(function (Property $property) use (&$urls): void {
                $urls[] = [
                    'loc' => route('kos.show', $property->slug),
                    'lastmod' => $property->updated_at,
                    'priority' => '0.9',
                    'changefreq' => 'daily',
                ];
            });

            return view('frontend.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
