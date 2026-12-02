@props(['images'])
{{-- Galeri foto yang sudah diunggah: jadikan sampul / hapus. --}}
@if ($images->isNotEmpty())
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($images as $image)
            <figure class="group relative overflow-hidden rounded-xl border border-slate-200/80">
                <img src="{{ $image->url }}" alt="{{ $image->caption ?: 'Foto ' . ($loop->index + 1) }}" class="aspect-[4/3] w-full object-cover" loading="lazy" width="320" height="240" />
                @if ($loop->first)
                    <span class="absolute left-2 top-2 rounded-md bg-brand-600 px-2 py-0.5 text-[10px] font-bold text-white">Sampul</span>
                @endif
                <figcaption class="flex gap-1.5 p-2">
                    @unless ($loop->first)
                        <button type="submit" form="img-cover-{{ $image->id }}" class="btn-light flex-1 !px-2 !py-1 !text-[11px]">Jadikan sampul</button>
                    @endunless
                    <button type="submit" form="img-del-{{ $image->id }}" class="btn-danger !px-2 !py-1 !text-[11px]" aria-label="Hapus foto"><i data-lucide="trash-2" class="size-3.5"></i></button>
                </figcaption>
            </figure>
        @endforeach
    </div>
    @push('scripts')
        @foreach ($images as $image)
            <form id="img-cover-{{ $image->id }}" method="POST" action="{{ route('images.cover', $image) }}" class="hidden">@csrf @method('PATCH')</form>
            <form id="img-del-{{ $image->id }}" method="POST" action="{{ route('images.destroy', $image) }}" class="hidden" onsubmit="return confirm('Hapus foto ini?')">@csrf @method('DELETE')</form>
        @endforeach
    @endpush
@else
    <p class="text-xs text-slate-500">Belum ada foto. Kartu kos akan memakai ilustrasi sampai foto diunggah.</p>
@endif
