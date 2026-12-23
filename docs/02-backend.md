# 02. Backend Documentation

Laravel 12 (PHP 8.2+) — API-only, no Blade views.

## Directory Structure

```
backend/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       └── FormTemplateSeedCommand.php   # artisan form:seed
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── AuthController.php           # Login, register, logout, me
│   │   │   ├── BeritaAcaraController.php    # User CRUD
│   │   │   ├── AdminBeritaAcaraController.php    # Admin BA management
│   │   │   ├── AdminController.php          # Admin BA/assign/payment/sample/users
│   │   │   ├── VerificationController.php   # Verifikasi Penyelia & Manager Teknis
│   │   │   ├── AdminPaymentController.php   # Admin payment confirm
│   │   │   ├── AdminSampleController.php    # Admin sample management
│   │   │   ├── AdminUserController.php      # Admin user management
│   │   │   ├── AnalystController.php        # Analyst operations
│   │   │   ├── CertificateController.php    # Certificate download
│   │   │   ├── FormTemplateController.php   # Form template CRUD + syncFields
│   │   │   ├── PaymentController.php        # User payment + discount
│   │   │   ├── PermissionController.php     # Permission list
│   │   │   ├── PublicFormController.php     # Public template access
│   │   │   └── RoleController.php           # Role CRUD + permissions
│   │   └── Middleware/
│   │       ├── ApiTokenMiddleware.php        # Auth + role check + superadmin bypass
│   │       └── EnsureUserVerified.php       # is_verified check
│   ├── Models/
│   │   ├── User.php
│   │   ├── BeritaAcara.php
│   │   ├── BeritaAcaraRevision.php
│   │   ├── Payment.php
│   │   ├── Sample.php
│   │   ├── Certificate.php
│   │   ├── Pengujian.php
│   │   ├── Role.php
│   │   ├── Permission.php
│   │   ├── FormTemplate.php
│   │   └── FormField.php
│   └── Providers/
│       ├── AppServiceProvider.php
│       └── RouteServiceProvider.php
├── bootstrap/
│   └── app.php                            # Route config, middleware stack
├── config/
│   ├── app.php, auth.php, cors.php, database.php, etc.
├── database/
│   ├── migrations/                        # 12 migration files
│   ├── seeders/
│   │   ├── DatabaseSeeder.php
│   │   ├── SuperAdminSeeder.php           # superadmin role + account
│   │   └── PermissionsSeeder.php          # 27 permissions
│   └── form_templates/
│       ├── 0001_form_berita_acara.json
│       └── 0002_form_rekap_analis.json
├── routes/
│   └── api.php                            # All API routes
├── storage/app/                           # File uploads (akses, payment proof)
└── .env                                   # DB_HOST=127.0.0.1, DB_DATABASE=db_lab_terpadu
```

## Tech Stack

| Package | Version | Purpose |
|---|---|---|
| PHP | 8.2+ | Language |
| Laravel | 12.x | Framework |
| MySQL | - | Database (via XAMPP) |
| php artisan serve | - | Dev server (port 8000) |

> **Tidak ada Sanctum/Passport** — autentikasi pakai custom `api_token` column + `ApiTokenMiddleware`.

## Routing (`routes/api.php`)

### Middleware Stack

```php
// bootstrap/app.php
'api' => [
    \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class, // unused, just in stack
    'apirottle:10,1',
],
```

### Public Routes (no auth)

| Method | URI | Controller | Purpose |
|---|---|---|---|
| POST | `api/auth/login` | AuthController@login | Login, returns token |
| POST | `api/auth/register` | AuthController@register | Register new user |
| GET | `api/roles` | PublicController@roles | List non-system roles |
| GET | `api/form-templates/{id}` | PublicFormController@show | Public form data |

### User Routes (`auth:sanctum` + `verified`)

