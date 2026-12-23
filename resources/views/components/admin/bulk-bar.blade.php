{{-- Muncul saat ada baris dicentang. Aksi khusus halaman diisi lewat slot. --}}
@props(['action', 'noun', 'archiveText' => null, 'deleteText', 'typeToDelete' => false, 'fields' => []])
<div data-bulk-bar data-bulk-form="#bulkForm" class="hidden fixed bottom-4 left-4 right-4 sm:left-1/2 sm:right-auto sm:-translate-x-1/2 z-40 bg-black text-white rounded-2xl shadow-2xl px-4 py-3 flex flex-wrap items-center gap-2">
    <span class="text-sm font-semibold mr-1"><span data-bulk-count>0</span> {{ $noun }} dipilih</span>
    {{ $slot }}
    @if(request('visibility') === 'hidden')
    <button type="button" data-bulk-go="unhide" class="px-3.5 py-2 text-sm font-semibold rounded-xl bg-white/15 hover:bg-white/25 transition-colors">Kembalikan dari Arsip</button>
    @else
    <button type="button" data-bulk-go="hide"
            @if($archiveText) data-confirm-title="Arsipkan {n} {{ $noun }}?" data-confirm-text="{{ $archiveText }}" data-confirm-button="Arsipkan" data-confirm-icon="question" @endif
            class="px-3.5 py-2 text-sm font-semibold rounded-xl bg-white/15 hover:bg-white/25 transition-colors">Arsipkan</button>
    @endif
    <button type="button" data-bulk-go="delete" data-confirm-title="Hapus {n} {{ $noun }}?" data-confirm-text="{{ $deleteText }}" data-confirm-button="Hapus permanen"
            @if($typeToDelete) data-confirm-type="HAPUS" @endif
            class="px-3.5 py-2 text-sm font-semibold rounded-xl bg-red-600 hover:bg-red-700 transition-colors">Hapus</button>
    <button type="button" data-bulk-clear class="ml-auto px-3 py-2 text-sm rounded-xl hover:bg-white/15 transition-colors">Batal pilih</button>
</div>
<form id="bulkForm" method="POST" action="{{ $action }}" class="hidden">
    @csrf
    <input type="hidden" name="action" value="">
    @foreach($fields as $field)<input type="hidden" name="{{ $field }}" value="">@endforeach
    <span data-bulk-ids></span>
</form>
