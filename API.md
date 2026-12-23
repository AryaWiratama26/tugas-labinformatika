# API Tugas Lab v1

Base URL: `http://domain-anda/api/v1`
Auth: header `X-API-KEY: <key>` (atau `Authorization: Bearer <key>`).
Semua respons JSON, termasuk error. List dipaginasi Laravel (`data`, `links`, `meta`), atur jumlahnya dengan `?per_page=` (bawaan 20, maks 100).

## 1. Dapat Key
- Admin panel: buka **API Key** → isi nama → **Buat Key** → salin key yang muncul (cuma sekali).
- Atau CLI: `php artisan api:key-generate --name="SIMBA-FT"` → revoke: `php artisan api:key-revoke {id|prefix}` → list: `php artisan api:key-list`.

## 2. Health (tanpa key)
`GET /api/v1/health` → `{ "status": "ok", ... }`

## 3. Endpoints (butuh key)

Ringkasan operasi:

| Data | Tambah | Lihat | Ubah | Hapus |
|---|---|---|---|---|
| Matkul `/subjects` | ya | ya | ya | ya |
| Modul `/modules` | ya | ya | ya | ya, juga per lampiran |
| Kelas `/classes` | ya | ya | ya | ya |
| Pengumpulan `/submissions` | ya | ya | nilai, feedback, arsip, dan data kelompok | ya |

Nama, NIM, dan file pada pengumpulan individu tidak bisa diubah lewat API. Hapus lalu kirim ulang.

Kolom `Ubah` bisa `PUT` atau `PATCH`, dan cukup kirim field yang berubah. Tambah berhasil membalas `201`, sisanya `200`.

| Metode | Endpoint | Fungsi |
|---|---|---|
| GET | `/subjects` | Daftar matkul (`?visibility=visible`, `hidden`, atau `all`) |
| POST | `/subjects` | Tambah: `name` (wajib), `code`, `is_hidden` |
| GET, PUT/PATCH, DELETE | `/subjects/{id}` | Lihat, ubah, hapus satu matkul |
| GET | `/subjects/{id}/modules` | Modul per matkul (`?visibility=`) |
| GET | `/modules` | Daftar modul (`?subject_id=&search=&visibility=`) |
| POST | `/modules` | Tambah: `subject_id` dan `name` (wajib), `description`, `deadline`, `is_hidden`, `submission_type`, `min_members`, `max_members`, `files[]` |
| GET, PUT/PATCH, DELETE | `/modules/{id}` | Lihat, ubah, hapus satu modul. Saat mengubah, `remove_files[]` berisi ID lampiran yang dihapus |
| DELETE | `/modules/{id}/files/{file}` | Hapus satu lampiran modul |
| GET | `/classes` | Daftar kelas (`?search=&visibility=`) |
| POST | `/classes` | Tambah: `name` (wajib), `is_hidden` |
| GET, PUT/PATCH, DELETE | `/classes/{id}` | Lihat, ubah, hapus satu kelas |
| GET | `/submissions` | Daftar pengumpulan dan nilainya, lihat filter di bawah |
| POST | `/submissions` | **Upload tugas** (multipart): `subject_id`, `module_id`, `lab_class_id`, `student_name`, `student_nim`, `assignment_file` (PDF/ZIP/DOCX, maks 20MB). Tugas kelompok: tambah `group_name` dan `members[]` |
| GET | `/submissions/{id}` | Detail beserta matkul, modul, dan kelasnya |
| PUT/PATCH | `/submissions/{id}` | Ubah nilai atau arsip: `{ "score": 85, "feedback": "...", "is_hidden": false }` |
| PUT | `/submissions/{id}/members` | Perbaiki data kelompok: `{ "group_name", "student_name", "student_nim", "members": [{ "name", "nim" }] }` |
| POST | `/submissions/bulk` | Aksi massal: `{ "ids": [1,2], "action": "grade", "score": 90, "feedback": "..." }`. `action`: `hide`, `unhide`, `delete`, atau `grade` |
| DELETE | `/submissions/{id}` | Hapus data, file Drive dipindah ke Sampah |

Filter `GET /submissions`, bisa digabung:

| Parameter | Isi |
|---|---|
| `search` | Sebagian nama atau NIM, termasuk anggota dan nama kelompok |
| `nim` | NIM persis, sebagai pengumpul atau anggota |
| `subject_id`, `module_id`, `lab_class_id` | ID data terkait |
| `graded` | `1` sudah dinilai, `0` belum. Revisi lama kelompok ikut tampil, cek `group.is_latest` |
| `type` | `individual` atau `group` |
| `visibility` | `visible` (bawaan), `hidden`, atau `all` |

**Mengubah modul sambil mengirim file:** pakai `POST` dengan field `_method=PUT`. PHP tidak membaca isi multipart pada `PUT`, jadi permintaannya berhasil tapi tidak ada yang berubah.

`score`: 0–100, boleh desimal. `feedback`: maks 5000 char. Pada bulk `grade`, `feedback` yang kosong tidak mengubah feedback lama.

`deadline`: tanpa offset dianggap WIB (`2026-12-23 23:59`), dengan offset dikonversi otomatis (`2026-12-23T16:59:00Z`).

Menghapus matkul, modul, atau kelas ikut menghapus pengumpulannya. File Drive-nya dipindah ke Sampah.

Upload file modul: tipe PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, ZIP, RAR, PNG/JPG/JPEG/WEBP, TXT. Maks 20MB per file, maks 5 file per request, total maks 50MB.

## 4. Tugas Kelompok

