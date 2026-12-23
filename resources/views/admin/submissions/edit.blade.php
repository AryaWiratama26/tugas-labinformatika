@extends('layouts.admin')

@section('title', $submission->score === null ? 'Beri Nilai' : 'Ubah Nilai')
@section('breadcrumb_last', 'Nilai')

@section('content')
@php $isGroup = $submission->isGroup(); @endphp
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <a href="{{ route('admin.submissions.index', $listParams) }}" class="inline-flex items-center gap-2 font-semibold text-[#193CB8] hover:underline"><i class="ph ph-arrow-left" aria-hidden="true"></i>Kembali ke daftar</a>
    <p class="text-black/65">
        @if($remaining > 0){{ $remaining }} tugas lain belum dinilai
        @else Tidak ada tugas lain yang perlu dinilai
        @endif
    </p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_380px] gap-6 items-start">
    {{-- File tugas. Di layar kecil cukup tombol buka, pratinjaunya terlalu sempit untuk dibaca. --}}
    <section class="card overflow-hidden lg:sticky lg:top-24">
        <div class="p-4 lg:px-5 flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0 flex-1 basis-40">
                <h3 class="font-display font-semibold">File tugas</h3>
                <p class="text-xs text-black/60 mt-0.5 break-all">{{ $submission->file_name }}</p>
            </div>
            @if($submission->preview_url)
            <x-admin.button :href="$submission->preview_url" variant="plain" icon="ph-arrow-square-out" target="_blank" rel="noopener">Buka di tab baru</x-admin.button>
            @endif
        </div>
        @if($submission->preview_url)
        <iframe src="{{ $submission->preview_url }}" title="Pratinjau file tugas {{ $submission->student_name }}" loading="lazy" allow="fullscreen" class="hidden lg:block w-full h-[calc(100vh-15.5rem)] min-h-96 bg-black/5 border-y border-black/5"></iframe>
        <p class="hidden lg:block px-5 py-3 text-xs text-black/60">File tidak tampil? Pilih "Buka di tab baru" dan masuk dengan akun Google yang punya akses ke Drive lab.</p>
        @else
        <p class="px-5 pb-5 text-black/60">Link file tidak tersedia.</p>
        @endif
    </section>

    <div class="flex flex-col gap-6 min-w-0">
        <section class="card p-5 lg:p-6">
            <p class="font-display text-xl font-semibold">{{ $isGroup ? $submission->group_name : $submission->student_name }}</p>
            <p class="text-black/65 mt-0.5">{{ $isGroup ? 'Ketua: '.$submission->student_name.', ' : 'NIM ' }}{{ $submission->student_nim }}</p>
            <p class="text-xs text-black/60 mt-2">{{ $submission->module->name ?? '-' }} · {{ $submission->subject->name ?? '-' }} · Kelas {{ $submission->labClass->name ?? '-' }}</p>
            <p class="text-xs text-black/60 mt-0.5">Dikirim {{ $submission->created_at->translatedFormat('l, d M Y, H:i') }}</p>
            @if($isGroup && ! $submission->isLatestRevision())
            <p class="mt-3 px-4 py-3 rounded-xl bg-orange-50 border border-orange-200 text-orange-800">Ini revisi lama. Kelompok ini sudah mengirim versi yang lebih baru.</p>
            @endif

            <form method="POST" action="{{ route('admin.submissions.update', [$submission] + $listParams) }}" class="mt-5 pt-5 border-t border-black/5 space-y-5">
                @csrf @method('PUT')
                <div>
                    <label for="score" class="field-label">{{ $isGroup ? 'Nilai kelompok' : 'Nilai' }} <span class="font-normal text-black/60">(0 sampai 100)</span></label>
                    <input type="number" id="score" name="score" min="0" max="100" step="0.01" inputmode="decimal" value="{{ old('score', $submission->score !== null ? (float) $submission->score : '') }}" @if($submission->score === null && ! $errors->getBag('members')->any()) autofocus @endif class="field text-2xl! font-bold">
                    @error('score')<p class="text-red-600 text-xs mt-1.5">{{ $message }}</p>@enderror
                </div>
                @if($isGroup)
                @php $hasMemberScore = $submission->members->contains(fn ($member) => $member->score !== null) || $errors->has('member_scores.*'); @endphp
                <details @if($hasMemberScore) open @endif>
                    <summary class="cursor-pointer font-semibold text-[#193CB8]">Bedakan nilai anggota</summary>
                    <p class="text-xs text-black/60 mt-2">Kosongkan kalau nilainya sama dengan nilai kelompok.</p>
                    <div class="mt-2 divide-y divide-black/5">
                        @foreach($submission->members as $member)
                        <label class="flex items-center gap-3 py-2.5">
                            <span class="flex-1 min-w-0">
                                <span class="block font-medium truncate">{{ $member->name }}@if($member->is_leader) <span class="text-black/60">(ketua)</span>@endif</span>
                                <span class="block text-xs text-black/60">{{ $member->nim }}</span>
                                @error('member_scores.'.$member->id)<span class="block text-red-600 text-xs mt-1">{{ $message }}</span>@enderror
                            </span>
                            <span class="w-28 flex-shrink-0"><input type="number" name="member_scores[{{ $member->id }}]" min="0" max="100" step="0.01" inputmode="decimal" value="{{ old('member_scores.'.$member->id, $member->score !== null ? (float) $member->score : '') }}" placeholder="Sama" class="field"></span>
                        </label>
                        @endforeach
                    </div>
                </details>
                @endif
                <div>
                    <label for="feedback" class="field-label">Catatan <span class="font-normal text-black/60">(boleh dikosongkan)</span></label>
                    <textarea id="feedback" name="feedback" rows="4" class="field">{{ old('feedback', $submission->feedback) }}</textarea>
                    @error('feedback')<p class="text-red-600 text-xs mt-1.5">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="is_hidden" value="1" @checked(old('is_hidden', $submission->is_hidden)) class="w-4 h-4 accent-[#193CB8] cursor-pointer">
                    <span>Pindahkan ke Arsip setelah disimpan</span>
                </label>
                <div class="flex flex-col gap-2">
                    @if($nextId)
                    <x-admin.button type="submit" name="next" value="1" icon="ph-arrow-right">Simpan &amp; lanjut ke berikutnya</x-admin.button>
                    <div class="grid grid-cols-2 gap-2">
                        <x-admin.button type="submit" variant="plain">Simpan saja</x-admin.button>
                        <x-admin.button :href="route('admin.submissions.edit', [$nextId] + $listParams)" variant="plain">Lewati</x-admin.button>
                    </div>
                    @else
                    <x-admin.button type="submit">Simpan nilai</x-admin.button>
                    @endif
                </div>
            </form>
        </section>

        @if($isGroup)
            @include('admin.submissions._group-members')
        @endif
    </div>
</div>
@endsection
