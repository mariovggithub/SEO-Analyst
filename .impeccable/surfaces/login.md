# Surface Brief: Login (`/login`)

- **Scope:** Halaman autentikasi utama (`resources/js/pages/auth/Login.vue` dan layout khusus non-template Laravel).
- **Visitor Mode:** `Operate`
- **Audience & Job:** Analis SEO / tim agensi internal yang membuka SEO Analyst untuk masuk ke workspace audit dengan cepat dan aman.
- **Task & Action:** Mengisi `username` dan `password`, memverifikasi identitas tanpa registrasi publik atau social login, dan memahami status sesi (termasuk pemberitahuan saat sesi berakhir otomatis karena idle 15 menit atau cooldown rate-limit).
- **Constraints:** Tanpa template bawaan Laravel (`AuthSimpleLayout` / logo Laravel), tanpa Google signup, tanpa Passkey, tanpa Remember Me, tanpa link daftar publik, aman dari SQLi/XSS/brute force, dan menyertakan dukungan dark mode.

## Direction contract

- **THESIS:** Menggantikan kartu login starter-kit Laravel yang sempit dengan *Editorial Crawl Instrument* — permukaan masuk dua-zona yang menempatkan pratinjau telemetri audit SEO yang presisi di samping panel kredensial berfokus tinggi sehingga kepercayaan operasional terbangun sejak detik pertama.
- **OWN-WORLD:** Kanvas terang stone-ivory (`#F5F6F3`) berpadu dengan panel instrumen gelap emerald-obsidian (`#0E221D`) dan aksen fungsional Mineral Emerald (`#0F5C4D`), serta adaptasi mode gelap obsidian (`#090E0D` / `#111917` / `#34D399`). Tipografi memakai `Manrope` untuk antarmuka & judul serta `JetBrains Mono` khusus untuk angka telemetri tabular dan hitung mundur keamanan.
- **STORY:** Analis melihat identitas SEO Analyst dan ringkasan kapabilitas audit (On-Page, PageSpeed, Tech Stack, PDF), memahami bahwa akses dibatasi akun internal dengan auto-logout 15 menit, lalu memasukkan username & kata sandi dengan umpan balik jelas saat error atau cooldown rate-limit.
- **FIRST VIEWPORT:** Pada desktop (`>=1024px`), grid asimetris `1.12fr / 0.88fr` setinggi viewport penuh: sisi kiri menampilkan header merek SEO Analyst, judul utama langsung (tanpa eyebrow), serta tabel telemetri audit ilustratif berlabel jujur dengan garis pengukur presisi; sisi kanan menampilkan kontrol tema di sudut kanan atas, judul formulir masuk, banner status kontekstual (bila ada), input `username`, input `kata sandi` dengan toggle visibilitas, tombol primer penuh, dan catatan keamanan sesi 15 menit.
- **FORM:** Asymmetric Split Telemetry Bench (posisi 1 pada daftar bentuk Operate login; `seed: none (unavailable)`).
- **FINISH:** unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
