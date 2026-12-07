INSERT INTO `kategori_pengaduan` (`id_kategori`, `nama_kategori`, `deskripsi_kategori`) VALUES
(1, 'Akademik', 'Kategori ini dipakai untuk semua pengaduan yang berkaitan dengan layanan akademik prodi dan fakultas, seperti jadwal kuliah, KRS, KHS, nilai mata kuliah yang belum muncul, perubahan data akademik, surat izin akademik, kendala dosen, dan urusan administrasi pembelajaran yang memengaruhi proses perkuliahan mahasiswa.'),
(2, 'Keuangan', 'Kategori ini dipakai untuk pengaduan yang berhubungan dengan pembayaran UKT, tagihan biaya kuliah, verifikasi pembayaran, kesalahan nominal, keringanan biaya, maupun kendala administrasi keuangan lainnya yang membuat mahasiswa tidak bisa melanjutkan proses akademik secara normal.'),
(3, 'Sarana dan Prasarana', 'Kategori ini digunakan untuk pengaduan terkait fasilitas fisik kampus, seperti kursi rusak, meja patah, LCD tidak menyala, AC tidak dingin, stopkontak bermasalah, toilet kotor, lemari laboratorium rusak, atau fasilitas lain yang mengganggu kenyamanan mahasiswa saat belajar di kelas maupun di laboratorium.');

INSERT INTO `mahasiswa` (`id_mhs`, `nim`, `nama_mhs`, `jenis_kelamin`, `angkatan`, `semester`, `kelas`, `no_hp`, `alamat`, `status_mhs`, `email`, `password`, `verifikasi_email`, `kode_otp`) VALUES
(1, '0725000001', 'Alya Putri', 'P', '2025', 2, 'SI-1', '081234000001', 'Medan', 'aktif', 'alya.si25@gmail.com', '0725000001', '2026-05-01', NULL),
(2, '0725000002', 'Rafi Pratama', 'L', '2025', 2, 'SI-2', '081234000002', 'Deli Serdang', 'aktif', 'rafi.si25@gmail.com', '0725000002', '2026-05-01', NULL),
(3, '0725000003', 'Nabila Zahra', 'P', '2025', 2, 'SI-3', '081234000003', 'Medan', 'aktif', 'nabila.si25@gmail.com', '0725000003', '2026-05-01', NULL),
(4, '0725000004', 'Fikri Ramadhan', 'L', '2024', 4, 'SI-4', '081234000004', 'Binjai', 'aktif', 'fikri.si24@gmail.com', '0725000004', '2026-05-02', NULL),
(5, '0725000005', 'Salsabila Aulia', 'P', '2024', 4, 'SI-5', '081234000005', 'Medan', 'aktif', 'salsa.si24@gmail.com', '0725000005', '2026-05-02', NULL),
(6, '0725000006', 'Rizky Maulana', 'L', '2024', 4, 'SI-6', '081234000006', 'Langkat', 'aktif', 'rizky.si24@gmail.com', '0725000006', '2026-05-02', NULL),
(7, '0725000007', 'Dinda Maharani', 'P', '2023', 6, 'SI-1', '081234000007', 'Medan', 'aktif', 'dinda.si23@gmail.com', '0725000007', '2026-05-03', NULL),
(8, '0725000008', 'Arif Nugroho', 'L', '2023', 6, 'SI-2', '081234000008', 'Tembung', 'aktif', 'arif.si23@gmail.com', '0725000008', '2026-05-03', NULL),
(9, '0725000009', 'Nisa Khairunnisa', 'P', '2022', 8, 'SI-3', '081234000009', 'Medan', 'aktif', 'nisa.si22@gmail.com', '0725000009', '2026-05-04', NULL),
(10, '0725000010', 'Farhan Akbar', 'L', '2022', 8, 'SI-4', '081234000010', 'Medan', 'aktif', 'farhan.si22@gmail.com', '0725000010', '2026-05-04', NULL),
(13, '4598649', 'tes', 'L', '2024', 5, 'SI-2', '081234000001', 'tes', 'aktif', 'haha@gmail.com', 'tes', '2026-06-30', NULL),
(15, '070897', 'anjayy bisa', 'L', '2024', 4, 'SI-6', '081234000001', 'mencirim', 'aktif', 'hoho@gmail.com', '123', '2026-07-05', NULL),
(16, '0702242129', 'Abdul Hartawan Hadinata Siregar', 'L', '2024', 4, 'SI-6', '085296795689', 'mencirim city', 'aktif', 'hartawanmedan123@gmail.com', '12345', '2026-07-05', NULL),
(17, '0702243216', 'Fikri Nasution', 'L', '2024', 4, 'SI-6', '085296795689', 'tembong', 'aktif', 'hartawanabdul026@gmail.com', '123456', '2026-07-06', '813824'),
(19, '0774328658', 'Edi Angkat', 'L', '2024', 4, 'SI-6', '085296795689', 'sutomo', 'aktif', 'abdulhartawan8@gmail.com', '123456', '2026-07-06', NULL);

