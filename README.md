# eResources Manager for SLiMS 9 (Poltek Theme)

Plugin manajemen dinamis untuk section **eResources** pada tema `template/poltek` (SLiMS 9 Bulian).

## Fitur Utama
- **Pengaturan Section**: Aktif/nonaktifkan section, ubah judul, subjudul, serta label & tautan tombol bawah.
- **Manajemen Item eResources**: Tambah, edit, hapus, aktif/nonaktifkan, dan atur urutan item.
- **Upload Gambar / Logo**: Unggah gambar (PNG, JPG, WEBP, GIF, SVG maks. 2 MB) langsung ke `images/eresources/` atau gunakan URL eksternal.
- **Responsif**: Tampilan admin dan OPAC otomatis menyesuaikan layar desktop, tablet, dan mobile.
- **Zero SQL Migration**: Tersimpan rapi sebagai JSON di tabel bawaan SLiMS `setting` (`poltek_eresources_config`).

## Instalasi
1. Pastikan folder `plugins/eresources-manager/` sudah berada di direktori `plugins/` SLiMS.
2. Login ke **Admin → System → Plugins**, aktifkan **eResources Manager**.
3. Refresh halaman Admin, lalu buka **System → eResources Manager**.
