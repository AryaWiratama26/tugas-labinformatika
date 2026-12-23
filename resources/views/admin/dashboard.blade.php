@extends('layouts.admin')

@section('title', 'Beranda')

@section('content')
<div class="flex flex-col gap-6">
    <div>
        <h2 class="font-display text-2xl font-bold">Halo, {{ auth()->user()->name ?? 'Admin' }}</h2>
        <p class="text-black/60 mt-1">
            {{ now()->translatedFormat('l, d F Y') }} · {{ number_format($totalSubmissions, 0, ',', '.') }} tugas masuk, {{ $totalSubjects }} mata kuliah, {{ $totalClasses }} kelas
        </p>
    </div>

    {{-- Langkah awal, hilang sendiri setelah semuanya terisi --}}
    @php
        $setupSteps = [
            ['label' => 'Tambah mata kuliah', 'desc' => 'Misalnya Basis Data', 'done' => $totalSubjects > 0, 'url' => route('admin.subjects.create')],
            ['label' => 'Tambah modul', 'desc' => 'Tugas beserta tenggatnya', 'done' => $totalModules > 0, 'url' => route('admin.modules.create')],
            ['label' => 'Tambah kelas lab', 'desc' => 'Misalnya 1233D', 'done' => $totalClasses > 0, 'url' => route('admin.classes.create')],
            ['label' => 'Bagikan link form', 'desc' => 'Selesai saat tugas pertama masuk', 'done' => $totalSubmissions > 0, 'url' => '#bagikan'],
        ];
        $setupDone = collect($setupSteps)->where('done', true)->count();
        $currentStep = collect($setupSteps)->search(fn ($step) => ! $step['done']);
    @endphp
    @if($currentStep !== false)
    <section class="card p-5 lg:p-6">
        <div class="flex items-center justify-between gap-3">
            <h3 class="font-display text-lg font-semibold">Siapkan form pengumpulan</h3>
            <span class="text-sm font-semibold text-[#193CB8]">{{ $setupDone }} dari {{ count($setupSteps) }} selesai</span>
        </div>
        <ol class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 mt-4">
            @foreach($setupSteps as $i => $step)
            <li>
                <a href="{{ $step['url'] }}" class="h-full flex items-start gap-3 p-4 rounded-2xl border transition-colors {{ $i === $currentStep ? 'border-[#193CB8] bg-[#193CB8]/5' : 'border-black/10 hover:bg-black/[0.03]' }}">
                    <span class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 text-xs font-bold {{ $step['done'] ? 'bg-green-100 text-green-700' : ($i === $currentStep ? 'bg-[#193CB8] text-white' : 'bg-black/5 text-black/60') }}">
                        @if($step['done'])<i class="ph ph-check text-sm" aria-label="Selesai"></i>@else{{ $i + 1 }}@endif
                    </span>
                    <span>
                        <span class="block font-semibold">{{ $step['label'] }}</span>
                        <span class="block text-xs text-black/60 mt-0.5">{{ $step['desc'] }}</span>
                    </span>
                </a>
            </li>
            @endforeach
        </ol>
    </section>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <div class="xl:col-span-2 flex flex-col gap-6 min-w-0">
            {{-- Yang harus dikerjakan --}}
            <section class="card overflow-hidden">
                <div class="p-5 lg:p-6 flex flex-wrap items-center justify-between gap-3 {{ $ungradedCount > 0 ? 'bg-[#FFDF20]/25' : '' }}">
                    <div class="flex-1 min-w-0 basis-60">
                        <h3 class="font-display text-lg font-semibold">
                            @if($ungradedCount > 0){{ number_format($ungradedCount, 0, ',', '.') }} tugas yang belum dinilai
                            @elseif($totalSubmissions > 0)Semua tugas sudah dinilai
                            @else Belum ada tugas masuk
                            @endif
                        </h3>
                        <p class="text-black/65 mt-0.5">
                            @if($ungradedCount > 0)Setelah satu tugas disimpan, tugas berikutnya langsung terbuka.
                            @elseif($totalSubmissions > 0)Tugas baru akan muncul di sini.
                            @else Bagikan link form ke mahasiswa untuk mulai menerima tugas.
                            @endif
                        </p>
                    </div>
                    @if($ungradedCount > 0)
                    <x-admin.button :href="route('admin.submissions.next')" icon="ph-pencil-simple-line">Mulai menilai</x-admin.button>
                    @endif
                </div>
                @if($modulesToGrade->isNotEmpty())
                <ul class="divide-y divide-black/5">
                    @foreach($modulesToGrade as $module)
                    @php $gradedInModule = $module->current_count - $module->ungraded_count; @endphp
                    <li class="px-5 lg:px-6 py-4 flex flex-wrap items-center gap-x-5 gap-y-3">
                        <div class="flex-1 min-w-0 basis-60">
                            <p class="font-semibold">{{ $module->name }}</p>
                            <p class="text-xs text-black/60 mt-0.5">{{ $module->subject->name ?? '-' }}</p>
                            <div class="flex items-center gap-3 mt-2">
                                <div class="flex-1 max-w-56 h-1.5 rounded-full bg-black/10 overflow-hidden"><div class="h-full bg-green-600" style="width: {{ round($gradedInModule / max(1, $module->current_count) * 100) }}%"></div></div>
                                <span class="text-xs text-black/65">{{ $gradedInModule }} dari {{ $module->current_count }} sudah dinilai</span>
                            </div>
                        </div>
                        <x-admin.button :href="route('admin.submissions.next', ['module_id' => $module->id])" variant="soft">Nilai {{ $module->ungraded_count }} tugas</x-admin.button>
                    </li>
                    @endforeach
                </ul>
                @endif
            </section>

            <section class="card overflow-hidden">
                <div class="px-5 lg:px-6 py-4 border-b border-black/5 flex items-center justify-between gap-3">
                    <h3 class="font-display font-semibold">Baru masuk</h3>
                    @if($totalSubmissions > 0)<a href="{{ route('admin.submissions.index') }}" class="font-semibold text-[#193CB8] hover:underline">Lihat semua</a>@endif
                </div>
                <ul class="divide-y divide-black/5">
                    @forelse($recentSubmissions as $submission)
                    <li class="px-5 lg:px-6 py-3.5 flex items-center gap-4">
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold truncate">{{ $submission->student_name }}@if($submission->isGroup()) <span class="font-normal text-black/60">({{ $submission->group_name }})</span>@endif</p>
                            <p class="text-xs text-black/60 truncate mt-0.5">{{ $submission->module->name ?? '-' }} · {{ $submission->labClass->name ?? '-' }} · {{ $submission->created_at->diffForHumans() }}</p>
                        </div>
                        <a href="{{ route('admin.submissions.edit', $submission) }}" class="font-semibold text-[#193CB8] hover:underline whitespace-nowrap">{{ $submission->score === null ? 'Beri nilai' : 'Nilai '.(float) $submission->score }}</a>
                    </li>
                    @empty
                    <li><x-admin.empty icon="ph-tray" title="Belum ada tugas masuk" text="Tugas yang dikirim mahasiswa akan tampil di sini." /></li>
                    @endforelse
                </ul>
            </section>
        </div>

        <div class="flex flex-col gap-6">
            <section id="bagikan" class="card p-5 lg:p-6 scroll-mt-24">
                <h3 class="font-display font-semibold">Link form untuk mahasiswa</h3>
                <p class="text-black/65 mt-1">Kirim link ini ke grup kelas. Mahasiswa tidak perlu login.</p>
                <p class="mt-3 px-3.5 py-2.5 rounded-xl bg-black/5 font-medium break-all select-all">{{ route('submissions.create') }}</p>
                <div class="flex flex-wrap gap-2 mt-3">
                    <x-admin.button icon="ph-copy" data-copy="{{ route('submissions.create') }}">Salin link</x-admin.button>
                    <x-admin.button :href="route('submissions.create')" variant="plain" icon="ph-arrow-square-out" target="_blank" rel="noopener">Buka</x-admin.button>
                </div>
            </section>

            <section class="card p-5 lg:p-6">
                <h3 class="font-display font-semibold">Tenggat terdekat</h3>
                <ul class="mt-3 space-y-3">
                    @forelse($upcomingModules as $module)
                    <li>
                        <a href="{{ route('admin.modules.edit', $module) }}" class="font-medium hover:underline">{{ $module->name }}</a>
                        <p class="text-xs text-black/60 mt-0.5">{{ $module->subject->name ?? '-' }} · {{ $module->deadline->translatedFormat('l, d M Y, H:i') }}</p>
                    </li>
                    @empty
                    <li class="text-black/60">Tidak ada tenggat dalam waktu dekat.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</div>
@endsection