Atur di modul: `submission_type` = `individual` (bawaan) atau `group`, dengan `min_members` dan `max_members` (2 sampai 20, termasuk ketua, bawaan 2 dan 5). Jenisnya terkunci setelah ada tugas masuk.

**Mengirim.** `student_name` dan `student_nim` adalah ketua, `members[]` berisi anggota selain ketua. Kiriman berikutnya dari ketua yang sama dihitung sebagai revisi, dan anggotanya boleh berubah.

**Respons.** Setiap submission punya `type` dan `group` (`null` untuk tugas individu):

```json
{
  "type": "group",
  "score": 85,
  "group": {
    "name": "Kelompok 3",
    "is_latest": true,
    "members": [
      { "name": "Budi", "nim": "312010001", "is_leader": true, "score": null, "final_score": 85 },
      { "name": "Sari", "nim": "312010002", "is_leader": false, "score": 70, "final_score": 70 }
    ]
  }
}
```

- `is_latest`: `false` kalau kelompoknya sudah mengirim revisi yang lebih baru. Pakai yang `true` untuk rekap.
- `score` anggota: nilai khusus, `null` berarti ikut nilai kelompok. `final_score` adalah nilai yang berlaku.

**Menilai.** `PUT /submissions/{id}` menerima `members` berisi `nim` dan `score`. Anggota yang tidak disebut tidak berubah, `score: null` menghapus nilai khusus. Bulk `grade` hanya mengubah nilai kelompok.

**Memperbaiki anggota.** `PUT /submissions/{id}/members` mengganti seluruh daftar anggota, jadi kirim semuanya. `members` wajib ada, field lain opsional. Batas `min_members` dan `max_members` tidak berlaku di sini, supaya NIM yang keliru bisa langsung dikeluarkan.

**Ditolak dengan `422`** (lihat `errors`): jumlah anggota tidak sesuai, NIM ditulis dua kali, NIM sudah ada di kelompok lain pada modul yang sama, atau data kelompok dikirim ke modul individu.

## 5. Contoh curl

```bash
KEY="tl_xxx..."

# List submission + filter
curl -H "X-API-KEY: $KEY" "http://localhost:8000/api/v1/submissions?graded=0&per_page=20"

# Beri nilai
curl -X PUT -H "X-API-KEY: $KEY" -H "Content-Type: application/json" \
  -d '{"score": 90, "feedback": "Bagus, rapikan format laporan."}' \
  http://localhost:8000/api/v1/submissions/1

# Arsipkan yang sudah selesai (toggle)
curl -X PUT -H "X-API-KEY: $KEY" -H "Content-Type: application/json" \
  -d '{"is_hidden": true}' \
  http://localhost:8000/api/v1/submissions/1

# Bulk sembunyikan + bulk nilai
curl -X POST -H "X-API-KEY: $KEY" -H "Content-Type: application/json" \
  -d '{"ids": [1,2,3], "action": "hide"}' \
  http://localhost:8000/api/v1/submissions/bulk

# Tambah matkul
curl -X POST -H "X-API-KEY: $KEY" -H "Content-Type: application/json" \
  -d '{"name": "Pemrograman Web", "code": "IF201"}' \
  http://localhost:8000/api/v1/subjects

# Upload tugas (multipart)
curl -X POST -H "X-API-KEY: $KEY" \
  -F "subject_id=1" \
  -F "module_id=1" \
  -F "lab_class_id=1" \
  -F "student_name=Budi" \
  -F "student_nim=312010001" \
  -F "assignment_file=@/path/tugas.zip" \
  http://localhost:8000/api/v1/submissions

# Upload tugas kelompok
curl -X POST -H "X-API-KEY: $KEY" \
  -F "subject_id=1" -F "module_id=5" -F "lab_class_id=2" \
  -F "student_name=Budi" -F "student_nim=312010001" \
  -F "group_name=Kelompok 3" \
  -F "members[0][name]=Sari" -F "members[0][nim]=312010002" \
  -F "assignment_file=@/path/tugas.zip" \
  http://localhost:8000/api/v1/submissions

# Nilai kelompok, satu anggota dibedakan
curl -X PUT -H "X-API-KEY: $KEY" -H "Content-Type: application/json" \
  -d '{"score": 85, "members": [{"nim": "312010002", "score": 70}]}' \
  http://localhost:8000/api/v1/submissions/1

# Tambah modul dengan lampiran file
curl -X POST -H "X-API-KEY: $KEY" \
  -F "subject_id=1" \
  -F "name=Modul 1" \
  -F "files[]=@/path/modul-1.pdf" \
  -F "files[]=@/path/latihan.zip" \
  http://localhost:8000/api/v1/modules

# Ubah modul sambil menambah lampiran (POST + _method=PUT)
curl -X POST -H "X-API-KEY: $KEY" \
  -F "_method=PUT" \
  -F "name=Modul 1 (revisi)" \
  -F "files[]=@/path/tambahan.pdf" \
  http://localhost:8000/api/v1/modules/1

# Hapus satu lampiran modul
curl -X DELETE -H "X-API-KEY: $KEY" \
  http://localhost:8000/api/v1/modules/1/files/3
```

## 6. Error
- `401` key hilang/salah/dicabut/kedaluwarsa → `{ "message": "..." }`
- `404` data tidak ada, `422` validasi gagal atau pengumpulan ditolak (arsip, deadline lewat, modul bukan milik matkul), `429` kebanyakan request, `500` gagal upload ke Drive.
- Response `422` dari upload tugas berbentuk `{ "message": "..." }`; validasi field menyertakan `errors`.
