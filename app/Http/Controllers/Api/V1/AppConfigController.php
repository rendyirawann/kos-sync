<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PropertyGender;
use App\Support\Brand;
use App\Support\KosSettings;
use App\Support\WhatsApp;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

/**
 * Konfigurasi publik untuk aplikasi mobile: identitas, kontak pemilik,
 * instruksi bayar, dan batas durasi sewa.
 */
class AppConfigController extends ApiController
{
    #[OA\Get(
        path: '/config',
        operationId: 'getConfig',
        summary: 'Konfigurasi aplikasi',
        tags: ['Publik'],
        responses: [
            new OA\Response(response: 200, description: 'Identitas, kontak, metode & skema bayar, batas durasi sewa', content: new OA\JsonContent(allOf: [new OA\Schema(ref: '#/components/schemas/Envelope'), new OA\Schema(properties: [new OA\Property(property: 'data', properties: [new OA\Property(property: 'app_name', type: 'string', example: 'Kos Sync'), new OA\Property(property: 'tagline', type: 'string'), new OA\Property(property: 'hero_title', type: 'string'), new OA\Property(property: 'hero_subtitle', type: 'string'), new OA\Property(property: 'whatsapp_url', type: 'string', format: 'uri'), new OA\Property(property: 'payment_instructions', type: 'string', nullable: true), new OA\Property(property: 'payment_methods', type: 'array', items: new OA\Items(type: 'string')), new OA\Property(property: 'payment_scheme', type: 'string', description: 'first_month = bulan pertama + deposit; full = seluruh kontrak', example: 'first_month'), new OA\Property(property: 'min_duration_months', type: 'integer', example: 1), new OA\Property(property: 'max_duration_months', type: 'integer', example: 12), new OA\Property(property: 'max_start_days_ahead', type: 'integer', example: 60), new OA\Property(property: 'genders', type: 'array', items: new OA\Items(properties: [new OA\Property(property: 'value', type: 'string'), new OA\Property(property: 'label', type: 'string')], type: 'object')), new OA\Property(property: 'owner_panel_url', type: 'string', format: 'uri')], type: 'object')])])),
            new OA\Response(response: 429, ref: '#/components/responses/TooManyRequests'),
        ],
    )]
    public function __invoke(): JsonResponse
    {
        return $this->ok([
            'app_name' => Brand::get('name'),
            'tagline' => Brand::get('tagline'),
            'hero_title' => KosSettings::get('hero_title'),
            'hero_subtitle' => KosSettings::get('hero_subtitle'),
            'whatsapp_url' => WhatsApp::link(WhatsApp::ownerNumber(), 'Halo, saya ingin bertanya tentang kamar kos.'),
            'payment_instructions' => KosSettings::get('payment_instructions'),
            'payment_methods' => config('kos.payment_methods'),
            'payment_scheme' => KosSettings::get('payment_scheme'),
            'min_duration_months' => (int) KosSettings::get('min_duration_months'),
            'max_duration_months' => (int) KosSettings::get('max_duration_months'),
            'max_start_days_ahead' => (int) config('kos.max_start_days_ahead'),
            'genders' => collect(PropertyGender::options())->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'owner_panel_url' => route('owner.dashboard'),
        ]);
    }
}