INSERT INTO `petugas` (`id_petugas`, `nip`, `nama_petugas`, `jabatan`, `id_kategori`, `no_hp`, `email`, `password`, `verifikasi_email`) VALUES
(1, '198501012010011000', 'Andi Saputra', 'Petugas Akademik', 1, '081234100009', 'andi.saputra@gmail.com', '198501012010011000', '2026-05-01'),
(2, '198602142011011000', 'Budi Santoso', 'Petugas Keuangan', 2, '081234100002', 'budi.santoso@gmail.com', '198602142011011000', '2026-05-01'),
(3, '198703302012011000', 'Dimas Pratama', 'Petugas Sarpras', 3, '081234100003', 'dimas.pratama@gmail.com', '198703302012011000', '2026-05-01'),
(4, '358693', 'tes', 'rektor', 2, '085296795689', 'hartawanmedan123@gmail.com', 'tes', '2026-06-30'),
(5, '46356', 'tes', 'mahasiswa biasa', 3, '085296795689', 'haha@gmail.com', 'tes', '2026-06-30'),
(6, '12345678', 'Abdul Hartawan Hadinata Siregar', 'Pria Solo😈', 3, '085296795689', 'abdulhartawan8@gmail.com', '12345678', '2026-07-06');

INSERT INTO `pengaduan` (`id_pengaduan`, `id_mhs`, `id_kategori`, `judul_pengaduan`, `isi_pengaduan`, `file_bukti`, `status_pengaduan`, `tanggal_pengaduan`) VALUES
(1, 1, 3, 'Kursi Rusak di Ruang 301', 'Kursi di ruang 301 patah pada bagian kaki sehingga tidak bisa digunakan saat perkuliahan dan sangat mengganggu posisi duduk mahasiswa ketika kelas berlangsung.', 'bukti_001.jpg', 'pending', '2026-05-01'),
(2, 2, 1, 'KRS Tidak Muncul', 'Menu KRS belum tampil pada akun saya walaupun jadwal pengisian sudah dibuka sehingga saya tidak bisa mengisi mata kuliah yang seharusnya diambil pada semester ini.', 'bukti_002.png', 'diproses', '2026-05-01'),
(3, 3, 2, 'Tagihan UKT Tidak Sesuai', 'Nominal tagihan UKT saya muncul lebih besar dari yang dijelaskan pada awal semester dan saya membutuhkan pengecekan ulang agar tidak terjadi kesalahan pembayaran.', 'bukti_003.jpg', 'selesai', '2026-05-02'),
(4, 4, 3, 'LCD Proyektor Tidak Menyala', 'LCD di kelas tidak menampilkan gambar meskipun kabel sudah terpasang dengan benar sehingga materi kuliah tidak dapat ditampilkan secara optimal.', 'bukti_004.jpg', 'selesai', '2026-05-02'),
(5, 5, 1, 'Nilai Belum Muncul', 'Salah satu nilai mata kuliah belum tampil di sistem walaupun perkuliahan sudah selesai dan saya ingin memastikan apakah data tersebut belum diinput atau masih menunggu validasi dosen.', 'bukti_005.png', 'pending', '2026-05-03'),
(6, 6, 2, 'Pembayaran Belum Terverifikasi', 'Saya sudah melakukan pembayaran, tetapi status verifikasi masih tertunda di sistem sehingga saya tidak bisa melanjutkan proses administrasi berikutnya.', 'bukti_006.jpg', 'diproses', '2026-05-03'),
(7, 7, 3, 'AC Kelas Tidak Dingin', 'AC di ruang kelas terasa panas dan tidak mengeluarkan udara dingin secara normal sehingga suasana belajar menjadi tidak nyaman.', 'bukti_007.jpg', 'selesai', '2026-05-04'),
(8, 8, 1, 'Portal KRS Lambat', 'Saat membuka halaman KRS, sistem sangat lambat dan sering gagal saat menyimpan data sehingga saya khawatir data pengisian mata kuliah tidak tersimpan dengan benar.', 'bukti_008.png', 'selesai', '2026-05-05'),
(9, 9, 2, 'Permintaan Keringanan UKT', 'Saya ingin mengajukan keringanan UKT karena kondisi ekonomi keluarga sedang menurun dan saya berharap ada arahan lebih lanjut mengenai prosedur pengajuannya.', 'bukti_009.jpg', 'selesai', '2026-05-05'),
(10, 10, 3, 'Lemari Laboratorium Rusak', 'Pintu lemari penyimpanan alat laboratorium rusak dan tidak bisa ditutup rapat sehingga alat praktikum berisiko tidak aman saat disimpan.', 'bukti_010.jpg', 'diproses', '2026-05-06'),
(11, 1, 1, 'Surat Izin Akademik Belum Diproses', 'Surat izin akademik yang saya ajukan masih belum memiliki status di sistem dan saya membutuhkan kepastian agar tidak mengganggu proses perkuliahan yang sedang berjalan.', 'bukti_011.png', 'selesai', '2026-05-07'),
(12, 2, 3, 'Toilet Lantai 2 Kotor', 'Toilet lantai dua perlu dibersihkan karena kondisi kebersihannya sudah mengganggu kenyamanan mahasiswa yang menggunakan fasilitas tersebut setiap hari.', 'bukti_012.jpg', 'pending', '2026-05-08'),
(13, 3, 2, 'Data Tagihan Tidak Sesuai', 'Data tagihan semester ini berbeda dengan informasi yang saya terima saat registrasi ulang sehingga saya ingin dilakukan pemeriksaan ulang pada data administrasi keuangan saya.', 'bukti_013.png', 'selesai', '2026-05-09'),
(14, 4, 1, 'Nama di KRS Salah', 'Nama pada KRS masih salah dan perlu diperbaiki agar sesuai dengan identitas resmi mahasiswa karena kesalahan data dapat menimbulkan kendala pada administrasi akademik berikutnya.', 'bukti_014.jpg', 'diproses', '2026-05-10'),
(15, 5, 3, 'Stopkontak Kelas Bermasalah', 'Stopkontak di kelas sering longgar dan kadang tidak mengalirkan listrik dengan baik sehingga penggunaan alat bantu belajar menjadi terganggu.', 'bukti_015.png', 'selesai', '2026-05-11'),
(17, 1, 3, 'jadi gini lee', 'haaahh gitu lah pokoknya', 'bukti_6a43c6548eb30.jpeg', 'pending', '2026-06-30'),
(19, 6, 1, 'ada yang berak di celana', 'anjayyy', 'bukti_6a43b2cb13c58.png', 'tidak_valid', '2026-06-30'),
(20, 1, 3, 'tes', 'apakah bisa kalau filenya pdf?', 'bukti_6a43c6660a8b7.pdf', 'tidak_valid', '2026-06-30'),
(24, 6, 2, 'heheheh', 'tes', 'bukti_6a43e8d69d65e.png', 'pending', '2026-06-30'),
(25, 6, 1, 'hohoho', 'tes', 'bukti_6a43e8f02a0a8.jpeg', 'diproses', '2026-06-30'),
(26, 16, 1, 'jadi gini lee', 'haaahh gitu lah pokoknya', 'bukti_6a4a456fb2181.png', 'pending', '2026-07-05'),
(27, 19, 1, 'Nilai KHS Belum Muncul', 'Di portalsia nilai ipk saya untuk sem  ini belum keluar. bagaimana solusinya?', 'bukti_6a4b29257f01e.png', 'selesai', '2026-07-06');

