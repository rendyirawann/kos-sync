<?php

namespace App\Http\Controllers\Backend\Kos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kos\UpdateKosSettingsRequest;
use App\Support\ActivityRecorder;
use App\Support\KosSettings;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pengaturan bisnis kos: nomor WA pemilik, email notifikasi, instruksi bayar, dsb.
 */
class KosSettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('kos.manage');

        return view('backend.kos.settings', ['settings' => KosSettings::all()]);
    }

    public function update(UpdateKosSettingsRequest $request): RedirectResponse
    {
        $before = KosSettings::all();
        $data = $request->validated();
        $data['whatsapp'] = WhatsApp::normalize($data['whatsapp']);

        KosSettings::save($data);
        ActivityRecorder::updated('pengaturan', 'Mengubah pengaturan kos', $before, KosSettings::all());

        return redirect()->route('kos-settings.edit')->with('success', 'Pengaturan kos disimpan.');
    }
}
