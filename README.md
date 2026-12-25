# API Kurir

API Laravel untuk mengelola data kurir. ID kurir menggunakan UUID dan penghapusan memakai soft delete.

## Menjalankan aplikasi

```bash
composer install
php artisan migrate
php artisan serve
```

Pada instalasi baru, salin `.env.example` menjadi `.env` dan jalankan `php artisan key:generate` sebelum migrasi. Sesuaikan pengaturan database di `.env`. Jika `.env` sudah ada, gunakan konfigurasi dan kunci aplikasi yang sudah tersedia.

Jalankan perintah `curl` di terminal lain. Isi `BASE_URL` dengan alamat aplikasi yang ditampilkan oleh `php artisan serve`:

```bash
BASE_URL="https://test-gradin.test/"
```

Semua endpoint berada di bawah `/api/v1/couriers`. API ini belum menggunakan autentikasi.

## Daftar endpoint

| Method             | Path                    | Kegunaan                                                          |
| ------------------ | ----------------------- | ----------------------------------------------------------------- |
| `GET`              | `/api/v1/couriers`      | Daftar kurir dengan pagination, pencarian, filter, dan pengurutan |
| `POST`             | `/api/v1/couriers`      | Tambah kurir                                                      |
| `GET`              | `/api/v1/couriers/{id}` | Detail kurir                                                      |
| `PUT` atau `PATCH` | `/api/v1/couriers/{id}` | Ubah kurir                                                        |
| `DELETE`           | `/api/v1/couriers/{id}` | Hapus kurir dengan soft delete                                    |

Ganti `{id}` dengan UUID kurir dari respons `POST` atau `GET`.

### Daftar kurir

```bash
curl -i -H 'Accept: application/json' "$BASE_URL/api/v1/couriers"
```

Parameter query yang tersedia:

| Parameter   | Nilai                                     | Perilaku                                                                                                                            |
| ----------- | ----------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| `search`    | Teks, maksimal 255 karakter               | Mencari nama yang mengandung **semua** kata, tanpa mewajibkan kata berdampingan. `budi agung` dapat menemukan `Budiono Hadi Agung`. |
| `level`     | Level 1–5 dipisahkan koma, misalnya `2,3` | Hanya menampilkan kurir pada level tersebut.                                                                                        |
| `sort`      | `name` atau `created_at`                  | Default `name`. Gunakan `created_at` untuk urut berdasarkan tanggal pendaftaran.                                                    |
| `direction` | `asc` atau `desc`                         | Default `asc` untuk `name`, `desc` untuk `created_at`.                                                                              |
| `per_page`  | Bilangan bulat 1–100                      | Jumlah data per halaman; default 15.                                                                                                |
| `page`      | Nomor halaman                             | Navigasi halaman pagination.                                                                                                        |

Contoh mencari nama, membatasi level 2 dan 3, serta mengurutkan dari pendaftaran terbaru:

```bash
curl -i -G -H 'Accept: application/json' "$BASE_URL/api/v1/couriers" \
  --data-urlencode 'search=budi agung' \
  --data-urlencode 'level=2,3' \
  --data-urlencode 'sort=created_at' \
  --data-urlencode 'direction=desc' \
  --data-urlencode 'per_page=10' \
  --data-urlencode 'page=1'
```

Respons `200 OK` berisi array `data`, `links`, dan `meta` pagination. Kurir yang sudah dihapus tidak muncul dalam daftar.

### Tambah kurir

```bash
curl -i -X POST "$BASE_URL/api/v1/couriers" \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{
    "name": "Budi Agung",
    "phone": "081234567890",
    "email": "budi@example.com",
    "level": 2,
    "vehicle_type": "motorcycle",
    "vehicle_plate": "B 1234 AB",
    "is_active": true
  }'
```

`name`, `phone`, dan `level` wajib diisi. `phone` harus unik, terdiri dari 8–20 angka, dan boleh diawali `+`. `level` harus bilangan bulat 1–5. `email`, `vehicle_type`, dan `vehicle_plate` boleh kosong. `is_active` bersifat opsional dan default ke `true`.

Respons sukses adalah `201 Created` dengan data kurir baru di dalam `data`, termasuk UUID pada `data.id`:

```json
{
    "data": {
        "id": "<uuid-kurir>",
        "name": "Budi Agung",
        "phone": "081234567890",
        "email": "budi@example.com",
        "level": 2,
        "vehicle_type": "motorcycle",
        "vehicle_plate": "B 1234 AB",
        "is_active": true,
        "created_at": "<timestamp>",
        "updated_at": "<timestamp>",
        "deleted_at": null
    }
}
```

### Detail kurir

```bash
COURIER_ID="uuid-kurir-dari-respons"
curl -i -H 'Accept: application/json' "$BASE_URL/api/v1/couriers/$COURIER_ID"
```

Respons `200 OK` berisi seluruh kolom kurir dalam `data`. UUID yang tidak ditemukan atau sudah dihapus menghasilkan `404 Not Found`.

### Ubah kurir

Kirim hanya kolom yang ingin diubah. `PUT` dan `PATCH` memakai validasi yang sama.

```bash
curl -i -X PATCH "$BASE_URL/api/v1/couriers/$COURIER_ID" \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{"name":"Budi Hadi Agung","level":3}'
```

Respons `200 OK` berisi data kurir terbaru. Nomor telepon kurir tersebut boleh tetap sama, tetapi tidak boleh sama dengan nomor kurir lain.

### Hapus kurir

```bash
curl -i -X DELETE -H 'Accept: application/json' "$BASE_URL/api/v1/couriers/$COURIER_ID"
```

Respons sukses adalah `204 No Content`. Data ditandai terhapus (`deleted_at` terisi), sehingga tidak muncul di daftar dan detailnya menghasilkan `404 Not Found`.

## Kesalahan validasi

Input yang tidak valid menghasilkan `422 Unprocessable Content` dengan objek `errors` berisi nama kolom dan pesan kesalahannya. Contohnya, `level` di luar rentang 1–5 atau `sort` selain `name` dan `created_at` akan ditolak.

## Menjalankan pengujian

```bash
php artisan test --compact tests/Feature/CourierControllerTest.php
```
