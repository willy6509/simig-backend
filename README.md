# SIMIG API (Sistem Informasi Manajemen Inventory Gudang)

![Laravel](https://img.shields.io/badge/Laravel-11-red?style=for-the-badge&logo=laravel) ![PHP](https://img.shields.io/badge/PHP-8.2%2B-blue?style=for-the-badge&logo=php) ![MySQL](https://img.shields.io/badge/MySQL-8.0-orange?style=for-the-badge&logo=mysql) ![Status](https://img.shields.io/badge/Status-Production%20Ready-green?style=for-the-badge)

Backend RESTful API profesional untuk sistem manajemen gudang berbasis berat (Kg) dan valuasi aset otomatis. Dibangun menggunakan **Laravel 12** dengan fokus pada integritas data (*Atomic Transactions*), performa tinggi (*Optimized Query*), dan keamanan standar industri (*Sanctum Auth*).

---

## Daftar Isi
1. [Tentang Project](#-tentang-project)
2. [Teknologi & Fitur](#-teknologi--fitur)
3. [Instalasi & Setup (Backend Developer)](#-instalasi--setup-backend-developer)
4. [Konfigurasi Environment](#-konfigurasi-environment-env)
5. [Panduan Integrasi Frontend (Frontend Developer)](#-panduan-integrasi-frontend-frontend-developer)
    - [Persiapan Base URL](#a-persiapan-base-url)
    - [Aturan Header](#b-aturan-header)
    - [Contoh Kode (Axios)](#c-contoh-implementasi-kode-axios)
6. [Dokumentasi Endpoint API](#-dokumentasi-endpoint-api)
7. [Deployment](#-deployment-ke-production)

---

## Tentang Project
SIMIG API dirancang untuk menangani kompleksitas gudang bahan baku dimana stok dihitung berdasarkan **Berat (Kg)**, bukan hanya jumlah unit (Pcs).

**Fitur Utama:**
* **Valuasi Aset Real-time:** Menghitung total nilai uang di gudang (`Berat * Harga/Kg`) secara otomatis via Database Query.
* **Atomic Stock Locking:** Mencegah stok minus saat ada transaksi barang keluar bersamaan (Race Condition).
* **Analitik Dashboard:** Menyediakan data siap pakai untuk grafik penjualan dan aset.
* **Audit Trail:** Mencatat siapa admin yang melakukan transaksi masuk/keluar.

---

## Teknologi & Fitur
* **Framework:** Laravel 12.0
* **Database:** MySQL 8.0 / MariaDB
* **Authentication:** Laravel Sanctum (Bearer Token)
* **API Standard:** JSON Response Wrapper (`{ message, data }`)
* **Security:** Rate Limiting (60 req/min)

---

## Instalasi & Setup (Backend Developer)
Ikuti langkah ini jika Anda ingin menjalankan backend ini di komputer lokal Anda.

### 1. Clone & Install
```bash
# Clone repository
git clone [https://github.com/willy6509/simig-backend.git](https://github.com/willy6509/simig-backend.git)
cd simig-backend

# Install Dependencies (Composer)
composer install

```

### 2. Konfigurasi Environment

Duplikat file contoh `.env` dan atur koneksi database.

```bash
cp .env.example .env

```

Buka file `.env` dan sesuaikan:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database_anda
DB_USERNAME=root
DB_PASSWORD=

```

### 3. Setup Aplikasi

```bash
# Generate Key Enkripsi
php artisan key:generate

# Migrasi Database (Membuat Tabel)
php artisan migrate

# Link Storage (Agar foto profil bisa diakses publik)
php artisan storage:link

```

### 4. Jalankan Server

```bash
php artisan serve

```

API sekarang aktif di: `http://localhost:8000/api`

---

## Konfigurasi Environment (.env)

Variabel penting yang harus diperhatikan saat deployment:

| Key | Deskripsi | Value (Lokal) | Value (Production) |
| --- | --- | --- | --- |
| `APP_URL` | URL dasar aplikasi | `http://localhost:8000` | `https://api.domain.com` |
| `FILESYSTEM_DISK` | Tempat simpan file | `public` | `public` / `s3` |
| `App_DEBUG` | Mode Debugging | `true` | `false` (WAJIB) |

---

## Panduan Integrasi Frontend (Frontend Developer)

Bagian ini khusus untuk tim Frontend (React/Vue/Next.js/Flutter) agar bisa menembak API dengan benar.

### A. Persiapan Base URL

Jangan hardcode URL! Gunakan variable global.

* **Dev:** `http://localhost:8000/api`
* **Prod:** `https://api.domain-kamu.com/api`

### B. Aturan Header

Setiap Request ke Backend **WAJIB** menyertakan header berikut:

| Key | Value | Keterangan |
| --- | --- | --- |
| `Accept` | `application/json` | **Wajib.** Agar backend mengirim error dalam format JSON, bukan HTML. |
| `Content-Type` | `application/json` | Wajib untuk method POST/PUT. |
| `Authorization` | `Bearer <token>` | Wajib untuk halaman yang butuh login (Dashboard, dll). |

### C. Contoh Implementasi Kode (Axios)

Disarankan membuat satu file konfigurasi Axios terpusat (`src/api/axios.js`) agar token otomatis terpasang.

```javascript
import axios from 'axios';

// 1. Setup Instance
const api = axios.create({
    baseURL: 'http://localhost:8000/api', // Ganti dengan env variable
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
    }
});

// 2. Auto-Attach Token (Interceptor)
api.interceptors.request.use((config) => {
    const token = localStorage.getItem('auth_token'); // Ambil token dari local storage
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

export default api;

```

---

## Dokumentasi Endpoint API

Semua respons sukses akan memiliki format JSON:

```json
{
    "message": "Pesan sukses...",
    "data": { ... objek data ... }
}

```

### 1️⃣ Autentikasi

| Method | Endpoint | Body (JSON) | Deskripsi |
| --- | --- | --- | --- |
| `POST` | `/login` | `email`, `password` | Mendapatkan Token & User Data |
| `POST` | `/register` | `name`, `email`, `password` | Mendaftar Admin baru |
| `POST` | `/logout` | - | Menghapus token (Logout) |
| `POST` | `/profile` | `name`, `password` (opsional), `avatar` (file) | Update profil. Gunakan `FormData` jika upload foto. |

### 2️⃣ Dashboard & Laporan

| Method | Endpoint | Query Params | Deskripsi |
| --- | --- | --- | --- |
| `GET` | `/dashboard` | - | Statistik aset, pendapatan, & stok menipis. |
| `GET` | `/charts` | `?month=1&year=2026` | Data diagram lingkaran & batang per periode. |

### 3️⃣ Data Master (Produk & Kategori)

| Method | Endpoint | Body / Query | Deskripsi |
| --- | --- | --- | --- |
| `GET` | `/products` | `?search=nama_barang` | List barang dengan pagination. |
| `POST` | `/products` | `name`, `category_id`, `weight`, `price_per_kg` | Tambah barang baru. |
| `GET` | `/products/{id}` | - | Detail 1 barang. |
| `PUT` | `/products/{id}` | Sama seperti POST | Update data barang. |
| `DELETE` | `/products/{id}` | - | Hapus barang (Soft Delete). |
| `GET` | `/categories` | - | List semua kategori. |

### 4️⃣ Transaksi (Masuk / Keluar)

| Method | Endpoint | Body / Query | Deskripsi |
| --- | --- | --- | --- |
| `GET` | `/transactions` | `?type=IN` atau `OUT` | Riwayat transaksi (Pagination). |
| `POST` | `/transactions` | `product_id`, `type` (IN/OUT), `weight`, `date`, `notes` | Catat barang masuk/keluar. |
| `GET` | `/transactions/print` | `?type=IN` atau `OUT` | Data lengkap tanpa pagination untuk fitur cetak. |

> **PENTING UNTUK FRONTEND:**
> Jika melakukan transaksi `OUT` (Keluar) dan stok tidak cukup, Backend akan mengembalikan Error **400 Bad Request**. Frontend wajib menangkap error ini dan menampilkan pesan: *"Stok tidak mencukupi"*.

---

## Deployment ke Production

Langkah-langkah saat upload ke VPS/Hosting:

1. Pastikan `.env` menggunakan `APP_ENV=production` dan `APP_DEBUG=false`.
2. Pastikan folder `/storage` dan `/bootstrap/cache` memiliki izin tulis (`chmod -R 775`).
3. Jalankan perintah optimasi:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache

```



---

Built with ❤️ by **SIMIG Backend Team**.

```

```