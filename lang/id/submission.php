<?php

return [
    'page_title' => 'Pengumpulan Tugas Praktikum',
    'university' => 'Universitas Pelita Bangsa',
    'heading' => 'Pengumpulan',
    'heading_highlight' => 'Tugas Praktikum.',
    'description' => 'Unggah file tugas Anda dengan aman. Pastikan data yang dimasukkan sesuai dengan identitas praktikan yang terdaftar.',
    'accessed_by' => 'Diakses oleh ratusan praktikan.',

    // Success / Error
    'success_title' => 'Berhasil!',
    'error_title' => 'Gagal',

    // Form labels
    'label_name' => 'Nama Lengkap',
    'label_nim' => 'NIM',
    'label_subject' => 'Mata Kuliah',
    'label_module' => 'Modul',
    'label_class' => 'Kelas',
    'label_file' => 'File Tugas',

    // Placeholders
    'placeholder_name' => 'John Doe',
    'placeholder_nim' => '312010...',
    'placeholder_subject' => 'Pilih Mata Kuliah...',
    'placeholder_module' => 'Pilih Modul...',
    'placeholder_class' => 'Pilih Kelas...',

    // Module description
    'task_info' => 'Keterangan Tugas',
    'file_upload' => 'File Tugas',

    // Upload zone
    'upload_click' => 'Klik untuk memilih file',
    'upload_max' => 'Maks. 20MB (PDF, ZIP, DOCX)',
    'file_ready' => 'Siap dikirim',
    'file_replace' => 'Ganti',

    // File errors
    'file_required' => 'File tugas wajib diunggah.',
    'file_max' => 'Ukuran file maksimal adalah 20MB.',
    'file_type' => 'Format file harus PDF, ZIP, atau DOCX. Untuk format lain, kompres dulu menjadi ZIP.',
    'too_many' => 'Terlalu banyak pengiriman dalam waktu singkat. Tunggu satu menit, lalu coba lagi.',

    // Tugas kelompok
    'label_leader_name' => 'Nama Lengkap Ketua',
    'label_leader_nim' => 'NIM Ketua',
    'group_title' => 'Data Kelompok',
    'group_hint' => 'Tugas ini dikumpulkan satu kali oleh ketua, :min sampai :max orang termasuk ketua. Untuk revisi, kirim ulang dengan ketua yang sama.',
    'label_group_name' => 'Nama Kelompok',
    'placeholder_group_name' => 'cth: Kelompok 3',
    'member' => 'Anggota',
    'member_name' => 'Nama anggota',
    'member_nim' => 'NIM anggota',
    'member_add' => 'Tambah anggota',
    'member_remove' => 'Hapus anggota',
    'group_badge' => '(Kelompok)',
    'group_name_required' => 'Nama kelompok wajib diisi.',
    'group_size' => 'Jumlah anggota harus :min sampai :max orang termasuk ketua, saat ini :count.',
    'group_size_range' => 'Jumlah maksimal tidak boleh lebih kecil dari jumlah minimal.',
    'group_nim_duplicate' => 'NIM :nim ditulis lebih dari sekali.',
    'group_nim_taken' => 'NIM :nim sudah terdaftar di kelompok lain untuk modul ini. Kalau ini revisi, kirim lewat ketua yang sama. Kalau keliru, hubungi admin lab.',
    'group_nim_unknown' => 'NIM :nim bukan anggota kelompok ini.',
    'group_not_allowed' => 'Ini tugas individu, jadi data kelompok tidak bisa diisi.',
    'type_locked' => 'Jenis pengumpulan tidak bisa diubah karena sudah ada tugas yang masuk.',

    // Submit button
    'submit' => 'Kirim Tugas Sekarang',

    // Overlay
    'uploading_title' => 'Mengunggah Tugas...',
    'uploading_subtitle' => 'Sedang mengirim file ke Google Drive, mohon tunggu dan jangan tutup halaman ini.',
    'uploading_progress' => 'Memproses...',

    // JS module strings
    'loading_modules' => 'Memuat modul...',
    'no_modules' => 'Belum ada modul',
    'failed_modules' => 'Gagal memuat modul',
    'select_module' => 'Pilih Modul...',
    'module_closed' => '(Ditutup)',
    'module_deadline' => 'Deadline:',
    'module_expired_msg' => '⛔ Tenggat waktu telah berakhir! Modul ini sudah ditutup.',
    'module_img_alt' => 'Gambar Tugas',
    'module_files' => 'File Modul',

    // Upload stages
    'stage_validating' => 'Memvalidasi data...',
    'stage_uploading' => 'Mengunggah ke Google Drive...',
    'stage_saving' => 'Menyimpan ke database...',
    'stage_almost' => 'Hampir selesai...',
];