INSERT INTO `tanggapan` (`id_tanggapan`, `id_pengaduan`, `id_petugas`, `tanggal_tanggapan`, `tanggapan`) VALUES
(1, 3, 2, '2026-05-04', 'Setelah dilakukan pengecekan, data tagihan sudah disesuaikan kembali dengan ketentuan resmi sehingga mahasiswa dapat melanjutkan pembayaran dengan nominal yang benar.'),
(2, 4, 3, '2026-05-05', 'LCD ruang kelas sudah diperiksa, kabel input diganti, dan perangkat berhasil digunakan kembali dengan kondisi normal.'),
(3, 7, 3, '2026-05-06', 'Peralatan AC telah diperiksa, dilakukan pembersihan, dan perbaikan ringan sehingga suhu ruangan kembali nyaman untuk kegiatan belajar.'),
(4, 9, 2, '2026-05-07', 'Pengajuan sudah diterima dan diteruskan ke bagian keuangan untuk proses verifikasi sesuai mekanisme yang berlaku di kampus.'),
(5, 11, 1, '2026-05-08', 'Pengajuan telah diverifikasi oleh petugas akademik dan status laporan sudah diperbarui menjadi selesai.'),
(6, 13, 2, '2026-05-10', 'Setelah verifikasi ulang, data tagihan sudah dipastikan benar dan sesuai dengan aturan administrasi yang berlaku di kampus.'),
(7, 15, 3, '2026-05-12', 'Stopkontak sudah diperbaiki dan dapat digunakan kembali untuk kebutuhan perkuliahan secara normal.'),
(8, 8, 1, '2026-06-30', 'uda selesai wak'),
(10, 19, 1, '2026-06-30', 'sok asik'),
(11, 20, 3, '2026-07-06', 'ga jadi deh'),
(12, 27, 1, '2026-07-06', 'Nilai Anda Sudah Kami Input dan sudah tampil di portalsia. silahkan cek kembali');

