@props(['icon', 'title', 'text' => null])
<div class="px-6 py-14 text-center">
    <div class="w-12 h-12 rounded-full bg-[#193CB8]/10 flex items-center justify-center mx-auto mb-3">
        <i class="ph {{ $icon }} text-xl text-[#193CB8]" aria-hidden="true"></i>
    </div>
    <p class="font-semibold">{{ $title }}</p>
    @if($text)<p class="text-sm text-black/60 mt-1 max-w-md mx-auto">{{ $text }}</p>@endif
    @if($slot->isNotEmpty())<div class="mt-4 flex flex-wrap justify-center gap-2">{{ $slot }}</div>@endif
</div>
