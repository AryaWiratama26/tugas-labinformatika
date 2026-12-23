@props(['href' => null, 'variant' => 'primary', 'icon' => null])
@php
    $classes = 'inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold whitespace-nowrap transition-colors cursor-pointer '.match ($variant) {
        'primary' => 'bg-[#193CB8] text-white hover:bg-[#142f92]',
        'soft' => 'bg-[#193CB8]/10 text-[#193CB8] hover:bg-[#193CB8]/20',
        default => 'bg-white text-black/75 border border-black/15 hover:bg-black/5',
    };
@endphp
@if($href)
<a href="{{ $href }}" {{ $attributes->class($classes) }}>@if($icon)<i class="ph {{ $icon }} text-base" aria-hidden="true"></i>@endif{{ $slot }}</a>
@else
<button {{ $attributes->merge(['type' => 'button'])->class($classes) }}>@if($icon)<i class="ph {{ $icon }} text-base" aria-hidden="true"></i>@endif{{ $slot }}</button>
@endif
