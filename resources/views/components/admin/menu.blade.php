{{-- Aksi yang jarang dipakai. Posisi panel diatur admin.js supaya tidak terpotong tabel. --}}
@props(['for'])
<details data-menu class="inline-block text-left">
    <summary aria-label="Aksi lain untuk {{ $for }}" class="list-none [&::-webkit-details-marker]:hidden cursor-pointer inline-flex items-center gap-1 px-3 py-2 rounded-xl text-sm font-semibold text-black/65 hover:bg-black/5 transition-colors">
        Lainnya <i class="ph ph-caret-down text-xs"></i>
    </summary>
    <div data-menu-panel class="fixed z-40 w-60 p-1.5 bg-white rounded-2xl border border-black/10 shadow-xl whitespace-normal">
        {{ $slot }}
    </div>
</details>
