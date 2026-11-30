<?php

namespace App\Http\Requests\Kos;

use App\Enums\FacilityScope;
use App\Models\Facility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah fasilitas.
 */
class StoreFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Facility::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['sort_order' => (int) $this->input('sort_order', 0)]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('facilities', 'name')->ignore($this->route('facility'))],
            'icon' => ['required', 'string', Rule::in(array_keys(Facility::ICONS))],
            'scope' => ['required', Rule::enum(FacilityScope::class)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama fasilitas',
            'icon' => 'ikon',
            'scope' => 'jenis fasilitas',
            'sort_order' => 'urutan',
        ];
    }
}
