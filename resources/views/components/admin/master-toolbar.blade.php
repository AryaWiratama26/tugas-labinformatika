{{-- Tab Aktif/Arsip, pencarian, dan tombol tambah untuk mata kuliah, modul, dan kelas. --}}
@props(['route', 'placeholder', 'addLabel', 'addUrl', 'activeCount', 'hiddenCount'])
@php
    $visibility = request('visibility', 'visible');
    $keep = request()->except(['visibility', 'page']);
    $tabs = [
        ['label' => 'Aktif', 'url' => route($route, $keep), 'count' => $activeCount, 'active' => $visibility === 'visible'],
        ['label' => 'Arsip', 'url' => route($route, $keep + ['visibility' => 'hidden']), 'count' => $hiddenCount, 'active' => $visibility === 'hidden'],
    ];
@endphp
<div class="p-4 lg:p-5 border-b border-black/5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-admin.tabs :tabs="$tabs" />
        <x-admin.button :href="$addUrl" icon="ph-plus">{{ $addLabel }}</x-admin.button>
    </div>
    <form method="GET" action="{{ route($route) }}" data-auto-submit class="flex flex-wrap gap-2">
        @if($visibility !== 'visible')<input type="hidden" name="visibility" value="{{ $visibility }}">@endif
        <div class="relative flex-1 min-w-[220px]">
            <i class="ph ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-black/50" aria-hidden="true"></i>
            <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" class="field pl-10">
        </div>
        {{ $slot }}
        <x-admin.button type="submit" variant="plain">Cari</x-admin.button>
        @if(request()->filled('search') || request()->filled('subject_id'))
        <x-admin.button :href="route($route, $visibility !== 'visible' ? ['visibility' => $visibility] : [])" variant="plain" icon="ph-x">Hapus filter</x-admin.button>
        @endif
    </form>
</div>
