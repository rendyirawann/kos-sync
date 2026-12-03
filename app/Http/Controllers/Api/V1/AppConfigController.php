<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PropertyGender;
use App\Support\Brand;
use App\Support\KosSettings;
use App\Support\WhatsApp;
use Illuminate\Http\JsonResponse;

/**
 * Konfigurasi publik untuk aplikasi mobile: identitas, kontak pemilik,
 * instruksi bayar, dan batas durasi sewa.
 */
class AppConfigController extends ApiController
{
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
