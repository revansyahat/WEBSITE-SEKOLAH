# CLASSROOM V5

Migrasi dari CLASSROOM_1_V4 (PHP) ke Next.js App Router + TypeScript + Supabase. V4 dipertahankan sebagai referensi; kode PHP tidak dijalankan oleh V5.

## Persyaratan
- Node.js 20.9+
- Project Supabase
- (Opsional untuk pembayaran) akun Midtrans Sandbox/Production
- Akun Vercel untuk deployment

## Menjalankan lokal
1. `npm install`
2. Salin `.env.local.example` menjadi `.env.local`, isi URL dan anon key Supabase.
3. Jalankan SQL `supabase/migrations/202612280001_initial_schema.sql` melalui Supabase SQL Editor atau Supabase CLI.
4. Buat user pertama melalui Supabase Dashboard > Authentication > Users (invite user). Jangan aktifkan public sign-up.
5. Tambahkan profil dan role admin untuk UUID user melalui SQL Editor:
   ```sql
   insert into public.profiles(id,full_name) values ('AUTH_USER_UUID','Administrator');
   insert into public.user_platform_roles(user_id,role) values ('AUTH_USER_UUID','admin');
   ```
6. `npm run dev` lalu buka http://localhost:3000.

## Konfigurasi Midtrans
Isi `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`, dan `NEXT_PUBLIC_APP_URL`. Daftarkan webhook notification URL `https://DOMAIN/api/midtrans/webhook` di dashboard Midtrans. Endpoint memvalidasi signature SHA-512 dan memproses status di server. Sebelum production, buat checkout order dari server action yang memverifikasi pemilik bill dan amount; jangan pernah menerima nominal dari browser.

## Jadwal A/B
Fungsi `public.schedule_for_date(class_id,date)` menggunakan tanggal anchor 2027-01-04 = A dan pergantian tiap tujuh hari. Pengecualian hari libur dan jadwal pengganti disimpan di `schedule_exceptions`.

## Alpha otomatis
Endpoint `POST /api/cron/attendance` dilindungi `CRON_SECRET`; jadwalkan setelah jam batas absensi dengan Vercel Cron atau scheduler terpercaya. Tinjau kebijakan sekolah sebelum mengaktifkan otomatisasi ini.

## Deploy Vercel
Import repository ke Vercel, set environment variables yang sama dengan `.env.local`, deploy. Jalankan migration ke project Supabase production terlebih dahulu. Jangan masukkan service role key atau Midtrans server key ke variabel `NEXT_PUBLIC_*`.

## Status implementasi dan batasan
Fondasi aplikasi, autentikasi Supabase, layout responsif, route halaman, migration awal, RLS awal, fungsi siklus A/B, endpoint finalisasi Alpha, dan webhook status Midtrans tersedia. Halaman modul absensi/keuangan/agenda/jadwal saat ini masih kerangka terhubung sesi, bukan implementasi CRUD lengkap. Checkout Midtrans, pembangkitan tagihan periodik, ekspor PDF/Excel, upload evidence, realtime subscriptions, alur delegasi, dan pengujian E2E masih perlu diselesaikan sebelum sistem layak dipakai sekolah/production. Jangan menandai fitur tersebut sebagai aktif.

## Variabel lingkungan
Lihat `.env.local.example`. `SUPABASE_SERVICE_ROLE_KEY`, `MIDTRANS_SERVER_KEY`, dan `CRON_SECRET` hanya boleh berada di server.
\n\n## CLASSROOM V6 update\n\nV6 adds responsive iOS-inspired layout foundations and Supabase password recovery/registration UI routes. Registration currently creates an Auth user only; administrator approval and secure activation workflow must be completed before production use. Run `npm install` then `npm run dev`. Configure Supabase Auth Site URL and redirect URL for localhost.\n