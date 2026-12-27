# Walkthrough: penyempurnaan UI operasional

## Ringkasan

- Tampilan diselaraskan dengan token di `DESIGN.md`, termasuk ukuran teks, kontras, target sentuh, dan responsivitas.
- Navigasi mobile memakai sidebar dari kiri; menu konteks titik tiga dihapus.
- Presensi menyediakan pilihan status eksplisit, catatan, serta bilah simpan yang menetap.
- Halaman tagihan, siswa, dan tagihan anak diperbarui untuk tampilan mobile dan desktop; status aksi penting ditampilkan melalui banner.
- API daftar tagihan menyertakan kelas, jenis tagihan, nominal pembayaran aktif, dan sisa tagihan.
- Tes API memastikan wali hanya menerima tagihan anaknya dan pembayaran batal tidak masuk perhitungan.

## Pemeriksaan otomatis

- `vendor/bin/pint --dirty --format agent` — lulus.
- `php artisan test --compact` — 120 tes lulus.
- `npm run build` — berhasil. Build menampilkan peringatan bahwa paket opsional `fontaine` tidak tersedia.

## Pemeriksaan visual manual

Belum dilakukan. Periksa lebar 360px, 390px (termasuk zoom teks 200%), 1440px, serta print preview kuitansi A5 sebelum rilis.
