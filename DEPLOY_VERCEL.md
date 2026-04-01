# Deploy Kasir ke Vercel + PostgreSQL

Project ini sudah disiapkan agar bisa membaca `DATABASE_URL` PostgreSQL dan dijalankan di Vercel dengan runtime PHP komunitas.

## 1. Siapkan database PostgreSQL

Rekomendasi untuk Vercel:

- Neon
- Supabase
- Railway Postgres

Setelah database jadi, import schema:

```bash
psql "$DATABASE_URL" -f migrations/postgres_schema.sql
```

## 2. Environment variables di Vercel

Tambahkan environment berikut:

```bash
DB_DRIVER=pgsql
DATABASE_URL=postgres://USER:PASSWORD@HOST:PORT/DBNAME
```

Opsional jika Anda tidak mau hanya bergantung pada `DATABASE_URL`:

```bash
DB_HOST=...
DB_PORT=5432
DB_NAME=...
DB_USER=...
DB_PASS=...
```

## 3. Runtime deploy

Project ini memakai runtime PHP komunitas melalui file:

- `vercel.json`

Runtime yang dipakai:

- `vercel-php@0.7.4`

## 4. URL aplikasi

Deploy sudah dikonfigurasi agar clean URL diarahkan ke folder `public`.

Contoh:

- `/` -> `public/index.php`
- `/login.php` -> `public/login.php`
- `/kasir/website_orders.php` -> `public/kasir/website_orders.php`

## 5. Hal yang perlu dites setelah deploy

- Login owner
- Login kasir
- Buka shift
- Set stok harian
- Checkout kasir
- Pesanan website customer
- QRIS sandbox
- Riwayat pesanan
- Upload gambar menu

## 6. Catatan penting

- Vercel tidak menyediakan runtime PHP resmi; project ini mengandalkan runtime komunitas.
- Untuk production jangka panjang, stack native Vercel seperti Next.js/Node biasanya lebih stabil.
- Data tidak lagi diarahkan ke MySQL jika `DB_DRIVER=pgsql` dan `DATABASE_URL` sudah diisi.