| Method | URI | Controller | Purpose |
|---|---|---|---|
| GET | `api/auth/me` | AuthController@me | Current user |
| POST | `api/auth/logout` | AuthController@logout | Logout |
| GET | `api/user/berita-acara` | BeritaAcaraController@index | User's BA list |
| GET | `api/user/berita-acara/{id}` | BeritaAcaraController@show | BA detail |
| POST | `api/user/berita-acara` | BeritaAcaraController@store | Create BA |
| POST | `api/user/berita-acara/{id}` | BeritaAcaraController@update | Update BA (_method=PUT) |
| POST | `api/user/berita-acara/{id}/sample-submission` | BeritaAcaraController@markSampleSubmitted | Tandai sampel sudah diserahkan (permission `penyerahan_sample`, siapa saja yang punya permission) |
| GET | `api/user/payments` | PaymentController@index | User's payments |
| GET | `api/user/payments/{id}` | PaymentController@show | Payment detail |
| POST | `api/user/payments` | PaymentController@store | Create payment |
| POST | `api/user/payments/{id}/upload-proof` | PaymentController@uploadProof | Upload proof |
| POST | `api/user/payments/{id}/discount` | PaymentController@requestDiscount | Request discount |
| GET | `api/user/certificates/{id}/download` | CertificateController@download | Download cert |

### Admin Routes (role: admin|superadmin)

| Method | URI | Controller | Purpose |
|---|---|---|---|
| GET | `api/admin/berita-acara` | AdminController@beritaAcaraIndex | All BA |
| GET | `api/admin/berita-acara/{id}` | AdminController@beritaAcaraShow | BA detail |
| PUT | `api/admin/berita-acara/{id}` | AdminController@updateBeritaAcara | Admin edit data BA (field legacy/form_data, multipart `_method=PUT`) |
| PUT | `api/admin/berita-acara/{id}/status` | AdminController@updateStatus | Admin verifikasi: pending/admin_revisi/revision → admin_verified/revision/rejected (approve wajib `nomor_agenda`) |
| PUT | `api/admin/berita-acara/{id}/nomor-agenda` | AdminController@updateNomorAgenda | Simpan nomor agenda tanpa ubah status |
| GET | `api/admin/berita-acara/check-nomor-agenda` | AdminController@checkNomorAgenda | Cek ketersediaan nomor agenda (`nomor`, opsional `ignore_id`) |
| PUT | `api/admin/berita-acara/{id}/assign-analyst` | AdminBeritaAcaraController@assignAnalyst | Assign analyst |
| PUT | `api/admin/berita-acara/{id}/assign-penyelia` | AdminController@assignPenyelia | Assign penyelia (`penyelia_ids`, role `penyelia`) |
| GET | `api/admin/analysts` | AdminController@getAnalysts | Daftar analis |
| GET | `api/admin/penyelia` | AdminController@getPenyelias | Daftar penyelia (role `penyelia`) |
| GET | `api/admin/manager-teknis` | AdminController@getManagerTeknis | Daftar manager teknis (role `manager_teknis`) |
| GET | `api/admin/payments` | AdminPaymentController@index | All payments |
| PUT | `api/admin/payments/{id}/confirm` | AdminPaymentController@confirm | Confirm payment |
| GET | `api/admin/samples` | AdminSampleController@index | All samples |
| PUT | `api/admin/samples/{id}/mark-taken` | AdminSampleController@markTaken | Mark sample taken |
| POST | `api/admin/certificates/{beritaAcaraId}/upload` | CertificateController@upload | Upload sertifikat (permission `certificate_upload`; BA completed + pembayaran approved) |
| DELETE | `api/admin/certificates/{beritaAcaraId}` | CertificateController@remove | Hapus sertifikat |
| GET | `api/admin/users` | AdminUserController@index | All users |
| PUT | `api/admin/users/{id}/verify` | AdminUserController@verify | Verify/revoke |
| GET | `api/admin/export/database` | ExportController@database | Export seluruh data (Excel .xlsx multi-sheet: Pesanan, Pengguna, Pembayaran, Sampel, Aktivitas) — permission `berita_acara_riwayat_semua` + `user_view` |
| GET | `api/admin/export/pesanan` | ExportController@pesanan | Export daftar pesanan (CSV, delimiter `;`, BOM UTF-8) — permission `berita_acara_riwayat_semua` |

### Penyelia Routes (permission: `berita_acara_verify`)

| Method | URI | Controller | Purpose |
|---|---|---|---|
| GET | `api/penyelia/berita-acara` | VerificationController@penyeliaIndex | BA status `admin_verified`/`admin_revisi`/`penyelia_verified` yang di-assign |
| GET | `api/penyelia/berita-acara/{id}` | VerificationController@penyeliaShow | Detail BA |
| PUT | `api/penyelia/berita-acara/{id}/status` | VerificationController@penyeliaVerify | admin_verified → penyelia_verified/admin_revisi (tolak & perlu perbaikan sama-sama kembali ke admin) |

