@extends('layouts.admin')

@section('title', 'Panduan')

@section('content')
@php
    $steps = [
        ['Tambah mata kuliah', 'Mata kuliah adalah pilihan pertama yang dilihat mahasiswa di form.', 'Mata Kuliah', route('admin.subjects.index')],
        ['Tambah modul dan tenggatnya', 'Satu modul berarti satu tugas. Pilih Individu atau Kelompok. Setelah tenggat lewat, form menolak kiriman untuk modul itu.', 'Modul & Tenggat', route('admin.modules.index')],
        ['Tambah kelas lab', 'Mahasiswa memilih kelasnya sendiri saat mengumpulkan.', 'Kelas Lab', route('admin.classes.index')],
        ['Bagikan link form', 'Salin link di Beranda lalu kirim ke grup kelas. Mahasiswa tidak perlu login.', 'Beranda', route('admin.dashboard')],
        ['Nilai tugas yang masuk', 'Pilih "Mulai menilai", isi nilai, lalu "Simpan & lanjut". Tugas berikutnya langsung terbuka.', 'Tugas Masuk', route('admin.submissions.index')],
        ['Unduh rekap nilai', 'Di Tugas Masuk, pilih filter yang dibutuhkan, lalu "Unduh rekap (CSV)". File ini bisa dibuka di Excel.', 'Tugas Masuk', route('admin.submissions.index')],
    ];
    $questions = [
        ['Apa bedanya Arsipkan dan Hapus?', 'Arsipkan hanya menyembunyikan, dan bisa dikembalikan kapan saja dari tab Arsip. Hapus membuang datanya permanen. File di Google Drive dipindah ke Sampah.'],
        ['Kenapa mata kuliah atau modul tidak muncul di form mahasiswa?', 'Biasanya karena sedang diarsipkan. Buka tab Arsip, lalu pilih Lainnya dan Kembalikan dari Arsip.'],
        ['Mahasiswa salah kirim file. Bagaimana?', 'Minta mahasiswa mengirim ulang selama tenggat belum lewat. Untuk tugas kelompok, kiriman terbaru dari ketua yang sama otomatis dipakai dan yang sebelumnya ditandai Revisi lama. Untuk tugas individu, kedua kiriman tetap tampil, jadi arsipkan yang salah.'],
        ['Nilai anggota kelompok bisa berbeda?', 'Bisa. Di halaman nilai, buka "Bedakan nilai anggota" dan isi hanya untuk yang berbeda.'],
        ['Ada NIM atau nama anggota yang salah.', 'Buka halaman nilai tugas itu, lalu pilih "Perbaiki data kelompok".'],
        ['Bagaimana memberi nilai yang sama ke banyak tugas?', 'Di Tugas Masuk, centang tugasnya, lalu pilih "Beri nilai yang sama" di bagian bawah layar.'],
        ['Bagaimana memperpanjang tenggat?', 'Buka Modul & Tenggat, pilih Ubah, lalu ganti tanggalnya. Form langsung terbuka lagi untuk modul itu.'],
    ];
@endphp
<div class="max-w-3xl flex flex-col gap-8">
    <section>
        <h3 class="font-display text-lg font-semibold">Dari awal sampai nilai jadi</h3>
        <ol class="card mt-3 divide-y divide-black/5">
            @foreach($steps as $i => [$title, $text, $linkLabel, $url])
            <li class="flex gap-4 p-5">
                <span class="w-7 h-7 rounded-full bg-[#193CB8] text-white text-xs font-bold flex items-center justify-center flex-shrink-0">{{ $i + 1 }}</span>
                <div>
                    <p class="font-semibold">{{ $title }}</p>
                    <p class="text-black/65 mt-0.5 leading-relaxed">{{ $text }}</p>
                    <a href="{{ $url }}" class="inline-block mt-1.5 font-semibold text-[#193CB8] hover:underline">Buka {{ $linkLabel }}</a>
                </div>
            </li>
            @endforeach
        </ol>
    </section>
    <section>
        <h3 class="font-display text-lg font-semibold">Yang sering ditanyakan</h3>
        <div class="card mt-3 divide-y divide-black/5">
            @foreach($questions as [$question, $answer])
            <details class="p-5">
                <summary class="font-semibold cursor-pointer">{{ $question }}</summary>
                <p class="text-black/65 mt-2 leading-relaxed">{{ $answer }}</p>
            </details>
            @endforeach
        </div>
    </section>
</div>
@endsection
