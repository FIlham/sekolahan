# PRD Backend: Sistem Administrasi Sekolah

Fahmi Ilham Sugiyanto · Draf 26 Desember 2026

## Ringkasan dan tujuan

Satu aplikasi umum berbasis Laravel 13 (PHP 8.3+) yang dipasang terpisah di server tiap sekolah, disesuaikan lewat konfigurasi, dan dirawat dengan kontrak maintenance. Dokumen ini hanya membahas back-end. Target awal yang diasumsikan adalah SMP/SMK swasta.

Demo dianggap berhasil jika satu alur utuh berjalan: data siswa dan kelas tersedia, guru mengisi presensi, bendahara membuat tagihan dan mencatat pembayaran, lalu kepala sekolah melihat ringkasannya.

## Lingkup

| Masuk MVP | Tahap berikutnya |
| --- | --- |
| Login dan hak akses per peran | PPDB/SPMB |
| Tahun ajaran, kelas, siswa, penempatan kelas | Rapor dan penilaian |
| Impor siswa dari CSV/Excel | Jadwal pelajaran |
| Presensi harian | Kepegawaian dan penggajian |
| Jenis tagihan, tagihan, pembayaran manual, pembatalan | Payment gateway |
| Ringkasan dashboard | Notifikasi WhatsApp |
| Pengaturan sekolah, saklar modul, audit log | Sarpras, perpustakaan, persuratan |

## Peran dan hak akses

| Peran | Boleh |
| --- | --- |
| admin | Kelola siswa, kelas, pengguna, pengaturan; semua akses baca |
| bendahara | Buat tagihan, catat dan batalkan pembayaran, lihat siswa |
| guru | Isi presensi hanya untuk kelas yang ia walikan |
| kepsek | Baca siswa, tagihan, dan dashboard |
| ortu | Lihat tagihan anaknya sendiri |

## Aturan bisnis

1. Satu siswa hanya punya satu penempatan kelas per tahun ajaran.
2. Satu siswa hanya punya satu catatan presensi per hari. Input ulang memperbarui catatan itu.
3. Tagihan unik per penempatan, jenis, dan periode, sehingga proses generate aman dijalankan dua kali.
4. Uang disimpan sebagai bilangan bulat rupiah.
5. Cicilan diperbolehkan, tetapi total bayar tidak boleh melebihi tagihan.
6. Pembayaran tidak pernah dihapus. Kesalahan diselesaikan dengan pembatalan yang mencatat pelaku dan alasan.
7. Pembayaran dan pembatalan masuk audit log.

## Diagram database

Satu instalasi melayani satu sekolah, jadi tidak ada kolom `school_id`. Tabel `settings` berdiri sendiri.

![Diagram: Penempatan kelas menjadi pusat presensi dan tagihan (ERD · 11 tabel)](images/chart-352b74d3c385fd2c.png)

+ users · id PK · name, email UK · password · role, is\_active
+ academic\_years · id PK · name UK · starts\_on, ends\_on · is\_active
+ fee\_types · id PK · name UK · amount · frequency
+ students · id PK, nis UK, nisn UK · name, gender, birth\_date · status · guardian\_user\_id FK
+ classrooms · id PK · academic\_year\_id FK · name, grade\_level · homeroom\_teacher\_id FK
+ audit\_logs · id PK · user\_id FK ke users · action, subject · meta, created\_at
+ attendances · id PK, enrollment\_id FK · date, status, note · recorded\_by FK ke users · UK: enrollment, date
+ enrollments · id PK, student\_id FK · classroom\_id FK · academic\_year\_id FK · UK: student, year
+ invoices · enrollment\_id, fee\_type\_id · period, amount · due\_date, status · UK: enroll, fee, period
+ settings · key PK · value (json)
+ payments · invoice\_id FK, receipt UK · amount, method, paid\_at · received\_by, voided\_by · voided\_at, void\_reason
+ users → students
+ users → classrooms
+ academic\_years → classrooms
+ academic\_years → enrollments
+ students → enrollments
+ classrooms → enrollments
+ enrollments → attendances
+ enrollments → invoices
+ fee\_types → invoices
+ invoices → payments

Panah mengarah dari sisi satu ke sisi banyak. Relasi `users` ke presensi, pembayaran, dan audit log ditulis sebagai FK di kotaknya agar garis tidak bertumpuk.

## Arsitektur dan konfigurasi

- REST API JSON di bawah `/api`, autentikasi token Laravel Sanctum. Front-end apa pun bisa menyusul.
- MySQL atau MariaDB.
- Logika uang berada di `BillingService`, dijalankan dalam transaksi dengan penguncian baris.
- Perbedaan antar sekolah diatur lewat `.env`, `config/school.php`, dan tabel `settings`. Tidak ada percabangan berdasarkan nama sekolah.
- Setiap rilis diberi Git tag. Migration yang sudah dirilis tidak diubah.

## Endpoint API

| Method | Path | Peran |
| --- | --- | --- |
| POST | /api/login, /api/logout | semua |
| GET | /api/students | admin, bendahara, kepsek |
| POST | /api/students | admin |
| PUT | /api/classrooms/{id}/attendance | admin, guru |
| GET | /api/invoices | admin, bendahara, kepsek, ortu |
| POST | /api/invoices/generate | admin, bendahara |
| POST | /api/invoices/{id}/payments | admin, bendahara |
| POST | /api/payments/{id}/void | admin, bendahara |
| GET | /api/dashboard | admin, kepsek |

## Kebutuhan non-fungsional

- **Keamanan:** HTTPS, password di-hash, pembatasan percobaan login, hak akses diperiksa di server.
- **Privasi:** kumpulkan data anak seperlunya, sesuai UU Pelindungan Data Pribadi.
- **Backup:** harian, disalin ke luar server, uji restore berkala.
- **Deployment:** periksa versi PHP, akses SSH, dan cron sebelum kesepakatan.

## Urutan pekerjaan

| No | Pekerjaan | Selesai jika |
| --- | --- | --- |
| 1 | Wawancara 3–5 sekolah | Alur SPP dan presensi mereka tercatat |
| 2 | Pasang Laravel, boilerplate, CI | Migrasi, seed, dan tes lulus |
| 3 | Auth, peran, manajemen pengguna | Tiap peran hanya mengakses haknya |
| 4 | Tahun ajaran, kelas, siswa, impor | Data contoh bisa diimpor tanpa duplikat |
| 5 | Presensi dan rekap | Wali kelas tidak bisa mengisi kelas lain |
| 6 | Tagihan dan pembayaran | Tes cicilan, lebih bayar, dan pembatalan lulus |
| 7 | Dashboard dan laporan tunggakan | Angka cocok dengan data uji |
| 8 | Backup, skrip update, server demo | Update dan restore pernah dicoba |
| 9 | Pilot di satu sekolah | Dipakai satu siklus tagihan bulanan |

## Risiko dan pertanyaan terbuka

- Jenjang mana yang benar-benar punya calon pembeli?
- Apakah sekolah sudah memakai aplikasi SPP, dan apa keluhannya?
- Siapa membersihkan data Excel lama? Masukkan ke biaya pemasangan.
- Apakah orang tua perlu akun, atau cukup kuitansi?
- Kontrak lisensi, garansi, dan kepemilikan data harus siap sebelum pemasangan pertama.