### Penugasan Manager Teknis (oleh Analis)

| Method | URI | Controller | Purpose |
|---|---|---|---|
| GET | `api/analyst/manager-teknis` | AnalystController@listManagerTeknis | Daftar manager teknis (permission `hasil_pengujian_rekap`) |
| PUT | `api/analyst/berita-acara/{id}/rekap-analis` | AnalystController@storeRekapAnalis | Simpan rekap; `manager_teknis_ids` wajib jika belum ada yang ditugaskan |

### Manager Teknis Routes (permission: `hasil_pengujian_rekap`)

| Method | URI | Controller | Purpose |
|---|---|---|---|
| GET | `api/manager-teknis/berita-acara` | VerificationController@managerIndex | BA status `rekap_ready` yang di-assign |
| GET | `api/manager-teknis/berita-acara/{id}` | VerificationController@managerShow | Detail BA |
| PUT | `api/manager-teknis/berita-acara/{id}/status` | VerificationController@managerVerify | rekap_ready → completed/revision/rejected |

### Admin Role/Permission Routes (superadmin only)

| Method | URI | Controller | Purpose |
|---|---|---|---|
| GET | `api/admin/roles` | RoleController@index | All roles |
| GET | `api/admin/roles/{id}` | RoleController@show | Role detail |
| POST | `api/admin/roles` | RoleController@store | Create role |
| PUT | `api/admin/roles/{id}` | RoleController@update | Update role |
| DELETE | `api/admin/roles/{id}` | RoleController@destroy | Delete role |
| GET | `api/admin/roles/permissions/list` | PermissionController@index | List permissions |

### Form Template Routes

| Method | URI | Controller | Purpose |
|---|---|---|---|
| GET | `api/admin/form-templates` | FormTemplateController@index | List templates (admin) |
| GET | `api/admin/form-templates/{id}` | FormTemplateController@show | Template detail |
| PUT | `api/admin/form-templates/{id}` | FormTemplateController@update | Update metadata |
| PUT | `api/admin/form-templates/{id}/fields` | FormTemplateController@syncFields | Full field sync |

### PDF Template Routes (permission: `form_manage_berita_acara`)

| Method | URI | Controller | Purpose |
|---|---|---|---|
| GET | `api/admin/pdf-templates` | PdfTemplateController@index | List all templates (auto-seed jika kosong) |
| GET | `api/admin/pdf-templates/{type}` | PdfTemplateController@show | Detail + daftar variabel (`available_variables`) |
| PUT | `api/admin/pdf-templates/{type}` | PdfTemplateController@update | Update pengaturan (layout, toggle, catatan, settings) |
| POST | `api/admin/pdf-templates/{type}/import-docx` | PdfTemplateController@importDocx | Import .docx (simpan file asli + konversi HTML untuk fallback) |
| GET | `api/admin/pdf-templates/{type}/download-docx` | PdfTemplateController@downloadDocx | Unduh template sebagai .docx (file asli jika ada, atau generate dari HTML) |
| POST | `api/admin/pdf-templates/{type}/preview` | PdfTemplateController@preview | Preview tanpa simpan (terima override semua pengaturan) |
| POST | `api/admin/pdf-templates/{type}/preview-docx` | PdfTemplateController@previewDocx | Preview Word: .docx hasil isi data contoh (tanpa konversi) |
| POST | `api/admin/pdf-templates/{type}/reset` | PdfTemplateController@reset | Kembalikan ke template seeder |
| GET | `api/pdf-generate/{type}/{id}` | PdfTemplateController@generate | Download PDF data nyata (nama file `{tipe}_{nomor_agenda}.pdf`) |
| GET | `api/docx-generate/{type}/{id}` | PdfTemplateController@generateDocx | Download .docx data nyata terisi (murni PHP, nama file `{tipe}_{nomor_agenda}.docx`) |
| GET | `api/rekap-analis/{id}/berkas` | PdfTemplateController@rekapBerkas | Berkas rekap analis yang diunggah (mentah, untuk merge) |
| GET | `api/rekap-analis/{id}/berkas-pdf` | PdfTemplateController@rekapBerkasPdf | Berkas rekap analis dalam PDF (konversi .docx bila perlu, untuk merge) |

