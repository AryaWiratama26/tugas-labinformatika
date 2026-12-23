@extends('layouts.admin')

@section('title', 'Kelas Lab')

@section('content')
<div class="card">
    <x-admin.master-toolbar route="admin.classes.index" placeholder="Cari nama kelas" add-label="Tambah kelas"
        :add-url="route('admin.classes.create')" :active-count="$activeCount" :hidden-count="$hiddenCount"></x-admin.master-toolbar>

    @if($classes->isEmpty())
        @if(request()->filled('search') || request()->filled('subject_id'))
        <x-admin.empty icon="ph-magnifying-glass" title="Tidak ada kelas yang cocok" text="Coba kata kunci lain, atau hapus filternya." />
        @elseif(request('visibility') === 'hidden')
        <x-admin.empty icon="ph-archive" title="Arsip masih kosong" text="Yang diarsipkan tidak muncul di form mahasiswa, tapi datanya tetap tersimpan." />
        @else
        <x-admin.empty icon="ph-users-three" title="Belum ada kelas" text="Mahasiswa memilih kelasnya di form pengumpulan. Tambahkan minimal satu.">
            <x-admin.button :href="route('admin.classes.create')" icon="ph-plus">Tambah kelas</x-admin.button>
        </x-admin.empty>
        @endif
    @else
    <table class="table-cards">
        <thead>
            <tr>
                <th class="w-10"><input type="checkbox" id="bulkCheckAll" class="w-4 h-4 accent-[#193CB8] cursor-pointer align-middle" aria-label="Pilih semua" title="Pilih semua"></th>
                <th>Kelas</th>
                <th>Tugas masuk</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($classes as $labClass)
            @php $loss = $labClass->submissions_count ? $labClass->submissions_count.' tugas mahasiswa' : ''; @endphp
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="cell-check"><input type="checkbox" class="js-bulk-check w-4 h-4 accent-[#193CB8] cursor-pointer align-middle" value="{{ $labClass->id }}" aria-label="Pilih {{ $labClass->name }}"></td>
                <td>
                    <p class="font-semibold pr-8 md:pr-0">{{ $labClass->name }}</p>

                    @if($labClass->is_hidden && request('visibility') !== 'hidden')
                    <span class="inline-block mt-1.5 px-2 py-0.5 text-xs font-semibold rounded-md bg-black/10 text-black/70">Diarsipkan</span>
                    @endif
                </td>
                <td data-label="Tugas masuk">
                    @if($labClass->submissions_count)
                    <a href="{{ route('admin.submissions.index', ['lab_class_id' => $labClass->id]) }}" class="font-semibold text-[#193CB8] hover:underline">{{ $labClass->submissions_count }} tugas</a>
                    @else<span class="text-black/60">Belum ada</span>@endif
                </td>
                <td class="cell-actions text-right whitespace-nowrap">
                    <div class="flex items-center md:justify-end gap-1.5">
                        <x-admin.button :href="route('admin.classes.edit', $labClass)" variant="soft" class="px-3.5! py-2!">Ubah</x-admin.button>
                        <x-admin.menu :for="$labClass->name">
                            @if($labClass->is_hidden)
                            <x-admin.menu-action :action="route('admin.classes.bulk')" icon="ph-arrow-counter-clockwise" label="Kembalikan dari Arsip" hint="Muncul lagi di form mahasiswa">
                                <input type="hidden" name="action" value="unhide"><input type="hidden" name="ids[]" value="{{ $labClass->id }}">
                            </x-admin.menu-action>
                            @else
                            <x-admin.menu-action :action="route('admin.classes.bulk')" icon="ph-archive" label="Arsipkan" hint="Tidak muncul di form, data tetap aman"
                                data-confirm="Arsipkan {{ $labClass->name }}?" data-confirm-text="Kelas ini hilang dari form mahasiswa sampai dikembalikan. Datanya tetap tersimpan." data-confirm-button="Arsipkan" data-confirm-icon="question">
                                <input type="hidden" name="action" value="hide"><input type="hidden" name="ids[]" value="{{ $labClass->id }}">
                            </x-admin.menu-action>
                            @endif
                            <x-admin.menu-action :action="route('admin.classes.destroy', $labClass)" method="DELETE" danger icon="ph-trash" label="Hapus permanen" :hint="$loss ? 'Ikut menghapus '.$loss : null"
                                data-confirm="Hapus {{ $labClass->name }}?"
                                :data-confirm-text="$loss ? 'Ikut terhapus permanen: '.$loss.'. Kalau hanya ingin menyembunyikannya, pilih Arsipkan.' : 'Belum ada tugas di dalamnya. Data yang dihapus tidak bisa dikembalikan.'"
                                :data-confirm-type="$labClass->submissions_count ? 'HAPUS' : null"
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

<x-admin.bulk-bar :action="route('admin.classes.bulk')" noun="kelas" type-to-delete
    archive-text="Kelas ini hilang dari form mahasiswa sampai dikembalikan. Datanya tetap tersimpan."
    delete-text="Semua tugas mahasiswa di dalamnya ikut terhapus permanen. Kalau hanya ingin menyembunyikannya, pilih Arsipkan." />
@endsection
