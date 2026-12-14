
# Aplikasi Raport Kurikulum 2013

### Demo Aplikasi
- Alamat: http://infosa-media.net/nilai
- Level Administrator, username: admin, password: super90

### Petunjuk Install
1. Download aplikasi
2. Buat database, import dari folder `__db`
3. Jika nama database berubah, ubah settingan di `application/config/database.php`
4. Jika nama folder berubah, atau folder nilai tidak berada di bawah folder `www/htdocs`, ubah settingan `base_url`, di `application/config/config.php`
5. Akses aplikasi dengan alamat `http://localhost/nilai` atau jika dihosting `http://nama-domain.sch.id/nilai`

### Draft survei stakeholder
Jawaban yang belum dikirim disimpan sementara di `sessionStorage` pada tab browser yang sama,
terpisah untuk setiap akun, siswa, dan survei. Draft bukan pengiriman survei dan tidak
tersedia di perangkat lain. Jawaban pada pertanyaan yang berubah tidak dipulihkan.
Setelah konfirmasi berhasil, aplikasi menghapus draft; jika penyimpanan atau penghapusan
gagal, halaman menampilkan peringatan. Data draft dapat dibaca oleh pengguna lain yang
memakai tab tersebut, jadi hindari perangkat bersama dan tutup tab setelah selesai.