Saat mengunduh `rekap_analis`, jika BA punya `berkas_ulang`, hasil PDF digabung (merge) dengan berkas unggahan menjadi satu dokumen.

Tipe: `berita_acara`, `rekap_analis`, `tagihan`, `sertifikat`, `pengambilan_sisa_sampel` (Form Pengambilan Sisa Sampel/Bahan — data nyata diambil dari `BeritaAcara` + daftar sampelnya).

**Kolom `pdf_templates`:** `show_kop`, `show_ttd`, `show_rincian` (boolean toggle), `catatan` (teks), `settings` (JSON identitas: `kop_nama_lab`, `kop_alamat`, `kop_email`, `kop_telepon`, `kepala_upt`, `nip_kepala_upt`, `nama_admin`, `nama_bendahara`).

**Variabel dinamis (`getAvailableVariables`) — berkelompok:**
- `Pertanyaan Form Berita Acara` & `Pertanyaan Form Rekap Analis` — diambil otomatis dari form template aktif; key = slug label pertanyaan (`<<nama_pemohon>>`), label duplikat diberi suffix `_2`, label tak bisa di-slug → `field_{id}`.
- `Pembayaran & Diskon` — `no_tagihan`, `subtotal`, `diskon`, `total_bayar`, `status_pembayaran`, `tanggal_pembayaran`, `rincian_biaya_tabel`.
- `Data Dokumen` — `tanggal_cetak`, `id`, `kop_*`, `kepala_upt`, dst.

**Cara kerja `PdfGeneratorService` (pipeline HTML/DomPDF — fallback):**
- PDF dirender dari `html_content` (hasil konversi Word); dipakai bila template tidak punya file Word atau pipeline Word gagal.
- `normalizePlaceholders()` mendukung 3 format placeholder: `<<nama>>`, `${nama}`, `{{ nama }}` (plus versi entity `&lt;&lt;nama&gt;&gt;`) → dinormalisasi ke `{{ nama }}`.
- Jawaban form (`form_data` / `rekap_analis_data` dengan key `field_{id}`) dipetakan ke variabel slug via `formDataToKeys()` dan diganti nilainya di PDF (checkbox di-join koma).
- `applySettings()` mengisi variabel identitas dari kolom `settings` (fallback ke `defaultSettings()`).
- `catatan` selalu ditambahkan di bagian bawah dokumen.
- `generateDocxFromHtml()` membuat .docx dari HTML (placeholder `{{ }}` → `<<>>`), lalu meng-escape `<<`/`>>`/`&` di document.xml agar XML valid.

**Cara kerja `DocxPdfService` (pipeline Word — prioritas utama):**
- Saat template punya file Word (kolom `docx_path`), dokumen **dirender langsung dari file .docx**, bukan dari HTML: hasilnya mengikuti struktur template Word (tabel, font, margin).
- `generateFilledDocx()` = hasil .docx terisi data (murni PHP/ZipArchive, tanpa aplikasi eksternal — dipakai `docx-generate` & `preview-docx`).
- `fillDocx()` membuka .docx, menggabungkan teks run yang terpotong oleh Word, mengganti placeholder `<<variabel>>` / `${variabel}` / `{{ variabel }}` (case-insensitive; spasi, enter, dan nama berformat judul seperti `<<Nama Pemohon>>` juga cocok ke slug data), lalu menambahkan `catatan` di akhir dokumen. `word/document.xml` + `word/header*.xml`/`footer*.xml` ikut diproses.
- `generatePdf()` (PDF) — urutan konversi:
  1. **Utama: Chrome headless + docx-preview** (`docxToPdfViaChrome`) — file .docx terisi dirender oleh pustaka `docx-preview` (aset di `public/pdf-render/`, sama dengan mesin pratinjau aplikasi) lalu dicetak ke PDF via `--headless --print-to-pdf`. **Hasil identik dengan pratinjau** (spasi/font/tabel sama, bukan konversi HTML). Preview & download otomatis konsisten.
  2. Fallback: **PhpWord → PDF (DomPDF)** (`renderDocxToPdfViaPhpWord`) — murni PHP, dipakai bila Chrome tidak tersedia (render dari template + placeholder diisi di HTML string; border/lebar tabel dibaca dari `w:tblBorders`/`w:tblW` via `docxTableInfo`).
  3. **Opsional `PDF_USE_WORD_COM=true`:** Microsoft Word COM (`ExportAsFixedFormat`) dicoba lebih dulu — hasil persis Word. **Nonaktif default** karena bisa hang tanpa batas waktu bila Word sedang terbuka; dilindungi `isWordRunning()`/`isFileLockedByWord()`, instance yang dibuat sendiri saja yang di-`Quit()`.
  4. Gagal semua → `null` → fallback ke pipeline HTML/DomPDF di atas (tidak error).
