@extends('layouts.admin')

@section('title', 'Modul & Tenggat')

@section('content')
<div class="card">
    <x-admin.master-toolbar route="admin.modules.index" placeholder="Cari nama atau instruksi" add-label="Tambah modul"
        :add-url="route('admin.modules.create')" :active-count="$activeCount" :hidden-count="$hiddenCount">
        <select name="subject_id" aria-label="Mata kuliah" class="field cursor-pointer sm:w-56">
            <option value="">Semua mata kuliah</option>
            @foreach($subjects as $subject)<option value="{{ $subject->id }}" @selected(request('subject_id') == $subject->id)>{{ $subject->name }}</option>@endforeach
        </select>
    </x-admin.master-toolbar>

    @if($modules->isEmpty())
        @if(request()->filled('search') || request()->filled('subject_id'))
        <x-admin.empty icon="ph-magnifying-glass" title="Tidak ada modul yang cocok" text="Coba kata kunci lain, atau hapus filternya." />
        @elseif(request('visibility') === 'hidden')
        <x-admin.empty icon="ph-archive" title="Arsip masih kosong" text="Yang diarsipkan tidak muncul di form mahasiswa, tapi datanya tetap tersimpan." />
        @else
        <x-admin.empty icon="ph-files" title="Belum ada modul" text="Modul adalah tugas yang dikumpulkan mahasiswa, lengkap dengan instruksi dan tenggatnya.">
            <x-admin.button :href="route('admin.modules.create')" icon="ph-plus">Tambah modul</x-admin.button>
        </x-admin.empty>
        @endif
    @else
    <table class="table-cards">
        <thead>
            <tr>
                <th class="w-10"><input type="checkbox" id="bulkCheckAll" class="w-4 h-4 accent-[#193CB8] cursor-pointer align-middle" aria-label="Pilih semua" title="Pilih semua"></th>
                <th>Modul</th>
                <th>Tenggat</th>
                <th>Tugas masuk</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($modules as $module)
            @php $loss = $module->submissions_count ? $module->submissions_count.' tugas mahasiswa' : ''; @endphp
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="cell-check"><input type="checkbox" class="js-bulk-check w-4 h-4 accent-[#193CB8] cursor-pointer align-middle" value="{{ $module->id }}" aria-label="Pilih {{ $module->name }}"></td>
                <td>
                    <p class="font-semibold pr-8 md:pr-0">{{ $module->name }}</p>
                    <p class="text-xs text-black/60 mt-0.5">{{ $module->subject->name ?? '-' }}</p>
                    @if($module->isGroup())
                    <span class="inline-block mt-1.5 px-2 py-0.5 text-xs font-semibold rounded-md bg-[#193CB8]/10 text-[#193CB8]">Kelompok · {{ $module->min_members === $module->max_members ? $module->min_members : $module->min_members.'–'.$module->max_members }} orang</span>
                    @endif
                    @if($module->is_hidden && request('visibility') !== 'hidden')
                    <span class="inline-block mt-1.5 px-2 py-0.5 text-xs font-semibold rounded-md bg-black/10 text-black/70">Diarsipkan</span>
                    @endif
                </td>
                <td data-label="Tenggat">
                    @if($module->deadline)
                    <span class="{{ $module->is_expired ? 'font-semibold text-red-700' : '' }}">{{ $module->is_expired ? 'Sudah ditutup' : $module->deadline->diffForHumans() }}</span>
                    <span class="md:block text-xs text-black/60 md:mt-0.5">{{ $module->deadline->translatedFormat('d M Y, H:i') }}</span>
                    @else<span class="text-black/60">Tanpa tenggat</span>@endif
                </td>
                <td data-label="Tugas masuk">
                    @if($module->submissions_count)
                    <a href="{{ route('admin.submissions.index', ['module_id' => $module->id]) }}" class="font-semibold text-[#193CB8] hover:underline">{{ $module->submissions_count }} tugas</a>
                    @if($module->ungraded_count)<span class="md:block text-xs text-black/65 md:mt-0.5">{{ $module->ungraded_count }} belum dinilai</span>@endif
                    @else<span class="text-black/60">Belum ada</span>@endif
                </td>
                <td class="cell-actions text-right whitespace-nowrap">
                    <div class="flex items-center md:justify-end gap-1.5">
                        <x-admin.button :href="route('admin.modules.edit', $module)" variant="soft" class="px-3.5! py-2!">Ubah</x-admin.button>
                        <x-admin.menu :for="$module->name">
                            @if($module->is_hidden)
                            <x-admin.menu-action :action="route('admin.modules.bulk')" icon="ph-arrow-counter-clockwise" label="Kembalikan dari Arsip" hint="Muncul lagi di form mahasiswa">
                                <input type="hidden" name="action" value="unhide"><input type="hidden" name="ids[]" value="{{ $module->id }}">
                            </x-admin.menu-action>
                            @else
                            <x-admin.menu-action :action="route('admin.modules.bulk')" icon="ph-archive" label="Arsipkan" hint="Tidak muncul di form, data tetap aman"
                                data-confirm="Arsipkan {{ $module->name }}?" data-confirm-text="Modul ini hilang dari form mahasiswa sampai dikembalikan. Datanya tetap tersimpan." data-confirm-button="Arsipkan" data-confirm-icon="question">
                                <input type="hidden" name="action" value="hide"><input type="hidden" name="ids[]" value="{{ $module->id }}">
                            </x-admin.menu-action>
                            @endif
                            <x-admin.menu-action :action="route('admin.modules.destroy', $module)" method="DELETE" danger icon="ph-trash" label="Hapus permanen" :hint="$loss ? 'Ikut menghapus '.$loss : null"
                                data-confirm="Hapus {{ $module->name }}?"
                                :data-confirm-text="$loss ? 'Ikut terhapus permanen: '.$loss.'. Kalau hanya ingin menyembunyikannya, pilih Arsipkan.' : 'Belum ada tugas di dalamnya. Data yang dihapus tidak bisa dikembalikan.'"
                                :data-confirm-type="$module->submissions_count ? 'HAPUS' : null"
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

<x-admin.bulk-bar :action="route('admin.modules.bulk')" noun="modul" type-to-delete
    archive-text="Modul ini hilang dari form mahasiswa sampai dikembalikan. Datanya tetap tersimpan."
    delete-text="Semua tugas mahasiswa di dalamnya ikut terhapus permanen. Kalau hanya ingin menyembunyikannya, pilih Arsipkan." />
@endsection
