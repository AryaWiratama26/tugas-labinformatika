@extends('layouts.admin')

@section('title', 'Mata Kuliah')

@section('content')
<div class="card">
    <x-admin.master-toolbar route="admin.subjects.index" placeholder="Cari nama atau kode" add-label="Tambah mata kuliah"
        :add-url="route('admin.subjects.create')" :active-count="$activeCount" :hidden-count="$hiddenCount"></x-admin.master-toolbar>

    @if($subjects->isEmpty())
        @if(request()->filled('search') || request()->filled('subject_id'))
        <x-admin.empty icon="ph-magnifying-glass" title="Tidak ada mata kuliah yang cocok" text="Coba kata kunci lain, atau hapus filternya." />
        @elseif(request('visibility') === 'hidden')
        <x-admin.empty icon="ph-archive" title="Arsip masih kosong" text="Yang diarsipkan tidak muncul di form mahasiswa, tapi datanya tetap tersimpan." />
        @else
        <x-admin.empty icon="ph-book-open-text" title="Belum ada mata kuliah" text="Mata kuliah adalah pilihan pertama di form mahasiswa. Setelah ini, tambahkan modulnya.">
            <x-admin.button :href="route('admin.subjects.create')" icon="ph-plus">Tambah mata kuliah</x-admin.button>
        </x-admin.empty>
        @endif
    @else
    <table class="table-cards">
        <thead>
            <tr>
                <th class="w-10"><input type="checkbox" id="bulkCheckAll" class="w-4 h-4 accent-[#193CB8] cursor-pointer align-middle" aria-label="Pilih semua" title="Pilih semua"></th>
                <th>Mata kuliah</th>
                <th>Modul</th>
                <th>Tugas masuk</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($subjects as $subject)
            @php $loss = implode(' dan ', array_filter([$subject->modules_count ? $subject->modules_count.' modul' : null, $subject->submissions_count ? $subject->submissions_count.' tugas mahasiswa' : null])); @endphp
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="cell-check"><input type="checkbox" class="js-bulk-check w-4 h-4 accent-[#193CB8] cursor-pointer align-middle" value="{{ $subject->id }}" aria-label="Pilih {{ $subject->name }}"></td>
                <td>
                    <p class="font-semibold pr-8 md:pr-0">{{ $subject->name }}</p>
                    @if($subject->code)<p class="text-xs text-black/60 mt-0.5">{{ $subject->code }}</p>@endif
                    @if($subject->is_hidden && request('visibility') !== 'hidden')
                    <span class="inline-block mt-1.5 px-2 py-0.5 text-xs font-semibold rounded-md bg-black/10 text-black/70">Diarsipkan</span>
                    @endif
                </td>
                <td data-label="Modul">
                    @if($subject->modules_count)
                    <a href="{{ route('admin.modules.index', ['subject_id' => $subject->id]) }}" class="font-semibold text-[#193CB8] hover:underline">{{ $subject->modules_count }} modul</a>
                    @else
                    <a href="{{ route('admin.modules.create', ['subject_id' => $subject->id]) }}" class="font-semibold text-[#193CB8] hover:underline">Tambah modul</a>
                    @endif
                </td>
                <td data-label="Tugas masuk">
                    @if($subject->submissions_count)
                    <a href="{{ route('admin.submissions.index', ['subject_id' => $subject->id]) }}" class="font-semibold text-[#193CB8] hover:underline">{{ $subject->submissions_count }} tugas</a>
                    @else<span class="text-black/60">Belum ada</span>@endif
                </td>
                <td class="cell-actions text-right whitespace-nowrap">
                    <div class="flex items-center md:justify-end gap-1.5">
                        <x-admin.button :href="route('admin.subjects.edit', $subject)" variant="soft" class="px-3.5! py-2!">Ubah</x-admin.button>
                        <x-admin.menu :for="$subject->name">
                            @if($subject->is_hidden)
                            <x-admin.menu-action :action="route('admin.subjects.bulk')" icon="ph-arrow-counter-clockwise" label="Kembalikan dari Arsip" hint="Muncul lagi di form mahasiswa">
                                <input type="hidden" name="action" value="unhide"><input type="hidden" name="ids[]" value="{{ $subject->id }}">
                            </x-admin.menu-action>
                            @else
                            <x-admin.menu-action :action="route('admin.subjects.bulk')" icon="ph-archive" label="Arsipkan" hint="Tidak muncul di form, data tetap aman"
                                data-confirm="Arsipkan {{ $subject->name }}?" data-confirm-text="Mata kuliah dan semua modulnya hilang dari form mahasiswa sampai dikembalikan. Datanya tetap tersimpan." data-confirm-button="Arsipkan" data-confirm-icon="question">
                                <input type="hidden" name="action" value="hide"><input type="hidden" name="ids[]" value="{{ $subject->id }}">
                            </x-admin.menu-action>
                            @endif
                            <x-admin.menu-action :action="route('admin.subjects.destroy', $subject)" method="DELETE" danger icon="ph-trash" label="Hapus permanen" :hint="$loss ? 'Ikut menghapus '.$loss : null"
                                data-confirm="Hapus {{ $subject->name }}?"
                                :data-confirm-text="$loss ? 'Ikut terhapus permanen: '.$loss.'. Kalau hanya ingin menyembunyikannya, pilih Arsipkan.' : 'Belum ada tugas di dalamnya. Data yang dihapus tidak bisa dikembalikan.'"
                                :data-confirm-type="$subject->submissions_count ? 'HAPUS' : null"
                                data-confirm-button="Hapus permanen" />
                        </x-admin.menu>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</div>

<x-admin.bulk-bar :action="route('admin.subjects.bulk')" noun="mata kuliah" type-to-delete
    archive-text="Mata kuliah dan semua modulnya hilang dari form mahasiswa sampai dikembalikan. Datanya tetap tersimpan."
    delete-text="Semua tugas mahasiswa di dalamnya ikut terhapus permanen. Kalau hanya ingin menyembunyikannya, pilih Arsipkan." />
@endsection
