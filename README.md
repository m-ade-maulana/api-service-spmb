<!-- <p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p> -->

<!-- <p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p> -->

<h1 align="center">PENERIMAAN MURID BARU</h1>

# API Service PMB

RESTful API Service untuk mengelola proses **Sistem Penerimaan Murid Baru (SPMB)**, mulai dari registrasi akun calon peserta didik, pengisian biodata, unggah berkas persyaratan, seleksi jalur pendaftaran, hingga pengumuman hasil seleksi.

---

## Fitur Utama

- **Autentikasi & Otorisasi:** Registrasi akun, login berbasis JWT (JSON Web Token), dan manajemen hak akses (_Role-Based Access Control_ untuk Admin, Panitia/Verifikator, dan Calon Siswa).
- **Manajemen Pendaftaran:** Pendaftaran berdasarkan jalur (Zonasi, Afirmasi, Prestasi, Perpindahan Tugas Orang Tua).
- **Manajemen Dokumen:** Unggah dan verifikasi berkas persyaratan (KK, Akta Kelahiran, Rapor, Piagam).
- **Seleksi & Pemeringkatan:** Perhitungan skor otomatis, pemeringkatan berdasarkan kuota jalur, dan status kelulusan.
- **Notifikasi Whatsapp:** Notifikasi via whatsapp untuk calon bukti pendaftaran dan calon siswa yang lolos verifikasi.
- **Laporan & Rekapitulasi:** Ekspor data pendaftar dan hasil seleksi untuk kebutuhan administrasi sekolah/dinas.

---

## Teknologi yang Digunakan

- **Runtime / Bahasa:** [PHP 8.3]
- **Framework:** [Laravel 13]
- **Database:** [MySQL]
- **ORM / Query Builder:** [Eloquent]
- **Caching & Queue:** [Redis]
- **Dokumentasi API:** [Postman]

---