- Konfigurasi env: `PDF_DOCX_ENABLED=true` (aktifkan/disable), `PDF_USE_WORD_COM=false` (pakai Word COM atau tidak), `CHROME_PATH` (path chrome/edge; kosongkan = menebak lokasi umum Windows/Linux).
- Keterbatasan: toggle `show_kop` / `show_ttd` / `show_rincian` dan `settings` (kop/identitas) **tidak berlaku** pada template Word — tata letak sudah ter-bake di file Word.
- Dalam `preview` dan `generate`, jika pipeline Word gagal/tidak tersedia → otomatis fallback ke pipeline HTML/DomPDF di atas.
- **Cache hasil generate**: `PdfTemplateController::cachePath()` menyimpan hasil PDF/DOCX di `storage/app/pdf-cache` dengan key hash dari tipe, id, versi template, dan `updated_at` entitas terkait — download berikutnya langsung terkirim tanpa render ulang (data berubah → cache otomatis batal).

### Analyst Routes (role: analyst)

| Method | URI | Controller | Purpose |
|---|---|---|---|
| GET | `api/analyst/berita-acara` | AnalystController@index | Assigned BA |
| GET | `api/analyst/berita-acara/{id}` | AnalystController@show | BA detail |
| POST | `api/analyst/berita-acara/{id}/pengujian` | AnalystController@storePengujian | Store pengujian |
| PUT | `api/analyst/berita-acara/{id}/samples/{sampleId}` | AnalystController@updateSample | Update sample |
| PUT | `api/analyst/berita-acara/{id}/samples/{sampleId}/ready` | AnalystController@markSampleReady | Mark ready |
| PUT | `api/analyst/berita-acara/{id}/rekap-analis` | AnalystController@storeRekapAnalis | Simpan rekap → status otomatis `rekap_ready` |
| POST | `api/analyst/berita-acara/{id}/upload-berkas` | AnalystController@uploadBerkas | Upload file berkas ulang (`berkas_ulang`, terpisah dari `upload_akses`) |
| DELETE | `api/analyst/berita-acara/{id}/upload-berkas` | AnalystController@removeBerkas | Hapus file berkas ulang |

## Models & Relationships

### User
- `hasOne(BeritaAcara)` — as applicant
- `belongsTo(Role)` via `role` string column
- `$fillable`: name, email, password, role, phone, api_token, is_verified
- `$hidden`: password, api_token

### BeritaAcara
- `belongsTo(User, 'user_id')` — applicant
- `belongsTo(User, 'analyst_id')` — assigned analyst
- `belongsToMany(User, 'berita_acara_analysts')` — analysts
- `belongsToMany(User, 'berita_acara_penyelia')` — penyelias
- `belongsToMany(User, 'berita_acara_manager_teknis')` — managerTeknis
- `hasOne(Payment)`
- `hasMany(Sample)`
- `hasOne(Certificate)`
- `hasMany(BeritaAcaraRevision)`
- `hasMany(Pengujian)`
- `hasMany(ActivityLog)` — ordered `latest('created_at')`
- `$fillable`: all 20+ form fields + status, analyst_id, user_id, diskon_diizinkan, nomor_agenda, rekap_analis_data, rekap_analis_template_id, formula_id, custom_items, keterangan, berkas_ulang
- `status` enum: `draft | pending | revision | admin_verified | admin_revisi | penyelia_verified | rekap_ready | completed | rejected`

### BeritaAcaraRevision
- `belongsTo(BeritaAcara)`
- `$fillable`: berita_acara_id, revision_type, old_value, new_value, notes, revised_by

