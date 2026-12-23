{{-- Satu tombol di dalam x-admin.menu. Atribut data-confirm* diteruskan ke form. --}}
@props(['action', 'icon', 'label', 'hint' => null, 'method' => 'POST', 'danger' => false])
<form action="{{ $action }}" method="POST" {{ $attributes }}>
    @csrf
    @if($method !== 'POST') @method($method) @endif
    {{ $slot }}
    <button type="submit" class="w-full flex items-start gap-3 px-3 py-2.5 rounded-xl text-left transition-colors cursor-pointer {{ $danger ? 'text-red-600 hover:bg-red-50' : 'text-black/80 hover:bg-black/5' }}">
        <i class="ph {{ $icon }} text-lg mt-px" aria-hidden="true"></i>
        <span>
            <span class="block text-sm font-semibold">{{ $label }}</span>
            @if($hint)<span class="block text-xs mt-0.5 {{ $danger ? 'text-red-600/80' : 'text-black/60' }}">{{ $hint }}</span>@endif
        </span>
    </button>
</form>
