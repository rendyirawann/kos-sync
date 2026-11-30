<?php

namespace App\Http\Controllers\Backend\Kos;

use App\Enums\FacilityScope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kos\StoreFacilityRequest;
use App\Http\Requests\Kos\UpdateFacilityRequest;
use App\Models\Facility;
use App\Support\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Master fasilitas (dipakai di form kos dan tipe kamar).
 */
class FacilityController extends Controller
{
    /** Daftar fasilitas + form tambah. */
    public function index(): View
    {
        Gate::authorize('viewAny', Facility::class);

        return view('backend.kos.facilities.index', [
            'facilities' => Facility::query()->withCount(['properties', 'roomTypes'])->ordered()->get(),
            'icons' => Facility::ICONS,
            'scopes' => FacilityScope::options(),
        ]);
    }

    public function store(StoreFacilityRequest $request): RedirectResponse
    {
        $facility = Facility::create($request->validated());
        ActivityRecorder::created('kos', 'Menambah fasilitas ' . $facility->name, $facility->only(['name', 'icon', 'scope']), $facility);

        return redirect()->route('facilities.index')->with('success', 'Fasilitas "' . $facility->name . '" ditambahkan.');
    }

    public function edit(Facility $facility): View
    {
        Gate::authorize('update', $facility);

        return view('backend.kos.facilities.edit', [
            'facility' => $facility,
            'icons' => Facility::ICONS,
            'scopes' => FacilityScope::options(),
        ]);
    }

    public function update(UpdateFacilityRequest $request, Facility $facility): RedirectResponse
    {
        $before = $facility->only(['name', 'icon', 'scope', 'sort_order']);
        $facility->update($request->validated());
        ActivityRecorder::updated('kos', 'Mengubah fasilitas ' . $facility->name, $before, $facility->only(array_keys($before)), $facility);

        return redirect()->route('facilities.index')->with('success', 'Fasilitas diperbarui.');
    }

    public function destroy(Facility $facility): RedirectResponse
    {
        Gate::authorize('delete', $facility);

        $facility->delete();
        ActivityRecorder::deleted('kos', 'Menghapus fasilitas ' . $facility->name, $facility->only(['name', 'icon', 'scope']));

        return redirect()->route('facilities.index')->with('success', 'Fasilitas dihapus.');
    }
}