### ActivityLog
- `belongsTo(BeritaAcara)` via `berita_acara_id` (cascade delete)
- `belongsTo(BeritaAcaraRevision)` via `revision_id` (nullable, nullOnDelete) — menghubungkan log `revision_requested` ke record revisinya
- `belongsTo(User)` via `user_id` (nullable, nullOnDelete)
- `$fillable`: berita_acara_id, revision_id, action, description, user_id
- `$timestamps = false` — hanya kolom `created_at` (useCurrent)
- Dicatat via `App\Services\ActivityLogService::log($beritaAcaraId, $action, $description, $userId = auth()->id(), $revisionId = null)` — saat membuat revisi, admin mengisi `$revisionId` (id `BeritaAcaraRevision`) sehingga timeline bisa menampilkan tombol "Detail Perbaikan"
- Relasi `BeritaAcara::activityLogs` = `hasMany(...)->latest('created_at')`; dipakai di timeline detail

**Aksi yang tercatat (kolom `action`):**
`created`, `resubmitted`, `verified`, `admin_verified`, `penyelia_verified`, `rekap_verified`, `completed`, `revision_requested`, `rejected`, `nomor_agenda`, `analyst_assigned`, `penyelia_assigned`, `manager_teknis_assigned`, `payment_confirmed`, `payment_rejected`, `payment_uploaded`, `sample_taken`, `sample_ready`, `sample_updated`, `pengujian_saved`, `rekap_saved`, `discount_requested`, `discount_confirmed`, `discount_approved`, `discount_rejected`, `discount_given`, `discount_updated`, `discount_removed`, `certificate_downloaded`.

### Payment
- `belongsTo(BeritaAcara)`
- `$fillable`: berita_acara_id, amount, discount_request, discount_reason, discount_approved, status, payment_proof

### Sample
- `belongsTo(BeritaAcara)`
- `$fillable`: berita_acara_id, name, description, quantity, unit, test_result, status

### Certificate
- `belongsTo(BeritaAcara)`
- `$fillable`: berita_acara_id, file_path, downloaded_at

### Pengujian
- `belongsTo(BeritaAcara)`
- `$fillable`: berita_acara_id, data (JSON)

### FormTemplate
- `hasMany(FormField, 'form_template_id')` — sorted by sort_order
- `belongsTo(User, 'created_by')` — creator
- `$fillable`: name, type, description, is_active, is_default, created_by
- `casts`: is_active → boolean, is_default → boolean

### FormField
- `belongsTo(FormTemplate)`
- `$fillable`: form_template_id, label, type, options (JSON), is_required, sort_order, allow_other
- `casts`: options → array, is_required → boolean, allow_other → boolean

### Role
- `belongsToMany(Permission, 'role_permission')`
- `hasMany(User)`
- `$fillable`: name, description, is_system
- `casts`: is_system → boolean

### Permission
- `belongsToMany(Role, 'role_permission')`
- `$fillable`: name, display_name, group, description

## Middleware

### ApiTokenMiddleware

```php
// Handles: api.token check + role validation + superadmin bypass
// Token extracted from: Authorization: Bearer {api_token} OR X-API-Token header
// Uses: WHERE api_token = ? (not hash, not Sanctum)
// Superadmin bypass: passes all role checks
```

### EnsureUserVerified

```php
// Returns 403 if user.is_verified = false
// Applied to user routes (not admin, not analyst, not public)
```

## Error Response Format

```json
// Validation error (422)
{
  "message": "The given data was invalid.",
  "errors": {
    "field_name": ["Error message 1", "Error message 2"]
  }
}

// Auth error (401)
{ "message": "Unauthenticated." }

// Forbidden (403)
{ "message": "Forbidden." }

// Not found (404)
{ "message": "Not found." }

// Success
{
  "message": "Operation successful.",
  "data": { ... }
}
```

## Database Config (`.env`)

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_lab_terpadu
DB_USERNAME=root
DB_PASSWORD=
```

## Pra-generate PDF Berita Acara

Setiap `BeritaAcara` disimpan lewat request web, `php artisan pdf:prewarm {id}` dijalankan sebagai proses terpisah (tanpa queue worker) dan hasilnya disimpan di `storage/app/pdf-cache`, sehingga download PDF langsung dari cache. Setelah template Word diganti, jalankan `php artisan pdf:prewarm` (tanpa id) untuk membuat ulang semuanya.
