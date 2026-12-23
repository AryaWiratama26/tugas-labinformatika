# API Tugas Lab v1

Base URL: `http://domain-anda/api/v1`
Auth: header `X-API-KEY: <key>` (atau `Authorization: Bearer <key>`).
Semua response JSON. List dipaginasi Laravel (`data`, `links`, `meta`), atur jumlahnya dengan `?per_page=` (bawaan 20, maks 100).

## 1. Dapat Key
- Admin panel: buka **API Keys** → isi nama → **Buat Key** → salin key yang muncul (cuma sekali).
- Atau CLI: `php artisan api:key-generate --name="SIMBA-FT"` → revoke: `php artisan api:key-revoke {id|prefix}` → list: `php artisan api:key-list`.

## 2. Health (tanpa key)
`GET /api/v1/health` → `{ "status": "ok", ... }`

## 3. Endpoints (butuh key)

| Metode | Endpoint | Fungsi |
|---|---|---|
| GET/POST | `/subjects`, `/subjects/{id}` | List/tambah/lihat/ubah/hapus matkul (`?visibility=visible|hidden|all`) |
| PUT/PATCH/DELETE | `/subjects/{id}` | Ubah (termasuk `is_hidden` buat arsip)/hapus matkul |
| GET | `/subjects/{subject}/modules` | Modul per matkul (`?visibility=`) |
| GET/POST | `/modules`, `/modules/{id}` (+PUT/PATCH/DELETE) | CRUD modul (filter `?subject_id=&search=&visibility=`), terima `files[]` dan `remove_files[]` (multipart) |
| DELETE | `/modules/{module}/files/{file}` | Hapus satu lampiran file modul |
| GET/POST | `/classes`, `/classes/{id}` (+PUT/PATCH/DELETE) | CRUD kelas (filter `?search=&visibility=`) |
| GET | `/submissions?search=&subject_id=&module_id=&lab_class_id=&graded=1&visibility=visible` | Siapa ngumpulin + nilai (`visibility`: `visible` default, `hidden`, `all`) |
| POST | `/submissions` | **Upload tugas** (multipart), field `subject_id`, `module_id`, `lab_class_id`, `student_name`, `student_nim`, `assignment_file` (PDF/ZIP/DOCX, maks 20MB) |
| GET | `/submissions/{id}` | Detail + relasi subject/module/labClass |
| PUT/PATCH | `/submissions/{id}` | Update nilai/arsip: `{ "score": 85, "feedback": "...", "is_hidden": false }` |
| POST | `/submissions/bulk` | Bulk: `{ "ids": [1,2], "action": "hide|unhide|delete|grade", "score": 90, "feedback": "..." }` |
| DELETE | `/submissions/{id}` | Hapus data, file Drive dipindah ke Sampah |

`score`: 0–100, boleh desimal. `feedback`: maks 5000 char. Pada bulk `grade`, `feedback` yang kosong tidak mengubah feedback lama.

`deadline`: tanpa offset dianggap WIB (`2026-12-23 23:59`), dengan offset dikonversi otomatis (`2026-12-23T16:59:00Z`).

Menghapus matkul, modul, atau kelas ikut menghapus pengumpulannya. File Drive-nya dipindah ke Sampah.

Upload file modul: tipe PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, ZIP, RAR, PNG/JPG/JPEG/WEBP, TXT. Maks 20MB per file, maks 5 file per request, total maks 50MB.

## 4. Contoh curl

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

# Tambah modul dengan lampiran file
curl -X POST -H "X-API-KEY: $KEY" \
  -F "subject_id=1" \
  -F "name=Modul 1" \
  -F "files[]=@/path/modul-1.pdf" \
  -F "files[]=@/path/latihan.zip" \
  http://localhost:8000/api/v1/modules

# Hapus satu lampiran modul
curl -X DELETE -H "X-API-KEY: $KEY" \
  http://localhost:8000/api/v1/modules/1/files/3
```

## 5. Error
- `401` key hilang/salah/dicabut/kedaluwarsa → `{ "message": "..." }`
- `404` data tidak ada, `422` validasi gagal atau pengumpulan ditolak (arsip, deadline lewat, modul bukan milik matkul), `429` kebanyakan request, `500` gagal upload ke Drive.
- Response `422` dari upload tugas berbentuk `{ "message": "..." }`; validasi field menyertakan `errors`.
