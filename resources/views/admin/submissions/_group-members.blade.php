{{-- Form koreksi data kelompok. Isian lama hanya dipakai kalau form ini yang gagal divalidasi. --}}
@php
    $bag = $errors->getBag('members');
    $useOld = $bag->any();
    $rows = $useOld
        ? collect(old('members', []))->filter(fn ($member) => is_array($member))->map(fn ($member, $index) => [
            'name' => $member['name'] ?? '',
            'nim' => $member['nim'] ?? '',
            'errors' => array_merge($bag->get("members.{$index}.name"), $bag->get("members.{$index}.nim")),
        ])->values()
        : $submission->members->where('is_leader', false)->map(fn ($member) => ['name' => $member->name, 'nim' => $member->nim, 'errors' => []])->values();
    $inputClass = 'w-full px-4 py-2.5 text-sm rounded-xl border border-black/10 focus:border-[#193CB8] focus:outline-none focus:ring-4 focus:ring-[#193CB8]/10';
@endphp
<details class="card p-5 lg:p-6" @if($useOld) open @endif>
    <summary class="font-display font-semibold cursor-pointer">Perbaiki data kelompok</summary>
    <p class="text-xs text-black/60 mt-1 mb-4">Perbaiki nama atau NIM yang keliru. Nilai khusus tetap tersimpan selama NIM anggotanya tidak berubah.</p>
    <form method="POST" action="{{ route('admin.submissions.members', [$submission] + $listParams) }}" class="space-y-4">
        @csrf @method('PUT')
        @foreach([
            ['group_name', 'Nama Kelompok', $submission->group_name, 100],
            ['student_name', 'Nama Ketua', $submission->student_name, 255],
            ['student_nim', 'NIM Ketua', $submission->student_nim, 50],
        ] as [$name, $label, $value, $max])
        <div>
            <label for="m-{{ $name }}" class="block text-xs font-semibold text-black/60 mb-1.5 ml-1">{{ $label }}</label>
            <input type="text" id="m-{{ $name }}" name="{{ $name }}" value="{{ $useOld ? old($name) : $value }}" required maxlength="{{ $max }}" class="{{ $inputClass }}">
            @error($name, 'members')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
        </div>
        @endforeach
        <div>
            <span class="block text-xs font-semibold text-black/60 mb-1.5 ml-1">Anggota (selain ketua)</span>
            <div id="member-rows" class="space-y-2"></div>
            @error('members', 'members')<p class="text-red-500 text-xs mt-1 ml-1">{{ $message }}</p>@enderror
            <button type="button" id="member-add" class="mt-2 inline-flex items-center gap-1.5 px-3 py-2 text-sm font-semibold text-[#193CB8] rounded-xl hover:bg-[#193CB8]/10 transition-all cursor-pointer">
                <i class="ph ph-plus"></i>Tambah anggota
            </button>
        </div>
        <button type="submit" class="px-5 py-2.5 bg-[#193CB8] text-white text-sm font-semibold rounded-xl hover:bg-[#FFDF20] hover:text-black transition-all">Simpan data kelompok</button>
    </form>
</details>

@push('scripts')
<script src="{{ asset('js/group-members.js') }}"></script>
<script>
(function () {
    var members = GroupMembers(document.getElementById('member-rows'), {
        addButton: document.getElementById('member-add'),
        inputClass: @json($inputClass),
        labels: { name: 'Nama anggota', nim: 'NIM anggota', remove: 'Hapus anggota' },
    });
    @json($rows).forEach(function (row) { members.add(row); });
    members.setLimits(0, {{ \App\Services\GroupService::MAX_SIZE - 1 }});
})();
</script>
@endpush
