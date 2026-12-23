{{-- Dipakai form tambah dan ubah modul. $module boleh null. --}}
@php
    $currentType = $module?->submission_type ?? 'individual';
    $typeLocked = $module !== null && $module->submissions()->exists();
    $selectedType = $typeLocked ? $currentType : old('submission_type', $currentType);
@endphp
<div data-submission-type>
    <span class="block text-sm font-semibold text-black/80 ml-1 mb-2">Jenis Pengumpulan</span>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        @foreach(['individual' => ['Individu', 'Setiap mahasiswa mengumpulkan sendiri', 'ph-user'], 'group' => ['Kelompok', 'Ketua mengumpulkan untuk semua anggota', 'ph-users-three']] as $value => [$label, $desc, $icon])
        <label class="flex items-start space-x-3 p-4 rounded-2xl border border-black/10 transition-all has-checked:border-[#193CB8] has-checked:bg-[#193CB8]/5 {{ $typeLocked ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer hover:border-[#193CB8]/40' }}">
            <input type="radio" name="submission_type" value="{{ $value }}" {{ $selectedType === $value ? 'checked' : '' }} {{ $typeLocked ? 'disabled' : '' }} class="mt-1 accent-[#193CB8]">
            <span>
                <span class="flex items-center gap-1.5 text-sm font-semibold"><i class="ph {{ $icon }} text-[#193CB8]"></i>{{ $label }}</span>
                <span class="block text-xs text-black/50 mt-0.5">{{ $desc }}</span>
            </span>
        </label>
        @endforeach
    </div>
    @if($typeLocked)
    <p class="text-xs text-black/40 mt-1.5 ml-1">Jenis terkunci karena sudah ada tugas yang masuk.</p>
    @endif
    @error('submission_type') <p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p> @enderror

    <fieldset data-group-size class="mt-4 {{ $selectedType === 'group' ? '' : 'hidden' }}" {{ $selectedType === 'group' ? '' : 'disabled' }}>
        <div class="grid grid-cols-2 gap-3">
            @foreach(['min_members' => ['Jumlah minimal', 2], 'max_members' => ['Jumlah maksimal', 5]] as $field => [$label, $default])
            <div>
                <label for="{{ $field }}" class="block text-xs font-semibold text-black/50 ml-1 mb-1.5">{{ $label }}</label>
                <input type="number" id="{{ $field }}" name="{{ $field }}" min="2" max="{{ \App\Services\GroupService::MAX_SIZE }}" required value="{{ old($field, $module?->$field ?? $default) }}" class="w-full px-4 py-3 rounded-2xl bg-white border border-black/10 focus:border-[#193CB8] focus:outline-none focus:ring-4 focus:ring-[#193CB8]/10 transition-all">
                @error($field) <p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p> @enderror
            </div>
            @endforeach
        </div>
        <p class="text-xs text-black/40 mt-1.5 ml-1">Jumlah orang per kelompok, sudah termasuk ketua.</p>
    </fieldset>
</div>

@push('scripts')
<script>
document.querySelectorAll('[data-submission-type]').forEach(function (root) {
    var size = root.querySelector('[data-group-size]');
    root.addEventListener('change', function (e) {
        if (e.target.name !== 'submission_type') return;
        var isGroup = e.target.value === 'group';
        size.classList.toggle('hidden', !isGroup);
        size.disabled = !isGroup;
    });
});
</script>
@endpush
