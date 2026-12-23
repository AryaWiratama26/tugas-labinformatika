@extends('layouts.admin')

@section('title', 'Tugas Masuk')

@section('content')
@php
    $sorts = \App\Http\Controllers\Admin\SubmissionController::sorts();
    $perPages = \App\Http\Controllers\Admin\SubmissionController::perPages();
    $filterKeys = ['search', 'subject_id', 'module_id', 'lab_class_id', 'type'];
    $tabState = \Illuminate\Support\Arr::only($listParams, ['graded', 'visibility']);
    $hasFilter = count(array_intersect(array_keys($listParams), $filterKeys)) > 0;
    $moreCount = (isset($listParams['type']) ? 1 : 0) + (($listParams['sort'] ?? 'latest') !== 'latest' ? 1 : 0) + ((int) ($listParams['per_page'] ?? 20) !== 20 ? 1 : 0);
    $tabLinks = array_map(fn ($tab) => $tab + ['url' => route('admin.submissions.index', $tab['params'])], $tabs);
    $ungradedTab = collect($tabs)->firstWhere('label', 'Belum dinilai');
@endphp
<div class="card">
    <div class="p-4 lg:p-5 border-b border-black/5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-admin.tabs :tabs="$tabLinks" class="max-w-full" />
            <div class="flex flex-wrap gap-2">
                <x-admin.button :href="route('admin.submissions.export', $listParams)" variant="plain" icon="ph-download-simple" title="Bisa dibuka di Excel. Isinya mengikuti filter yang sedang aktif.">Unduh rekap (CSV)</x-admin.button>
                @if($ungradedTab['count'] > 0)
                <x-admin.button :href="route('admin.submissions.next', \Illuminate\Support\Arr::except($listParams, ['graded', 'visibility', 'page']))" icon="ph-pencil-simple-line">Mulai menilai</x-admin.button>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('admin.submissions.index') }}" id="filterForm" data-auto-submit class="space-y-3">
            @foreach($tabState as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <div class="grid grid-cols-2 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,.8fr)_auto] gap-2">
                <div class="relative col-span-2 xl:col-span-1">
                    <i class="ph ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-black/50" aria-hidden="true"></i>
                    <input id="f-search" type="search" name="search" value="{{ ($listParams['search'] ?? null) }}" placeholder="Cari nama atau NIM" aria-label="Cari nama atau NIM" class="field pl-10">
                </div>
                <select id="f-subject" name="subject_id" aria-label="Mata kuliah" class="field cursor-pointer">
                    <option value="">Semua mata kuliah</option>
                    @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}" @selected(($listParams['subject_id'] ?? null) == $subject->id)>{{ $subject->name }}</option>
                    @endforeach
                </select>
                <select id="f-module" name="module_id" aria-label="Modul" class="field cursor-pointer">
                    <option value="">Semua modul</option>
                    @foreach($modules as $mod)
                    <option value="{{ $mod->id }}" data-subject="{{ $mod->subject_id }}" @selected(($listParams['module_id'] ?? null) == $mod->id)>{{ $mod->subject->name ?? '' }} · {{ $mod->name }}</option>
                    @endforeach
                </select>
                <select id="f-class" name="lab_class_id" aria-label="Kelas" class="field cursor-pointer">
                    <option value="">Semua kelas</option>
                    @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(($listParams['lab_class_id'] ?? null) == $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
                <x-admin.button type="submit" variant="plain">Cari</x-admin.button>
            </div>
            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                <details @if($moreCount) open @endif class="group">
                    <summary class="cursor-pointer font-semibold text-[#193CB8] py-1">Urutkan dan pilihan lain</summary>
                    <div class="flex flex-wrap gap-3 pt-2">
                        <label class="block"><span class="field-label">Urutkan</span>
                            <select name="sort" class="field cursor-pointer">
                                @foreach($sorts as $key => $label)<option value="{{ $key }}" @selected(($listParams['sort'] ?? 'latest') === $key)>{{ $label }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block"><span class="field-label">Jenis tugas</span>
                            <select name="type" class="field cursor-pointer">
                                <option value="">Individu dan kelompok</option>
                                <option value="individual" @selected(($listParams['type'] ?? null) === 'individual')>Individu saja</option>
                                <option value="group" @selected(($listParams['type'] ?? null) === 'group')>Kelompok saja</option>
                            </select>
                        </label>
                        <label class="block"><span class="field-label">Baris per halaman</span>
                            <select name="per_page" class="field cursor-pointer">
                                @foreach($perPages as $n)<option value="{{ $n }}" @selected((int) ($listParams['per_page'] ?? 20) === $n)>{{ $n }}</option>@endforeach
                            </select>
                        </label>
                    </div>
                </details>
                @if($hasFilter)
                <a href="{{ route('admin.submissions.index', $tabState) }}" class="inline-flex items-center gap-1.5 py-1 font-semibold text-black/70 hover:underline"><i class="ph ph-x" aria-hidden="true"></i>Hapus semua filter</a>
                @endif
            </div>
        </form>
    </div>

    @if($submissions->isEmpty())
        @if($hasFilter)
        <x-admin.empty icon="ph-magnifying-glass" title="Tidak ada tugas yang cocok" text="Coba kata kunci lain, atau hapus filternya.">
            <x-admin.button :href="route('admin.submissions.index', $tabState)" variant="soft">Hapus semua filter</x-admin.button>
        </x-admin.empty>
        @elseif(($listParams['graded'] ?? null) === '0')
        <x-admin.empty icon="ph-check-circle" title="Semua tugas sudah dinilai" text="Tugas baru yang belum dinilai akan muncul di sini." />
        @elseif(($listParams['graded'] ?? null) === '1')
        <x-admin.empty icon="ph-pencil-simple-line" title="Belum ada tugas yang dinilai" text="Tugas yang sudah diberi nilai akan muncul di sini." />
        @elseif(($listParams['visibility'] ?? null) === 'hidden')
        <x-admin.empty icon="ph-archive" title="Arsip masih kosong" text="Tugas yang sudah selesai bisa diarsipkan supaya daftar utama tetap rapi. Datanya tidak hilang." />
        @else
        <x-admin.empty icon="ph-tray" title="Belum ada tugas masuk" text="Bagikan link form ke mahasiswa untuk mulai menerima tugas.">
            <x-admin.button icon="ph-copy" data-copy="{{ route('submissions.create') }}">Salin link form</x-admin.button>
        </x-admin.empty>
        @endif
    @else
    <table class="table-cards">
        <thead>
            <tr>
                <th class="w-10"><input type="checkbox" id="bulkCheckAll" class="w-4 h-4 accent-[#193CB8] cursor-pointer align-middle" aria-label="Pilih semua di halaman ini" title="Pilih semua di halaman ini"></th>
                <th>Mahasiswa</th>
                <th>Tugas</th>
                <th>Nilai</th>
                <th class="hidden xl:table-cell">Dikirim</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($submissions as $submission)
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="cell-check"><input type="checkbox" class="js-bulk-check w-4 h-4 accent-[#193CB8] cursor-pointer align-middle" value="{{ $submission->id }}" aria-label="Pilih {{ $submission->student_name }}"></td>
                <td>
                    <p class="font-semibold pr-8 md:pr-0">{{ $submission->student_name }}</p>
                    <p class="text-xs text-black/60 mt-0.5">{{ $submission->student_nim }}</p>
                    @if($submission->isGroup())
                    <details class="mt-1.5 text-xs">
                        <summary class="cursor-pointer font-semibold text-[#193CB8] hover:underline">{{ $submission->group_name }} · {{ $submission->members->count() }} orang</summary>
                        <ul class="mt-1.5 space-y-1 text-black/70">
                            @foreach($submission->members as $member)
                            <li>
                                {{ $member->name }} <span class="text-black/60">{{ $member->nim }}</span>
                                @if($member->is_leader)<span class="text-black/60">(ketua)</span>@endif
                                @if($member->score !== null)<span class="font-semibold text-green-700">nilai {{ (float) $member->score }}</span>@endif
                            </li>
                            @endforeach
                        </ul>
                    </details>
                    @unless($submission->isLatestRevision())
                    <span class="inline-block mt-1.5 px-2 py-0.5 text-xs font-semibold rounded-md bg-orange-100 text-orange-800" title="Kelompok ini sudah mengirim versi yang lebih baru">Revisi lama</span>
                    @endunless
                    @endif
                    @if($submission->is_hidden && ($listParams['visibility'] ?? null) !== 'hidden')
                    <span class="inline-block mt-1.5 px-2 py-0.5 text-xs font-semibold rounded-md bg-black/10 text-black/70">Diarsipkan</span>
                    @endif
                </td>
                <td>
                    <p class="font-medium">{{ $submission->module->name ?? '-' }}</p>
                    <p class="text-xs text-black/60 mt-0.5">{{ $submission->subject->name ?? '-' }} · Kelas {{ $submission->labClass->name ?? '-' }}</p>
                    <p class="text-xs text-black/60 mt-0.5 xl:hidden">{{ $submission->created_at->translatedFormat('d M Y, H:i') }}</p>
                </td>
                <td>
                    @if($submission->score !== null)
                    <span class="px-2.5 py-1 text-sm font-bold rounded-lg bg-green-100 text-green-800">{{ (float) $submission->score }}</span>
                    @else
                    <span class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-[#FFDF20]/40 text-black/75 whitespace-nowrap">Belum dinilai</span>
                    @endif
                </td>
                <td class="hidden xl:table-cell text-xs text-black/65 whitespace-nowrap">{{ $submission->created_at->translatedFormat('d M Y, H:i') }}</td>
                <td class="cell-actions text-right whitespace-nowrap">
                    <div class="flex items-center md:justify-end gap-1.5">
                        @if($submission->preview_url)
                        <a href="{{ $submission->preview_url }}" target="_blank" rel="noopener" class="md:hidden xl:inline-block px-3 py-2 rounded-xl text-sm font-semibold text-black/70 hover:bg-black/5 transition-colors">Lihat file</a>
                        @endif
                        <x-admin.button :href="route('admin.submissions.edit', [$submission] + $listParams)" :variant="$submission->score === null ? 'primary' : 'soft'" class="px-3.5! py-2!">{{ $submission->score === null ? 'Beri nilai' : 'Ubah nilai' }}</x-admin.button>
                        <x-admin.menu :for="$submission->student_name">
                            <x-admin.menu-action :action="route('admin.submissions.bulk')"
                                :icon="$submission->is_hidden ? 'ph-arrow-counter-clockwise' : 'ph-archive'"
                                :label="$submission->is_hidden ? 'Kembalikan dari Arsip' : 'Arsipkan'"
                                :hint="$submission->is_hidden ? null : 'Disembunyikan dari daftar, data tetap aman'">
                                <input type="hidden" name="action" value="{{ $submission->is_hidden ? 'unhide' : 'hide' }}">
                                <input type="hidden" name="ids[]" value="{{ $submission->id }}">
                            </x-admin.menu-action>
                            <x-admin.menu-action :action="route('admin.submissions.destroy', $submission)" method="DELETE" danger icon="ph-trash"
                                label="Hapus permanen" hint="Data dan nilainya tidak bisa dikembalikan"
                                data-confirm="Hapus tugas {{ $submission->student_name }}?"
                                data-confirm-text="{{ $submission->module->name ?? 'Tugas ini' }}: data dan nilainya terhapus permanen. File di Google Drive dipindah ke Sampah."
                                data-confirm-button="Hapus permanen" />
                        </x-admin.menu>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @if($submissions->hasPages())
    <div class="p-4 lg:p-5 border-t border-black/5">{{ $submissions->links() }}</div>
    @endif
    @endif
</div>

<x-admin.bulk-bar :action="route('admin.submissions.bulk')" noun="tugas" :fields="['score', 'feedback']"
    delete-text="Data dan nilainya terhapus permanen. File di Google Drive dipindah ke Sampah.">
    <button type="button" data-bulk-grade class="px-3.5 py-2 text-sm font-semibold rounded-xl bg-[#FFDF20] text-black hover:brightness-95 transition-all">Beri nilai yang sama</button>
    <button type="button" data-bulk-export data-export-url="{{ route('admin.submissions.export') }}" class="px-3.5 py-2 text-sm font-semibold rounded-xl bg-white/15 hover:bg-white/25 transition-colors">Unduh rekap</button>
</x-admin.bulk-bar>
@endsection

@push('scripts')
<script>
(function () {
    var subjectSel = document.getElementById('f-subject');
    var moduleSel = document.getElementById('f-module');

    // Hanya tampilkan modul milik mata kuliah yang dipilih
    function filterModules() {
        Array.prototype.forEach.call(moduleSel.querySelectorAll('option[data-subject]'), function (option) {
            var match = !subjectSel.value || option.getAttribute('data-subject') === subjectSel.value;
            option.hidden = option.disabled = !match;
            if (!match && option.selected) moduleSel.value = '';
        });
    }
    filterModules();
    subjectSel.addEventListener('change', filterModules);

    var gradeBtn = document.querySelector('[data-bulk-grade]');
    var bulkForm = document.getElementById('bulkForm');
    if (gradeBtn && bulkForm) {
        gradeBtn.addEventListener('click', function () {
            var n = document.querySelectorAll('.js-bulk-check:checked').length;
            if (!n) return;
            if (typeof Swal === 'undefined') {
                var s = window.prompt('Nilai (0-100) untuk ' + n + ' tugas:');
                if (s === null) return;
                bulkForm.querySelector('input[name="action"]').value = 'grade';
                bulkForm.querySelector('input[name="score"]').value = s;
                bulkForm.submit();
                return;
            }
            Swal.fire({
                title: 'Nilai ' + n + ' tugas',
                html: '<input id="sw-score" type="number" min="0" max="100" step="0.01" placeholder="Nilai (0-100)" class="swal2-input">' +
                      '<textarea id="sw-feedback" placeholder="Feedback (kosongkan untuk mempertahankan yang lama)" class="swal2-textarea"></textarea>',
                showCancelButton: true,
                confirmButtonColor: '#193CB8',
                confirmButtonText: 'Simpan nilai',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                focusConfirm: false,
                preConfirm: function () {
                    var score = document.getElementById('sw-score').value;
                    if (score === '' || isNaN(score) || score < 0 || score > 100) {
                        Swal.showValidationMessage('Isi nilai 0 sampai 100 dulu.');
                        return false;
                    }
                    return {
                        score: score,
                        feedback: document.getElementById('sw-feedback').value
                    };
                }
            }).then(function (result) {
                if (!result.isConfirmed) return;
                bulkForm.querySelector('input[name="action"]').value = 'grade';
                bulkForm.querySelector('input[name="score"]').value = result.value.score;
                bulkForm.querySelector('input[name="feedback"]').value = result.value.feedback;
                bulkForm.submit();
            });
        });
    }
})();
</script>
@endpush
