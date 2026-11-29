# Donasi API - Backend Aplikasi Donasi

REST API untuk platform donasi online. Pengguna dapat membuat kampanye, berdonasi, dan memantau perkembangan dana yang terkumpul.

> Tugas: [Nama Mata Kuliah / Bootcamp / Proyek]
> Dibuat oleh: [Nama Anda] - [NIM / Username]

## Daftar Isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Struktur Folder](#struktur-folder)
- [Instalasi](#instalasi)
- [Konfigurasi Environment](#konfigurasi-environment)
- [Skema Database](#skema-database)
- [Dokumentasi Endpoint](#dokumentasi-endpoint)
- [Contoh Request dan Response](#contoh-request-dan-response)
- [Format Error](#format-error)
- [Testing](#testing)
- [Lisensi](#lisensi)

## Fitur

- Registrasi dan login dengan autentikasi JWT
- Role pengguna: `admin`, `campaigner`, `donor`
- CRUD kampanye donasi
- Pembuatan donasi (mendukung donasi anonim)
- Pelacakan total dana terkumpul per kampanye
- Riwayat donasi per pengguna
- Validasi input dan penanganan error terpusat
- [Opsional] Integrasi payment gateway (Midtrans/Xendit)

## Teknologi

| Komponen        | Teknologi                     |
| --------------- | ----------------------------- |
| Runtime         | Node.js [versi 18+]           |
| Framework       | Express.js                    |
| Database        | [MySQL / PostgreSQL]          |
| ORM             | [Sequelize / Prisma]          |
| Autentikasi     | JSON Web Token (JWT), bcrypt  |
| Validasi        | [Joi / express-validator]     |
| Testing         | [Jest + Supertest]            |

## Struktur Folder

```
donasi-api/
├── src/
│   ├── config/          # Konfigurasi database & environment
│   ├── controllers/     # Logika handler request
│   ├── middlewares/     # Auth, validasi, error handler
│   ├── models/          # Definisi model database
│   ├── routes/          # Definisi routing
│   ├── services/        # Logika bisnis
│   ├── utils/           # Fungsi pembantu
│   └── app.js           # Inisialisasi Express
├── tests/
├── .env.example
├── package.json
└── README.md
```

## Instalasi

### Prasyarat

- Node.js 18 atau lebih baru
- [MySQL / PostgreSQL] sudah terpasang dan berjalan
- npm atau yarn

### Langkah

```bash
# 1. Clone repository
git clone https://github.com/[username]/[nama-repo].git
cd [nama-repo]

# 2. Install dependency
npm install

# 3. Salin file environment
cp .env.example .env

# 4. Buat database
# contoh MySQL: CREATE DATABASE donasi_db;

# 5. Jalankan migrasi (dan seeder jika ada)
npm run migrate
npm run seed

# 6. Jalankan server
npm run dev
```

Server berjalan di `http://localhost:3000`.

## Konfigurasi Environment

Isi file `.env` berikut:

```env
PORT=3000
NODE_ENV=development

DB_HOST=localhost
DB_PORT=3306
DB_NAME=donasi_db
DB_USER=root
DB_PASS=

JWT_SECRET=ganti_dengan_secret_yang_aman
JWT_EXPIRES_IN=1d
```

## Skema Database

**users**

| Kolom      | Tipe                              | Keterangan          |
| ---------- | --------------------------------- | ------------------- |
| id         | INT, PK, AI                       |                     |
| name       | VARCHAR(100)                      |                     |
| email      | VARCHAR(100), UNIQUE              |                     |
| password   | VARCHAR(255)                      | di-hash dengan bcrypt |
| role       | ENUM('admin','campaigner','donor')| default `donor`     |
| created_at | TIMESTAMP                         |                     |

**campaigns**

| Kolom         | Tipe                                | Keterangan |
| ------------- | ----------------------------------- | ---------- |
| id            | INT, PK, AI                         |            |
| user_id       | INT, FK -> users.id                 | pembuat    |
| title         | VARCHAR(200)                        |            |
| description   | TEXT                                |            |
| target_amount | DECIMAL(15,2)                       |            |
| current_amount| DECIMAL(15,2)                       | default 0  |
| deadline      | DATE                                |            |
| status        | ENUM('active','completed','closed') |            |
| created_at    | TIMESTAMP                           |            |

**donations**

| Kolom        | Tipe                                | Keterangan           |
| ------------ | ----------------------------------- | -------------------- |
| id           | INT, PK, AI                         |                      |
| campaign_id  | INT, FK -> campaigns.id             |                      |
| user_id      | INT, FK -> users.id, NULLABLE       | null jika anonim     |
| amount       | DECIMAL(15,2)                       |                      |
| message      | TEXT, NULLABLE                      | pesan dukungan       |
| is_anonymous | BOOLEAN                             | default false        |
| status       | ENUM('pending','success','failed')  |                      |
| created_at   | TIMESTAMP                           |                      |

## Dokumentasi Endpoint

Base URL: `http://localhost:3000/api/v1`

Tanda 🔒 berarti membutuhkan header `Authorization: Bearer <token>`.

### Auth

| Method | Endpoint          | Deskripsi            | Auth |
| ------ | ----------------- | -------------------- | ---- |
| POST   | `/auth/register`  | Daftar akun baru     |      |
| POST   | `/auth/login`     | Login, dapat token   |      |
| GET    | `/auth/me`        | Profil pengguna      | 🔒   |

### Kampanye

| Method | Endpoint           | Deskripsi                    | Auth |
| ------ | ------------------ | ---------------------------- | ---- |
| GET    | `/campaigns`       | Daftar kampanye (pagination) |      |
| GET    | `/campaigns/:id`   | Detail kampanye              |      |
| POST   | `/campaigns`       | Buat kampanye                | 🔒   |
| PUT    | `/campaigns/:id`   | Ubah kampanye (pemilik)      | 🔒   |
| DELETE | `/campaigns/:id`   | Hapus kampanye (pemilik/admin)| 🔒  |

Query parameter untuk `GET /campaigns`: `page`, `limit`, `status`, `search`.

### Donasi

| Method | Endpoint                        | Deskripsi                   | Auth |
| ------ | ------------------------------- | --------------------------- | ---- |
| POST   | `/campaigns/:id/donations`      | Berdonasi ke kampanye       | 🔒*  |
| GET    | `/campaigns/:id/donations`      | Daftar donatur kampanye     |      |
| GET    | `/donations/me`                 | Riwayat donasi saya         | 🔒   |

*Donasi anonim dapat dikonfigurasi tanpa login sesuai kebutuhan.

## Contoh Request dan Response

### Register

`POST /api/v1/auth/register`

```json
{
  "name": "Budi Santoso",
  "email": "budi@example.com",
  "password": "rahasia123"
}
```

Response `201 Created`:

```json
{
  "success": true,
  "message": "Registrasi berhasil",
  "data": {
    "id": 1,
    "name": "Budi Santoso",
    "email": "budi@example.com",
    "role": "donor"
  }
}
```

### Login

`POST /api/v1/auth/login`

```json
{
  "email": "budi@example.com",
  "password": "rahasia123"
}
```

Response `200 OK`:

```json
{
  "success": true,
  "data": {
    "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6..."
  }
}
```

### Buat Donasi

`POST /api/v1/campaigns/1/donations`

```json
{
  "amount": 50000,
  "message": "Semoga lekas pulih",
  "is_anonymous": false
}
```

Response `201 Created`:

```json
{
  "success": true,
  "message": "Donasi berhasil dibuat",
  "data": {
    "id": 10,
    "campaign_id": 1,
    "amount": 50000,
    "status": "success"
  }
}
```

## Format Error

Semua error mengikuti format berikut:

```json
{
  "success": false,
  "message": "Deskripsi error",
  "errors": []
}
```

| Kode | Arti                                  |
| ---- | ------------------------------------- |
| 400  | Request tidak valid                   |
| 401  | Belum login / token tidak valid       |
| 403  | Tidak punya akses                     |
| 404  | Data tidak ditemukan                  |
| 422  | Validasi gagal                        |
| 500  | Kesalahan server                      |

## Testing

```bash
npm test
```

Koleksi Postman: [tautan ke file Postman / folder `docs/`]

## Lisensi

Proyek ini dibuat untuk keperluan pembelajaran. Lisensi: [MIT].