INSERT INTO `faq` (`id_faq`, `id_petugas`, `id_kategori`, `pertanyaan`, `jawaban`) VALUES
(1, 1, 1, 'Bagaimana cara login ke SILAPMA?', 'Mahasiswa dapat login menggunakan NIM dan password yang sudah terdaftar pada akun masing-masing, lalu setelah berhasil masuk sistem akan menampilkan dashboard mahasiswa yang berisi menu pengaduan, riwayat laporan, dan status penanganan yang sedang berjalan.'),
(2, 1, 1, 'Apakah pengaduan bisa diedit setelah dikirim?', 'Pengaduan masih bisa diedit selama statusnya masih pending, tetapi setelah status berubah menjadi diproses atau selesai maka isi laporan akan dikunci agar data yang sedang ditangani petugas tidak berubah di tengah proses pemeriksaan.'),
(3, 2, 2, 'Bagaimana jika saya salah menuliskan nominal pembayaran?', 'Jika mahasiswa salah menulis nominal pada pengaduan, maka laporan masih bisa diperbaiki selama statusnya belum diproses, tetapi setelah masuk tahap pemeriksaan data akan dianggap resmi sehingga perubahan isi tidak diperbolehkan lagi untuk menjaga ketepatan verifikasi keuangan.'),
(4, 2, 2, 'Apakah pengaduan keuangan harus dilengkapi bukti?', 'Ya, pengaduan keuangan sangat disarankan disertai bukti seperti slip pembayaran, tangkapan layar status transaksi, atau dokumen lain yang relevan agar petugas dapat memeriksa laporan lebih cepat dan menghindari kesalahan penafsiran saat validasi.'),
(5, 3, 3, 'Siapa yang menangani pengaduan sarana dan prasarana?', 'Semua pengaduan yang masuk ke kategori sarana dan prasarana dapat dilihat oleh seluruh petugas yang terdaftar pada kategori tersebut sehingga laporan tidak bergantung pada satu orang saja dan bisa segera ditindaklanjuti oleh petugas yang sedang bertugas.'),
(6, 3, 3, 'Kapan pengaduan dianggap selesai?', 'Pengaduan dianggap selesai setelah petugas memberikan tanggapan final yang menjelaskan hasil pemeriksaan, tindakan perbaikan, atau solusi yang diberikan, lalu status laporan diubah menjadi selesai sehingga pengaduan otomatis masuk ke riwayat mahasiswa.'),
(7, 1, 1, 'Mengapa pengaduan saya bersifat anonim?', 'Sistem SILAPMA dibuat agar identitas mahasiswa tidak ditampilkan kepada petugas demi menjaga kenyamanan dan mengurangi rasa khawatir saat melapor, walaupun data mahasiswa tetap tersimpan di database internal untuk keperluan riwayat dan pengelolaan sistem.'),
(8, 2, 2, 'Apakah satu pengaduan bisa memiliki banyak tanggapan?', 'Tidak, karena pada desain SILAPMA satu pengaduan hanya memiliki satu tanggapan resmi supaya alurnya tetap sederhana, tidak berubah menjadi percakapan seperti chat, dan hasil penyelesaian dapat dibaca dengan jelas oleh mahasiswa.'),
(9, 3, 3, 'Bagaimana cara melihat riwayat pengaduan?', 'Mahasiswa dapat melihat riwayat pengaduan pada menu history di dashboard, dan semua laporan yang sudah berstatus selesai akan tampil di sana sehingga mahasiswa bisa menelusuri seluruh pengaduan lama tanpa harus mencari satu per satu di daftar aktif.'),
(10, 1, 1, 'Apakah semua mahasiswa boleh memakai SILAPMA?', 'Tidak, karena sistem SILAPMA pada rancangan ini dikhususkan untuk mahasiswa Prodi Sistem Informasi saja agar pengelolaan data, pembatasan akses, dan penyesuaian layanan bisa lebih fokus pada kebutuhan prodi, fakultas, laboratorium, maupun bidang lain yang terkait.');
