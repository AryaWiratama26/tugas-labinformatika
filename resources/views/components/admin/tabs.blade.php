{{-- Pilihan tampilan daftar. $tabs: [['label', 'url', 'count', 'active'], ...] --}}
@props(['tabs'])
<nav {{ $attributes->class('flex flex-wrap gap-1') }} aria-label="Pilih tampilan daftar">
    @foreach($tabs as $tab)
    <a href="{{ $tab['url'] }}" @if($tab['active']) aria-current="page" @endif
       class="flex items-center gap-2 px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl text-sm font-semibold whitespace-nowrap transition-colors {{ $tab['active'] ? 'bg-[#193CB8] text-white' : 'text-black/65 hover:bg-black/5' }}">
        {{ $tab['label'] }}
        <span class="text-xs px-1.5 py-0.5 rounded-md {{ $tab['active'] ? 'bg-white/20' : 'bg-black/5' }}">{{ number_format($tab['count'], 0, ',', '.') }}</span>
    </a>
    @endforeach
</nav>
