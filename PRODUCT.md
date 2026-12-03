# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Tim dan agensi SEO internal (analis SEO & administrator) yang mengaudit website kompetitor maupun prospek dari workstation harian untuk menyusun temuan teknis dan laporan klien.

## Product Purpose

SEO Analyst adalah workbench audit SEO internal berbasis web yang mengevaluasi URL target secara menyeluruh—mencakup audit On-Page, performa PageSpeed, deteksi Tech Stack, serta ekspor laporan PDF—agar analis dapat membandingkan kesehatan SEO secara akurat dan cepat.

## Positioning

Satu alur kerja audit terpusat untuk tim internal: menggabungkan metrik on-page, performa Core Web Vitals/PageSpeed, deteksi teknologi situs, dan ringkasan rekomendasi PDF tanpa bergantung pada login sosial publik.

## Operating Context

- Autentikasi dikelola secara tertutup untuk akun internal yang dibuat melalui seeder atau administrator (registrasi publik ditutup).
- Analis masuk menggunakan username dan kata sandi, menjalankan atau memantau audit (termasuk polling progres audit), serta meninjau hasil dan laporan PDF.

## Capabilities and Constraints

- Login murni menggunakan `username` dan `password` (tanpa Google OAuth/social signup, tanpa Passkey, tanpa fitur Remember Me).
- Ketahanan keamanan aplikasi wajib melindungi dari SQL injection, XSS, CSRF, clickjacking, user enumeration, dan serangan brute force.
- Sesi dibatasi maksimal 15 menit tanpa aktivitas; peringatan hitung mundur muncul 60 detik terakhir di browser dan auto-logout dijalankan di sisi client maupun server.
- Stack teknis: Laravel 13, Fortify, Inertia.js v3, Vue 3 (`<script setup lang="ts">`), Tailwind CSS v4, dan Laravel Wayfinder.

## Brand Commitments

- Nama aplikasi pada antarmuka autentikasi dan workspace adalah **SEO Analyst**.
- Tidak menggunakan template halaman login bawaan Laravel starter kit.

## Evidence on Hand

- Fitur aplikasi aktif di codebase: `AuditController`, `AuditPdfController`, `OnPageAnalyzer`, `PageSpeedAnalyzer`, `TechStackAnalyzer`, `ScoreCalculator`, serta halaman `Audits/Index.vue` dan `Audits/Show.vue`.
- Belum ada aset foto/ilustrasi produk khusus; data pratinjau di layar login harus diberi label jelas sebagai pratinjau telemetri ilustratif, tanpa klaim komersial atau testimoni buatan.

## Product Principles

- Kejelasan operasional lebih utama daripada hiasan: setiap kontrol, pesan error, dan status sesi harus langsung dipahami analis dalam hitungan detik.
- Keamanan tanpa mengorbankan kejelasan: batas laju login, validasi ketat, dan auto-logout 15 menit dikomunikasikan jujur dan dapat diprediksi.
- Konsistensi desain lintas mode terang dan gelap untuk penggunaan siang hari maupun sesi audit larut malam.
