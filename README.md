# Katalog Serial

Aplikasi web **Katalog Serial TV** berbasis **Laravel 12** dan **Bootstrap 5.3** yang mengambil data dari
[TVmaze API](https://www.tvmaze.com/api). Tugas praktikum Web Service.

## Fitur

- **Pencarian serial** (`GET /?q=...`) ke `https://api.tvmaze.com/search/shows` dengan `Http::acceptJson()`,
  `connectTimeout(5)` dan `timeout(10)`.
- **Filter genre** (tantangan): Semua Genre, Drama, Comedy, Action, Crime, Thriller, Science-Fiction, Romance.
- **Detail serial** (`GET /serial/{id}`, hanya angka): poster, judul, bahasa, genre, status, rating,
  ringkasan bersih (`strip_tags`) dan tautan ke halaman TVmaze.
- **Cache 5 menit** (`Cache::remember`) untuk hasil pencarian per kata kunci dan detail per ID.
- **Validasi** `q`: `nullable|string|min:2|max:60`, `genre`: `nullable|string|max:30`.
- **Penanganan error**: 404 (serial tidak ditemukan), 429 (batas akses API), error server, format data tidak
  sesuai, dan `ConnectionException` (koneksi gagal).
- Tampilan responsif (grid kartu `col-12 col-md-6 col-lg-4`), poster cadangan jika gambar kosong, dan footer
  atribusi sumber data TVmaze dengan lisensi [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).
- Tanpa database: `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`.

## Struktur penting

| File | Isi |
|---|---|
| `routes/web.php` | Route `serial.index` dan `serial.show` |
| `app/Http/Controllers/SerialController.php` | `index()`, `show()`, pemanggilan TVmaze API |
| `resources/views/layouts/app.blade.php` | Layout, navbar, footer atribusi |
| `resources/views/serial/index.blade.php` | Form pencarian + filter genre + hasil |
| `resources/views/serial/show.blade.php` | Halaman detail serial |
| `resources/views/errors/404.blade.php` | Halaman 404 |
| `tests/Feature/SerialTest.php` | Feature test dengan `Http::fake()` |

## Cara menjalankan

Kebutuhan: PHP 8.2+ dan Composer.

```bash
composer install
cp .env.example .env        # Windows (CMD): copy .env.example .env
php artisan key:generate
php artisan serve
```

Buka <http://127.0.0.1:8000>, lalu cari judul serial, misalnya `office`.

## Pengujian

```bash
php artisan test
```

Pengujian memakai `Http::fake()` sehingga tidak membutuhkan internet. Kasus yang diuji: halaman awal tanpa `q`,
pencarian normal + filter genre + cache, validasi kata kunci terlalu pendek (`/?q=a`), hasil kosong,
detail valid (`/serial/526`), `/serial/0` (404) dan `/serial/abc` (404), respons 429, kegagalan koneksi,
error server, dan format data tidak sesuai.

## Sumber data

Data serial dari [TVmaze](https://www.tvmaze.com/), dilisensikan di bawah
[CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).
