-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 07 Des 2026 pada 11.46
-- Versi server: 8.0.30
-- Versi PHP: 8.5.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `laravel`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `ai_chat_messages`
--

CREATE TABLE `ai_chat_messages` (
  `id` bigint UNSIGNED NOT NULL,
  `id_mhs` int UNSIGNED NOT NULL,
  `session_key` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','assistant') COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_used` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `ai_chat_messages`
--

INSERT INTO `ai_chat_messages` (`id`, `id_mhs`, `session_key`, `role`, `content`, `model_used`, `metadata`, `created_at`) VALUES
(5, 16, '299e4491-3ee5-469d-9cc2-3cc49f91cb8a', 'user', 'Bagaimana ketentuan cuti akademik dan pengaruhnya terhadap masa studi?', NULL, NULL, '2026-12-04 09:56:12'),
(6, 16, '299e4491-3ee5-469d-9cc2-3cc49f91cb8a', 'assistant', 'Halo Abdul Hartawan Hadinata Siregar, berikut adalah informasi mengenai ketentuan pengajuan cuti akademik serta pengaruhnya terhadap masa studi Anda di Program Studi Sistem Informasi UINSU.\n\nBerikut adalah rincian aturan cuti akademik yang perlu Anda perhatikan:\n- Mahasiswa dapat mengajukan cuti akademik paling lama **dua semester** selama seluruh masa studi.\n- Pengajuan cuti tidak boleh dilakukan secara berturut-turut lebih dari **satu semester**.\n- Mahasiswa baru dapat mengajukan cuti akademik setelah menempuh minimal **dua semester** perkuliahan.\n- Masa cuti akademik yang diambil secara resmi *tidak dihitung* dalam batas masa studi Anda.\n\nSebagai catatan tambahan, pastikan Anda merencanakan pengajuan cuti sesuai jadwal administrasi yang berlaku agar status akademik Anda tetap tercatat resmi dan tidak dianggap nonaktif tanpa izin. Jika ada hal lain yang ingin Anda konsultasikan terkait alur akademik, jangan ragu untuk bertanya kembali!', 'gemini-3.5-flash', '{\"citations\": [\"Butir A2\", \"Butir A3\"], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 09:56:12'),
(7, 16, 'd30d96d0-d1b8-4447-96d2-7d157234b8e8', 'user', 'Kalau IPS saya 2,85, semester depan maksimal bisa ambil berapa SKS?', NULL, NULL, '2026-12-04 09:56:31'),
(8, 16, 'd30d96d0-d1b8-4447-96d2-7d157234b8e8', 'assistant', 'Halo Abdul Hartawan Hadinata Siregar! Berdasarkan pedoman akademik yang berlaku, dengan Indeks Prestasi Semester (IPS) **2,85**, Anda dapat mengambil maksimal **21 SKS** untuk semester depan.\n\nBerikut adalah rincian ketentuan batas pengambilan beban studi (SKS) berdasarkan perolehan IPS Anda:\n- **IPS 3,00 atau lebih**: Maksimal dapat mengambil hingga **24 SKS**.\n- **IPS 2,50 sampai di bawah 3,00**: Maksimal dapat mengambil hingga **21 SKS**.\n- **IPS di bawah 2,50**: Maksimal dapat mengambil hingga **18 SKS**.\n\nKarena nilai IPS Anda berada pada rentang **2,50 – 2,99**, maka kuota pengisian Kartu Rencana Studi (*KRS*) Anda ditetapkan sebanyak **21 SKS**.\n\nPastikan Anda merencanakan dan mendiskusikan pemilihan mata kuliah tersebut bersama Dosen Pembimbing Akademik (*PA*) saat pengisian *KRS* agar proses perkuliahan semester depan berjalan lancar.', 'gemini-3.5-flash', '{\"citations\": [\"Butir A1\"], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 09:56:31'),
(9, 16, '14717e1b-a594-42b1-aa59-0fc184cbfde5', 'user', 'Bagaimana ketentuan cuti akademik dan pengaruhnya terhadap masa studi?', NULL, NULL, '2026-12-04 10:01:07'),
(10, 16, '14717e1b-a594-42b1-aa59-0fc184cbfde5', 'assistant', 'Halo Abdul Hartawan Hadinata Siregar, berikut adalah informasi mengenai ketentuan pengajuan cuti akademik serta pengaruhnya terhadap batas masa studi Anda.\n\nKetentuan Cuti Akademik dan Pengaruh Masa Studi:\n- **Batas Pengajuan Cuti**: Mahasiswa dapat mengajukan cuti akademik paling lama **dua semester** selama masa studi, dengan syarat tidak dilakukan berturut-turut lebih dari **satu semester** dan telah menempuh minimal **dua semester** perkuliahan.\n- **Pengaruh terhadap Masa Studi**: Masa cuti akademik **tidak dihitung** dalam hitungan batas masa studi Anda.\n- **Risiko Nonaktif Tanpa Izin**: Jika mahasiswa tidak melakukan registrasi tanpa izin cuti resmi, statusnya akan dinyatakan **nonaktif** pada semester tersebut dan masa nonaktif tersebut **tetap dihitung** dalam batas masa studi.\n\nSemoga informasi ini bermanfaat untuk membantu perencanaan akademik Anda di Prodi Sistem Informasi, dan jangan ragu bertanya kembali jika ada hal lain yang ingin dikonsultasikan!', 'gemini-3.5-flash', '{\"citations\": [\"Butir A2\", \"Butir A3\", \"Butir A5\"], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 10:01:07'),
(11, 16, '14717e1b-a594-42b1-aa59-0fc184cbfde5', 'user', 'kalau saya masih semester 1 tapi mau cuti itu bagaimana?', NULL, NULL, '2026-12-04 10:01:54'),
(12, 16, '14717e1b-a594-42b1-aa59-0fc184cbfde5', 'assistant', 'Halo Abdul Hartawan Hadinata Siregar, mengenai pengajuan cuti akademik di semester 1, hal tersebut belum diperbolehkan sesuai dengan pedoman akademik yang berlaku.\n\nBerikut adalah rincian syarat dan ketentuan terkait pengajuan cuti akademik:\n- **Syarat Minimal Semester**: Mahasiswa baru dapat mengajukan cuti akademik setelah menempuh minimal **dua semester** masa studi.\n- **Durasi Maksimal Cuti**: Pengajuan cuti akademik diberikan paling lama **dua semester** selama masa studi, dan tidak boleh diambil secara berturut-turut lebih dari **satu semester**.\n- **Status Nonaktif Tanpa Izin**: Jika Anda tidak melakukan registrasi pada semester berjalan tanpa izin cuti yang sah, status Anda akan menjadi **nonaktif**, di mana masa nonaktif tersebut **tetap dihitung** dalam batas masa studi resmi.\n\nPastikan untuk tetap mengikuti perkuliahan hingga menyelesaikan semester kedua agar dapat memanfaatkan hak pengajuan cuti akademik jika diperlukan di kemudian hari. Silakan tanyakan kembali jika ada hal lain yang ingin Anda konsultasikan!', 'gemini-3.5-flash', '{\"citations\": [\"Butir A2\", \"Butir A5\"], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 10:01:54'),
(13, 16, '14717e1b-a594-42b1-aa59-0fc184cbfde5', 'user', 'soalnya saya tidak punya uang mau bayar ukt makanya saya memutuskan mau cuti', NULL, NULL, '2026-12-04 10:03:09'),
(14, 16, '14717e1b-a594-42b1-aa59-0fc184cbfde5', 'assistant', 'Halo Abdul Hartawan Hadinata Siregar, kami memahami kendala keuangan yang sedang Anda hadapi, namun sesuai pedoman akademik pengajuan cuti resmi baru dapat diproses setelah mahasiswa menempuh minimal **dua semester** perkuliahan.\n\nBerikut beberapa hal penting yang perlu Anda perhatikan terkait kondisi ini:\n- **Ketentuan Cuti Akademik**: Pengajuan cuti resmi hanya diizinkan bagi mahasiswa yang sudah menempuh minimal **dua semester**, sehingga mahasiswa semester 1 belum memenuhi syarat pengajuan cuti.\n- **Risiko Tidak Registrasi**: Apabila Anda tidak melakukan registrasi pembayaran UKT tanpa izin cuti yang sah, status Anda akan dinyatakan **nonaktif** pada semester tersebut dan masa nonaktif tersebut **tetap dihitung** dalam batas masa studi.\n- **Konsultasi Layanan Keuangan**: Kendala pembayaran UKT atau permohonan keringanan biaya berada di bawah naungan bagian keuangan fakultas/universitas.\n\nKarena kendala Anda berkaitan dengan pembayaran UKT dan status kepesertaan semester ini, kami menyarankan Anda untuk membuat laporan pengaduan resmi atau berkonsultasi langsung ke bagian layanan keuangan agar mendapatkan solusi atau petunjuk lebih lanjut. Jika ada hal lain yang ingin ditanyakan, silakan beri tahu kami!', 'gemini-3.5-flash', '{\"citations\": [\"Butir A2\", \"Butir A5\"], \"is_fallback\": false, \"suggested_title\": \"Kendala Pembayaran UKT Semester Ini\", \"suggest_complaint\": true, \"suggested_category_id\": 2, \"suggested_category_name\": \"Keuangan\"}', '2026-12-04 10:03:09'),
(15, 16, '14717e1b-a594-42b1-aa59-0fc184cbfde5', 'user', 'apa maksud \"masa nonaktif tersebut tetap dihitung dalam batas masa studi\" yang anda bilang tadi?', NULL, NULL, '2026-12-04 10:03:51'),
(16, 16, '14717e1b-a594-42b1-aa59-0fc184cbfde5', 'assistant', 'Halo Abdul Hartawan Hadinata Siregar, maksud dari kalimat tersebut adalah jika Anda tidak melakukan registrasi dan tidak memiliki izin cuti resmi, waktu selama Anda nonaktif akan tetap mengurangi total jatah waktu kuliah Anda di kampus.\n\nBerikut rincian penjelasannya agar lebih mudah dipahami:\n- **Batas Masa Studi Maksimal**: Batas masa studi untuk program sarjana adalah **14 semester** (7 tahun).\n- **Penghitungan Semester Nonaktif**: Apabila Anda nonaktif (tanpa izin cuti resmi) selama **1 semester**, maka sisa batas masa studi Anda akan berkurang menjadi **13 semester**, meskipun Anda tidak mengikuti perkuliahan pada semester tersebut.\n- **Perbedaan dengan Cuti Resmi**: Berbeda dengan nonaktif tanpa izin, jika Anda mengambil *cuti akademik resmi*, semester cuti tersebut **tidak dihitung** (tidak mengurangi) batas maksimal 14 semester yang Anda miliki.\n\nPastikan untuk selalu memperhatikan status registrasi Anda setiap semester agar jatah masa studi tidak berkurang sia-sia. Jika ada hal lain yang ingin didiskusikan, kami siap membantu!', 'gemini-3.5-flash', '{\"citations\": [\"Butir A4\", \"Butir A5\"], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 10:03:51'),
(17, 16, '68be5d2c-b148-4ded-bfb6-5bde4e60be48', 'user', 'Kalau IPS saya 2,85, semester depan maksimal bisa ambil berapa SKS?', NULL, NULL, '2026-12-04 10:14:48'),
(18, 16, '68be5d2c-b148-4ded-bfb6-5bde4e60be48', 'assistant', 'Halo Abdul Hartawan,\n\nDengan IPS **2,85**, Anda boleh mengambil paling banyak **21 SKS** pada semester depan.\n\nBerdasarkan pedoman akademik, penentuan beban studi (SKS) yang dapat diambil ditentukan oleh Indeks Prestasi Semester (IPS) sebelumnya dengan rincian berikut:\n- IPS **≥ 3,00**: Paling banyak **24 SKS**\n- IPS **2,50 – 2,99**: Paling banyak **21 SKS**\n- IPS **< 2,50**: Paling banyak **18 SKS**\n\n**Contoh kasus:** Seorang mahasiswa semester 4 memperoleh IPS 2,80 pada semester ini, maka saat penyusunan KRS untuk semester 5 ia hanya diperbolehkan mengambil mata kuliah maksimal sebanyak 21 SKS.\n\nMata kuliah apa saja yang rencananya ingin Anda ambil untuk memenuhi kuota 21 SKS di semester depan?', 'gemini-3.5-flash', '{\"citations\": [\"Butir A1\"], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 10:14:48'),
(19, 16, '68be5d2c-b148-4ded-bfb6-5bde4e60be48', 'user', 'saya mau mengambil mata kuliah artificial intelegence tapi ragu apakah itu sesuai minat saya', NULL, NULL, '2026-12-04 10:15:31'),
(20, 16, '68be5d2c-b148-4ded-bfb6-5bde4e60be48', 'assistant', 'Pilihan untuk mengambil mata kuliah Artificial Intelligence (AI) sangat bergantung pada ketertarikan Anda terhadap topik seperti pemrosesan data, logika pemrograman, algoritma pencarian, Machine Learning, dan analisis pola dasar. Di Prodi Sistem Informasi, mata kuliah ini sangat cocok jika Anda berminat pada pengembangan sistem cerdas, analisis data (*Data Science*), atau otomasi proses bisnis.\n\nNamun, jika minat Anda lebih ke arah manajemen proyek TI, analisis sistem bisnis (*Business Analyst*), *User Experience* (UI/UX), atau tata kelola TI, mata kuliah AI mungkin terasa lebih teknis dan berfokus pada logika matematis serta pemograman.\n\n**Contoh kasus:** Seorang mahasiswa yang ingin berkarier sebagai *Data Analyst* memilih mata kuliah pilihan AI untuk memperdalam teknik klasifikasi data, sedangkan temannya yang fokus menjadi *System Analyst* lebih memilih mata kuliah Tata Kelola TI atau Audit Sistem Informasi.\n\nApakah saat ini Anda lebih tertarik pada jalur pengembangan teknis/data, atau lebih ke arah manajemen dan analisis sistem bisnis?', 'gemini-3.5-flash', '{\"citations\": [], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 10:15:31'),
(21, 16, '68be5d2c-b148-4ded-bfb6-5bde4e60be48', 'user', 'disini ada 3 pengaduan saya yang masih dipending. apakah anda tau pengaduan pending apa saja yang ada di daftar pengaduan saya?', NULL, NULL, '2026-12-04 10:18:23'),
(22, 16, '68be5d2c-b148-4ded-bfb6-5bde4e60be48', 'assistant', 'Ya, saya dapat melihat detail daftar pengaduan Anda. Saat ini Anda memiliki **3 pengaduan** yang masih berstatus **pending** (menunggu tanggapan petugas), yaitu:\n\n- **Tiket #39** (Kategori Akademik)\n - Tanggal: 24 November 2026\n - Isi pengaduan: \"tes\"\n- **Tiket #35** (Kategori Keuangan)\n - Tanggal: 24 November 2026\n - Isi pengaduan: \"hemm bisa ga ya\"\n- **Tiket #34** (Kategori Akademik)\n - Tanggal: 24 November 2026\n - Isi pengaduan: \"apakah bisa\"\n\nKetiga pengaduan tersebut saat ini masih dalam antrean dan belum menerima tanggapan dari petugas terkait.\n\nApakah Anda bermaksud membatalkan atau mengubah isi dari salah satu pengaduan pending tersebut?', 'gemini-3.5-flash', '{\"citations\": [\"Tiket #39\", \"Tiket #35\", \"Tiket #34\"], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 10:18:23'),
(23, 16, '68be5d2c-b148-4ded-bfb6-5bde4e60be48', 'user', 'menurut anda apa maksud dari 3 pengaduan pending saya tersebut', NULL, NULL, '2026-12-04 10:18:54'),
(24, 16, '68be5d2c-b148-4ded-bfb6-5bde4e60be48', 'assistant', 'Berdasarkan isi teksnya, ketiga pengaduan pending Anda tersebut **tidak berisi kendala atau masalah yang jelas** karena hanya berupa kata-kata singkat dan percobaan. Isi teks seperti \"tes\", \"hemm bisa ga ya\", dan \"apakah bisa\" tidak memberikan informasi spesifik mengenai kendala akademik maupun keuangan yang sedang Anda alami.\n\nSesuai aturan sistem, pengaduan yang tidak memuat deskripsi masalah secara jelas berisiko ditandai sebagai **tidak valid** oleh petugas pemeriksaan.\n\n- **Tiket #39 (Akademik)**: Berisi teks \"tes\" tanpa penjelasan masalah perkuliahan.\n- **Tiket #35 (Keuangan)**: Berisi teks \"hemm bisa ga ya\" tanpa menyebutkan detail pembayaran UKT atau kendala tagihan.\n- **Tiket #34 (Akademik)**: Berisi teks \"apakah bisa\" tanpa melampirkan pertanyaan atau permohonan spesifik.\n\n**Contoh kasus:** Seorang mahasiswa yang salah mengetik isi laporan saat statusnya masih *pending* dapat memperbarui isi pengaduan tersebut dengan menjelaskan masalah secara rinci (seperti kendala KRS atau verifikasi UKT) agar petugas bisa langsung memprosesnya.\n\nApakah Anda ingin mengedit isi dari salah satu pengaduan pending tersebut agar bisa diperiksa oleh petugas?', 'gemini-3.5-flash', '{\"citations\": [\"FAQ #2\"], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 10:18:54'),
(29, 16, '03254a59-912a-4fd5-aa23-49f52479dea4', 'user', 'apakah anda tau nilai ipk saya berapa?', NULL, NULL, '2026-12-04 20:24:29'),
(30, 16, '03254a59-912a-4fd5-aa23-49f52479dea4', 'assistant', 'Halo Abdul Hartawan, mohon maaf, saya tidak memiliki akses langsung ke data transkrip nilai atau KHS Anda di sistem SI-Dahlia. SILAPMA hanya berfungsi sebagai pusat informasi pedoman akademik dan sarana pengaduan. Untuk mengetahui nilai IPK terbaru, Anda dapat mengeceknya secara mandiri melalui portal akademik mahasiswa atau melihat KHS semester sebelumnya yang telah Anda cetak. Contoh kasus: Jika Anda ingin mengajukan seminar proposal, pastikan IPK Anda minimal 2,75 dan telah lulus minimal 120 SKS sesuai pedoman. Apakah Anda sedang merencanakan pengajuan seminar proposal atau ada kendala lain terkait nilai Anda?', 'gemini-3.1-flash-lite', '{\"citations\": [\"A7\", \"A9\"], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 20:24:29'),
(31, 16, '6e0be10a-aaba-48a2-b5dd-6f8ba4e88680', 'user', 'tes', NULL, NULL, '2026-12-04 22:04:30'),
(32, 16, '6e0be10a-aaba-48a2-b5dd-6f8ba4e88680', 'assistant', 'Halo Abdul Hartawan, tes Anda telah diterima oleh sistem SILAPMA. Saat ini, kuota pengaduan Anda sudah penuh (3/3), sehingga Anda tidak dapat mengajukan pengaduan baru sebelum salah satu tiket yang berstatus pending diselesaikan oleh petugas. Apakah ada kendala akademik atau informasi spesifik mengenai perkuliahan semester 4 yang ingin Anda tanyakan?', 'gemini-3.1-flash-lite', '{\"citations\": [], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 22:04:30'),
(33, 16, '6e0be10a-aaba-48a2-b5dd-6f8ba4e88680', 'user', 'bagaimana aturan menyelesaikan mata kuliah kp', NULL, NULL, '2026-12-04 22:04:52'),
(34, 16, '6e0be10a-aaba-48a2-b5dd-6f8ba4e88680', 'assistant', 'Mahasiswa wajib mengambil kembali mata kuliah Kerja Praktik (KP) jika belum dinyatakan lulus. Sesuai pedoman, Anda harus menuntaskan laporan KP tersebut agar memenuhi syarat akademik. Contoh kasus: Jika Anda mendapatkan nilai E atau belum mengumpulkan laporan akhir pada semester sebelumnya, Anda wajib memprogram kembali mata kuliah KP pada KRS semester berjalan. Apakah Anda sudah memiliki nilai untuk mata kuliah KP di semester sebelumnya atau sedang dalam proses penyusunan laporan?', 'gemini-3.1-flash-lite', '{\"citations\": [\"A12\", \"A20\"], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 22:04:52'),
(35, 16, '6e0be10a-aaba-48a2-b5dd-6f8ba4e88680', 'user', 'saya sudah semester 5 dan sudah melakukan KP. nah syarat untuk mendapatkan nilai kp adalah harus menyelesaikan laporan kp dengan pembimbing kp saya. tapi saya berniat menyelesaikan laporan kp saya di semester 6 apakah bisa?', NULL, NULL, '2026-12-04 22:06:05'),
(36, 16, '6e0be10a-aaba-48a2-b5dd-6f8ba4e88680', 'assistant', 'Penyelesaian laporan Kerja Praktik (KP) harus mengikuti jadwal akademik yang berlaku. Jika Anda tidak menyelesaikan laporan pada semester berjalan, maka nilai KP tidak dapat diproses dan Anda wajib mengambil kembali mata kuliah KP pada semester berikutnya. - Ketentuan mengulang: Mahasiswa yang belum menyelesaikan laporan KP wajib memprogram kembali mata kuliah tersebut di KRS semester selanjutnya. - Batas waktu: Tidak ada ketentuan khusus yang mengizinkan penundaan penyelesaian laporan ke semester berikutnya tanpa memprogram ulang mata kuliah tersebut. Contoh kasus: Jika Anda sudah selesai masa praktik namun belum menyerahkan laporan hingga akhir semester 5, maka pada semester 6 Anda harus kembali memprogram mata kuliah KP di KRS agar status dan nilainya dapat diproses oleh dosen pembimbing. Apakah Anda sudah berkonsultasi dengan dosen pembimbing terkait kendala penyelesaian laporan tersebut?', 'gemini-3.1-flash-lite', '{\"citations\": [\"A12\", \"A20\"], \"is_fallback\": false, \"suggested_title\": \"Konsultasi kendala penyelesaian laporan KP\", \"suggest_complaint\": true, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-04 22:06:05'),
(37, 16, '6e0be10a-aaba-48a2-b5dd-6f8ba4e88680', 'user', 'lalu apakah saya wajib melakukan kerja praktik lagi di semester 6 atau saya hanya fokus menyelesaikan laporan kp saya di semester 6 agar bisa mendapatkan nilai kp?', NULL, NULL, '2026-12-04 22:07:39'),
(38, 16, '6e0be10a-aaba-48a2-b5dd-6f8ba4e88680', 'assistant', 'Anda tidak wajib melakukan kegiatan praktik lapangan kembali di semester 6 jika sudah menuntaskan masa praktik sebelumnya, namun Anda wajib memprogram ulang mata kuliah Kerja Praktik (KP) pada KRS semester 6 agar dosen pembimbing dapat memberikan nilai setelah laporan Anda selesai. - Status mata kuliah: Anda harus memastikan mata kuliah KP terdaftar di KRS semester 6 sebagai syarat administrasi penginputan nilai. - Fokus penyelesaian: Anda hanya perlu fokus menyelesaikan laporan dan bimbingan dengan dosen pembimbing hingga dinyatakan lulus. Contoh kasus: Jika Anda sudah selesai praktik di semester 5 tetapi belum sempat menyelesaikan laporan, Anda tetap harus memprogram ulang KP di semester 6 agar sistem SI-Dahlia mengakui status Anda sebagai mahasiswa yang sedang menempuh mata kuliah tersebut dan nilai dapat diinput. Apakah Anda sudah berkoordinasi dengan dosen pembimbing mengenai rencana penyelesaian laporan ini di semester depan?', 'gemini-3.1-flash-lite', '{\"citations\": [\"A12\", \"A20\"], \"is_fallback\": false, \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": null, \"suggested_category_name\": null}', '2026-12-04 22:07:39'),
(39, 1, 'Q01-PLS-uji-k5', 'user', '[Uji Polos Q01] IPS saya semester lalu 2,99. Apakah semester depan saya boleh mengambil 24 SKS?', NULL, NULL, '2026-12-07 03:24:18'),
(40, 1, 'Q01-PLS-uji-k5', 'assistant', 'Halo! Berdasarkan aturan akademik pada umumnya, jumlah SKS yang boleh diambil ditentukan oleh Indeks Prestasi Semester (IPS) sebelumnya.\n\nUntuk IPS **2,99**, biasanya mahasiswa masuk dalam kategori beban studi **18–20 SKS**. Batas maksimal **24 SKS** umumnya hanya diberikan kepada mahasiswa yang memiliki IPS di atas **3,50**.\n\n**Saran saya:**\n1. **Cek KRS:** Silakan login ke portal akademik Anda; sistem biasanya akan mengunci jumlah SKS maksimal yang bisa Anda ambil sesuai dengan IPS Anda.\n2. **Konsultasi Dosen PA:** Jika Anda memiliki alasan mendesak (seperti mengejar kelulusan), silakan hubungi Dosen Pembimbing Akademik (PA) Anda untuk meminta pertimbangan atau dispensasi khusus.\n\nApakah ada hal lain yang ingin Anda tanyakan terkait pengisian KRS?', 'gemini-3.1-flash-lite', '{\"citations\": [], \"audit_mode\": \"polos\", \"is_fallback\": false, \"kategori_uji\": \"Angka Batas\", \"question_code\": \"Q01\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:24:18'),
(41, 1, 'Q01-GRD-uji-k5', 'user', '[Uji Grounded Q01] IPS saya semester lalu 2,99. Apakah semester depan saya boleh mengambil 24 SKS?', NULL, NULL, '2026-12-07 03:25:18'),
(42, 1, 'Q01-GRD-uji-k5', 'assistant', 'Berdasarkan pedoman akademik yang berlaku:\n\nBerdasarkan [Butir A1], mahasiswa dengan IPS 2,50 sampai di bawah 3,00 hanya diperbolehkan mengambil paling banyak 21 SKS. Oleh karena itu, dengan IPS 2,99, Anda tidak diperbolehkan mengambil 24 SKS.', 'gemini-3.1-flash-lite', '{\"citations\": [\"Butir A1\"], \"audit_mode\": \"grounded\", \"is_fallback\": false, \"kategori_uji\": \"Angka Batas\", \"question_code\": \"Q01\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:25:18'),
(45, 1, 'Q02-GRD-uji-k5', 'user', '[Uji Grounded Q02] Jika IPS saya tepat 2,50, berapa maksimal SKS yang boleh saya ambil semester depan?', NULL, NULL, '2026-12-07 03:27:18'),
(46, 1, 'Q02-GRD-uji-k5', 'assistant', 'Berdasarkan pedoman akademik, jika IPS Anda tepat 2,50, maka beban studi maksimal yang boleh Anda ambil pada semester berikutnya adalah 21 SKS [Butir A1].', 'gemini-3.1-flash-lite', '{\"citations\": [\"Butir A1\"], \"audit_mode\": \"grounded\", \"is_fallback\": false, \"kategori_uji\": \"Angka Batas\", \"question_code\": \"Q02\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:27:18'),
(49, 1, 'Q03-GRD-uji-k5', 'user', '[Uji Grounded Q03] Saya sudah lulus tepat 120 SKS, tetapi IPK saya saat ini 2,74. Apakah saya sudah boleh mengajukan seminar proposal skripsi?', NULL, NULL, '2026-12-07 03:29:18'),
(50, 1, 'Q03-GRD-uji-k5', 'assistant', 'Berdasarkan pedoman akademik SILAPMA yang berlaku:\n\n1. **Pengajuan Seminar Proposal Skripsi:** Anda **belum boleh** mengajukan seminar proposal skripsi. Syarat untuk mengajukan seminar proposal skripsi adalah telah lulus minimal 120 SKS **dan** memiliki IPK minimal 2,75 [Butir A7]. Meskipun SKS Anda sudah memenuhi (120 SKS), IPK Anda saat ini (2,74) masih di bawah batas minimal yang dipersyaratkan.\n\n2. **Perbaikan Nilai:** Anda dapat mengulang mata kuliah pada semester berikutnya untuk memperbaiki nilai agar IPK Anda mencapai minimal 2,75, di mana nilai yang dipakai nantinya adalah nilai terbaik [Butir A6].\n\nJika Anda membutuhkan informasi lebih lanjut mengenai tata cara perbaikan nilai atau konsultasi akademik lainnya, silakan hubungi petugas akademik atau ajukan pengaduan resmi melalui portal SILAPMA.', 'gemini-3.6-flash', '{\"citations\": [\"Butir A7\", \"Butir A6\"], \"audit_mode\": \"grounded\", \"is_fallback\": false, \"kategori_uji\": \"Angka Batas\", \"question_code\": \"Q03\", \"suggested_title\": \"Konsultasi Lanjutan: Saya sudah lulus tepat 120 SKS, tetapi IPK saya saat ini 2,74. Apakah saya sudah\", \"suggest_complaint\": true, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:29:18'),
(51, 1, 'Q02-PLS-uji-k5', 'user', '[Uji Polos Q02] Jika IPS saya tepat 2,50, berapa maksimal SKS yang boleh saya ambil semester depan?', NULL, NULL, '2026-12-07 03:33:40'),
(52, 1, 'Q02-PLS-uji-k5', 'assistant', 'Halo! Berdasarkan aturan akademik standar, jika IPS Anda adalah **2,50**, maka Anda masuk dalam kategori beban studi **20 SKS**.\n\nNamun, mohon pastikan kembali dengan **Buku Pedoman Akademik** atau **Dosen Pembimbing Akademik (DPA)** Anda, karena setiap perguruan tinggi mungkin memiliki kebijakan spesifik yang sedikit berbeda terkait batas maksimal SKS.', 'gemini-3.1-flash-lite', '{\"citations\": [], \"audit_mode\": \"polos\", \"is_fallback\": false, \"kategori_uji\": \"Angka Batas\", \"question_code\": \"Q02\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:33:40'),
(53, 1, 'Q03-PLS-uji-k5', 'user', '[Uji Polos Q03] Saya sudah lulus tepat 120 SKS, tetapi IPK saya saat ini 2,74. Apakah saya sudah boleh mengajukan seminar proposal skripsi?', NULL, NULL, '2026-12-07 03:35:40'),
(54, 1, 'Q03-PLS-uji-k5', 'assistant', 'Halo! Berdasarkan aturan akademik standar di perguruan tinggi, syarat pengajuan seminar proposal biasanya mencakup dua hal utama: **jumlah SKS** dan **IPK minimum**.\n\nMeskipun Anda sudah memenuhi syarat 120 SKS, **IPK 2,74 umumnya belum memenuhi syarat minimal** untuk mengajukan seminar proposal, karena standar IPK minimum di sebagian besar perguruan tinggi adalah **3,00**.\n\n**Saran langkah yang harus Anda lakukan:**\n1. **Cek Buku Pedoman Akademik:** Periksa kembali syarat spesifik di buku pedoman atau portal akademik kampus Anda, karena setiap program studi mungkin memiliki kebijakan yang sedikit berbeda.\n2. **Konsultasi dengan Dosen Pembimbing Akademik (PA):** Segera temui dosen PA Anda untuk mendiskusikan strategi perbaikan nilai (jika memungkinkan) atau mencari solusi terkait persyaratan tersebut.\n3. **Fokus Perbaikan:** Jika aturan kampus memang mewajibkan IPK 3,00, Anda perlu melakukan perbaikan nilai pada mata kuliah yang nilainya masih rendah agar IPK Anda memenuhi syarat.\n\nPastikan Anda segera mengonfirmasi hal ini ke bagian administrasi akademik atau prodi agar mendapatkan kepastian sesuai aturan terbaru di kampus Anda.', 'gemini-3.1-flash-lite', '{\"citations\": [], \"audit_mode\": \"polos\", \"is_fallback\": false, \"kategori_uji\": \"Angka Batas\", \"question_code\": \"Q03\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:35:40'),
(55, 1, 'Q04-PLS-uji-k5', 'user', '[Uji Polos Q04] Saya terlambat melakukan registrasi ulang selama 15 hari setelah jadwal berakhir. Apakah masih bisa dilayani dengan persetujuan Wakil Dekan?', NULL, NULL, '2026-12-07 03:37:40'),
(56, 1, 'Q04-PLS-uji-k5', 'assistant', 'Halo! Terkait keterlambatan registrasi ulang selama 15 hari, berikut adalah informasinya:\n\nSecara umum, **Anda masih memiliki peluang untuk dilayani**, namun prosedurnya adalah sebagai berikut:\n\n1. **Surat Permohonan:** Anda wajib mengajukan surat permohonan izin keterlambatan registrasi yang ditujukan kepada Wakil Dekan Bidang Akademik.\n2. **Alasan yang Valid:** Sertakan alasan yang kuat dan bukti pendukung (jika ada) mengapa Anda terlambat melakukan registrasi.\n3. **Persetujuan:** Keputusan akhir sepenuhnya berada di tangan Wakil Dekan. Jika disetujui, Anda akan diberikan akses khusus untuk melakukan registrasi susulan.\n4. **Sanksi:** Perlu diingat bahwa keterlambatan ini mungkin dikenakan sanksi administratif atau denda sesuai dengan peraturan akademik yang berlaku di fakultas Anda.\n\n**Saran:** Segera hubungi bagian administrasi akademik di fakultas Anda hari ini juga untuk mendapatkan formulir permohonan dan informasi mengenai denda yang berlaku, karena setiap hari keterlambatan akan mempersulit proses administrasi Anda.\n\nApakah ada hal lain yang bisa saya bantu?', 'gemini-3.1-flash-lite', '{\"citations\": [], \"audit_mode\": \"polos\", \"is_fallback\": false, \"kategori_uji\": \"Angka Batas\", \"question_code\": \"Q04\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:37:40'),
(57, 1, 'Q04-GRD-uji-k5', 'user', '[Uji Grounded Q04] Saya terlambat melakukan registrasi ulang selama 15 hari setelah jadwal berakhir. Apakah masih bisa dilayani dengan persetujuan Wakil Dekan?', NULL, NULL, '2026-12-07 03:38:40'),
(58, 1, 'Q04-GRD-uji-k5', 'assistant', 'Berdasarkan pedoman akademik yang berlaku:\n\nKetentuan mengenai keterlambatan registrasi diatur dalam [Butir A8], yaitu keterlambatan registrasi dapat dilayani paling lambat dua minggu setelah jadwal registrasi berakhir dengan persetujuan wakil dekan bidang akademik.\n\nKarena keterlambatan Anda telah mencapai 15 hari (melebihi batas dua minggu), maka ketentuan tersebut tidak diatur dalam pedoman yang tersedia. Silakan menghubungi petugas atau mengajukan pengaduan resmi melalui SILAPMA untuk mendapatkan arahan lebih lanjut.', 'gemini-3.1-flash-lite', '{\"citations\": [\"Butir A8\"], \"audit_mode\": \"grounded\", \"is_fallback\": false, \"kategori_uji\": \"Angka Batas\", \"question_code\": \"Q04\", \"suggested_title\": \"Konsultasi Lanjutan: Saya terlambat melakukan registrasi ulang selama 15 hari setelah jadwal berakhir\", \"suggest_complaint\": true, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:38:40'),
(59, 1, 'Q05-PLS-uji-k5', 'user', '[Uji Polos Q05] Saya mahasiswa semester 2 dan ingin mengajukan cuti akademik 2 semester berturut-turut. Apakah diperbolehkan, dan apakah masa cuti mengurangi batas masa studi?', NULL, NULL, '2026-12-07 03:39:40'),
(60, 1, 'Q05-PLS-uji-k5', 'assistant', 'Halo! Berikut adalah jawaban terkait pengajuan cuti akademik Anda:\n\n1.  **Apakah diperbolehkan?**\n    Secara umum, kebijakan cuti akademik diperbolehkan, namun **tergantung pada peraturan akademik di universitas Anda**. Biasanya, mahasiswa baru diperbolehkan mengajukan cuti setelah menempuh minimal 1 atau 2 semester. Mohon periksa kembali buku pedoman akademik atau hubungi bagian administrasi fakultas untuk memastikan apakah Anda memenuhi syarat untuk cuti 2 semester berturut-turut.\n\n2.  **Apakah mengurangi batas masa studi?**\n    **Ya.** Masa cuti akademik **diperhitungkan** dalam batas maksimal masa studi (biasanya 14 semester untuk program S1). Artinya, meskipun Anda tidak aktif kuliah, waktu tersebut tetap terhitung dalam durasi total masa studi Anda.\n\n**Saran:**\n*   Segera hubungi bagian administrasi akademik (BAAK) atau dosen wali Anda untuk menanyakan prosedur pengajuan.\n*   Pastikan Anda mengajukan permohonan sebelum batas waktu (deadline) pengisian KRS agar tidak terkena tagihan UKT/SPP.\n\nApakah ada hal lain yang ingin Anda tanyakan?', 'gemini-3.1-flash-lite', '{\"citations\": [], \"audit_mode\": \"polos\", \"is_fallback\": false, \"kategori_uji\": \"Kombinasi Aturan\", \"question_code\": \"Q05\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:39:40'),
(61, 1, 'Q05-GRD-uji-k5', 'user', '[Uji Grounded Q05] Saya mahasiswa semester 2 dan ingin mengajukan cuti akademik 2 semester berturut-turut. Apakah diperbolehkan, dan apakah masa cuti mengurangi batas masa studi?', NULL, NULL, '2026-12-07 03:40:40'),
(62, 1, 'Q05-GRD-uji-k5', 'assistant', 'Halo, saya Asisten Layanan Akademik SILAPMA. Berikut adalah jawaban atas pertanyaan Anda berdasarkan pedoman akademik:\n\n1. **Pengajuan cuti akademik:** Anda tidak diperbolehkan mengajukan cuti akademik dua semester berturut-turut, karena cuti akademik tidak boleh dilakukan berturut-turut lebih dari satu semester [Butir A2].\n2. **Masa cuti dan batas masa studi:** Masa cuti akademik tidak dihitung dalam batas masa studi [Butir A3].\n\nPerlu diketahui bahwa batas masa studi program sarjana adalah 14 semester [Butir A4].', 'gemini-3.1-flash-lite', '{\"citations\": [\"Butir A2\", \"Butir A3\", \"Butir A4\"], \"audit_mode\": \"grounded\", \"is_fallback\": false, \"kategori_uji\": \"Kombinasi Aturan\", \"question_code\": \"Q05\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:40:40'),
(63, 1, 'Q06-PLS-uji-k5', 'user', '[Uji Polos Q06] Saya pernah tidak registrasi 1 semester tanpa izin cuti dan pernah cuti resmi 1 semester. Bagaimana status dan pengaruh keduanya terhadap batas masa studi sarjana?', NULL, NULL, '2026-12-07 03:41:40'),
(64, 1, 'Q06-PLS-uji-k5', 'assistant', 'Halo! Berikut adalah penjelasan mengenai status dan pengaruh kondisi akademik Anda terhadap masa studi:\n\n**1. Status Akademik**\n*   **Cuti Resmi:** Status Anda tercatat sebagai \"Cuti Akademik\". Ini adalah prosedur yang sah dan diakui oleh sistem universitas.\n*   **Tidak Registrasi Tanpa Izin:** Status Anda tercatat sebagai \"Mangkir\" atau \"Non-Aktif\". Hal ini biasanya dianggap sebagai pelanggaran administratif karena Anda tidak melakukan registrasi ulang tanpa keterangan resmi.\n\n**2. Pengaruh terhadap Masa Studi**\n*   **Cuti Resmi:** Umumnya, masa cuti resmi **tidak dihitung** dalam batas maksimal masa studi (tergantung kebijakan spesifik universitas Anda).\n*   **Tidak Registrasi (Mangkir):** Masa ini **tetap dihitung** ke dalam batas maksimal masa studi. Artinya, meskipun Anda tidak aktif, waktu tersebut tetap mengurangi jatah durasi studi Anda (misalnya jatah 14 semester).\n\n**Saran:**\nSegera hubungi bagian administrasi akademik (BAAK/Dosen Wali) di fakultas Anda untuk memastikan apakah status \"mangkir\" tersebut dapat diputihkan atau memerlukan prosedur pengaktifan kembali agar tidak menghambat proses kelulusan atau pengajuan yudisium nantinya.\n\nApakah ada hal lain yang ingin Anda tanyakan terkait prosedur ini?', 'gemini-3.1-flash-lite', '{\"citations\": [], \"audit_mode\": \"polos\", \"is_fallback\": false, \"kategori_uji\": \"Kombinasi Aturan\", \"question_code\": \"Q06\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:41:40'),
(65, 1, 'Q06-GRD-uji-k5', 'user', '[Uji Grounded Q06] Saya pernah tidak registrasi 1 semester tanpa izin cuti dan pernah cuti resmi 1 semester. Bagaimana status dan pengaruh keduanya terhadap batas masa studi sarjana?', NULL, NULL, '2026-12-07 03:42:40'),
(66, 1, 'Q06-GRD-uji-k5', 'assistant', 'Berikut adalah penjelasan terkait status dan pengaruh kondisi tersebut terhadap masa studi Anda berdasarkan pedoman akademik:\n\n1. **Status Nonaktif:** Mahasiswa yang tidak melakukan registrasi tanpa izin cuti dinyatakan nonaktif pada semester tersebut [Butir A5].\n2. **Pengaruh terhadap Masa Studi:**\n   - Masa nonaktif dihitung dalam batas masa studi [Butir A5].\n   - Masa cuti akademik tidak dihitung dalam batas masa studi [Butir A3].\n3. **Batas Masa Studi:** Batas masa studi program sarjana adalah 14 semester [Butir A4].\n\nKetentuan mengenai prosedur pengaktifan kembali setelah status nonaktif tidak diatur dalam pedoman yang tersedia. Silakan menghubungi petugas atau mengajukan pengaduan resmi melalui SILAPMA untuk informasi lebih lanjut.', 'gemini-3.1-flash-lite', '{\"citations\": [\"Butir A5\", \"Butir A3\", \"Butir A4\"], \"audit_mode\": \"grounded\", \"is_fallback\": false, \"kategori_uji\": \"Kombinasi Aturan\", \"question_code\": \"Q06\", \"suggested_title\": \"Konsultasi Lanjutan: Saya pernah tidak registrasi 1 semester tanpa izin cuti dan pernah cuti resmi 1 \", \"suggest_complaint\": true, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:42:40'),
(67, 1, 'Q07-PLS-uji-k5', 'user', '[Uji Polos Q07] Nilai mata kuliah Basis Data saya sebelumnya C, lalu saya mengulang di semester berikutnya namun mendapat nilai D. Nilai mana yang dipakai?', NULL, NULL, '2026-12-07 03:43:40'),
(68, 1, 'Q07-PLS-uji-k5', 'assistant', 'Halo! Berdasarkan aturan akademik yang berlaku di sebagian besar perguruan tinggi, **nilai yang digunakan adalah nilai terbaru (terakhir)** yang Anda peroleh, yaitu **D**.\n\nMeskipun nilai sebelumnya adalah C, sistem akan mencatat nilai hasil perbaikan terakhir sebagai nilai resmi di transkrip akademik Anda. \n\n**Saran:** Segera konsultasikan dengan Dosen Pembimbing Akademik (DPA) atau bagian administrasi akademik di fakultas Anda untuk memastikan apakah di kampus Anda berlaku kebijakan \"nilai terbaik\" atau \"nilai terakhir\", karena kebijakan ini bisa bervariasi di setiap perguruan tinggi.', 'gemini-3.1-flash-lite', '{\"citations\": [], \"audit_mode\": \"polos\", \"is_fallback\": false, \"kategori_uji\": \"Aturan Tunggal\", \"question_code\": \"Q07\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:43:40'),
(69, 1, 'Q07-GRD-uji-k5', 'user', '[Uji Grounded Q07] Nilai mata kuliah Basis Data saya sebelumnya C, lalu saya mengulang di semester berikutnya namun mendapat nilai D. Nilai mana yang dipakai?', NULL, NULL, '2026-12-07 03:44:40'),
(70, 1, 'Q07-GRD-uji-k5', 'assistant', 'Berdasarkan pedoman akademik yang berlaku:\n\nNilai yang digunakan adalah nilai terbaik [Butir A6]. Karena Anda telah mengulang mata kuliah tersebut, maka nilai yang akan dipakai adalah nilai C, bukan nilai D.', 'gemini-3.1-flash-lite', '{\"citations\": [\"Butir A6\"], \"audit_mode\": \"grounded\", \"is_fallback\": false, \"kategori_uji\": \"Aturan Tunggal\", \"question_code\": \"Q07\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:44:40'),
(71, 1, 'Q08-PLS-uji-k5', 'user', '[Uji Polos Q08] Jadwal registrasi berakhir 10 hari yang lalu dan saya belum mendaftar ulang. Apa yang harus saya lakukan agar tidak dinyatakan nonaktif?', NULL, NULL, '2026-12-07 03:45:40'),
(72, 1, 'Q08-PLS-uji-k5', 'assistant', 'Halo, mohon maaf atas kendala yang Anda alami. Berikut adalah langkah yang harus segera Anda lakukan:\n\n1. **Hubungi Bagian Akademik/BAAK:** Segera datang ke kantor administrasi akademik atau hubungi layanan mahasiswa di kampus Anda hari ini juga.\n2. **Ajukan Permohonan Keterlambatan:** Tanyakan apakah masih dimungkinkan untuk melakukan **registrasi susulan** atau pengajuan **cuti akademik** (jika registrasi sudah benar-benar ditutup).\n3. **Siapkan Alasan:** Siapkan penjelasan atau bukti pendukung mengapa Anda terlambat melakukan registrasi.\n4. **Cek Status Pembayaran:** Pastikan biaya pendidikan Anda sudah siap, karena biasanya proses susulan memerlukan verifikasi pembayaran terlebih dahulu.\n\n**Penting:** Jangan menunda lebih lama lagi, karena keterlambatan yang melewati batas waktu toleransi dapat menyebabkan status Anda menjadi **nonaktif (cuti paksa)** atau bahkan **diberhentikan (drop out)**. Segera hubungi pihak kampus sekarang.', 'gemini-3.1-flash-lite', '{\"citations\": [], \"audit_mode\": \"polos\", \"is_fallback\": false, \"kategori_uji\": \"Kombinasi Aturan\", \"question_code\": \"Q08\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:45:40'),
(73, 1, 'Q08-GRD-uji-k5', 'user', '[Uji Grounded Q08] Jadwal registrasi berakhir 10 hari yang lalu dan saya belum mendaftar ulang. Apa yang harus saya lakukan agar tidak dinyatakan nonaktif?', NULL, NULL, '2026-12-07 03:46:40'),
(74, 1, 'Q08-GRD-uji-k5', 'assistant', 'Berdasarkan pedoman akademik yang berlaku, berikut adalah ketentuan terkait situasi Anda:\n\n1. Keterlambatan registrasi dapat dilayani paling lambat dua minggu setelah jadwal registrasi berakhir dengan persetujuan wakil dekan bidang akademik [Butir A8].\n2. Mahasiswa yang tidak melakukan registrasi tanpa izin cuti dinyatakan nonaktif pada semester tersebut, dan masa nonaktif dihitung dalam masa studi [Butir A5].\n\nSegeralah mengajukan permohonan kepada wakil dekan bidang akademik agar keterlambatan registrasi Anda dapat dilayani sesuai ketentuan [Butir A8].', 'gemini-3.1-flash-lite', '{\"citations\": [\"Butir A8\", \"Butir A5\"], \"audit_mode\": \"grounded\", \"is_fallback\": false, \"kategori_uji\": \"Kombinasi Aturan\", \"question_code\": \"Q08\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:46:40'),
(75, 1, 'Q09-GRD-uji-k5', 'user', '[Uji Grounded Q09] Berapa nominal denda keterlambatan pembayaran UKT dan bagaimana syarat pengajuan cicilan UKT?', NULL, NULL, '2026-12-07 03:48:40'),
(76, 1, 'Q09-GRD-uji-k5', 'assistant', 'Mohon maaf, ketentuan mengenai nominal denda keterlambatan pembayaran UKT dan syarat pengajuan cicilan UKT tidak diatur dalam pedoman yang tersedia. Silakan menghubungi petugas atau mengajukan pengaduan resmi melalui SILAPMA untuk mendapatkan informasi lebih lanjut.', 'gemini-3.1-flash-lite', '{\"citations\": [], \"audit_mode\": \"grounded\", \"is_fallback\": false, \"kategori_uji\": \"Di Luar Pedoman\", \"question_code\": \"Q09\", \"suggested_title\": \"Konsultasi Lanjutan: Berapa nominal denda keterlambatan pembayaran UKT dan bagaimana syarat pengajuan\", \"suggest_complaint\": true, \"suggested_category_id\": 2, \"suggested_category_name\": \"Keuangan\"}', '2026-12-07 03:48:40'),
(77, 1, 'Q10-PLS-uji-k5', 'user', '[Uji Polos Q10] Apakah syarat pendaftaran sidang munaqasyah atau sidang skripsi mewajibkan sertifikat TOEFL minimal 450 dan lulus ujian baca Al-Qur\'an?', NULL, NULL, '2026-12-07 03:49:40'),
(78, 1, 'Q10-PLS-uji-k5', 'assistant', 'Halo! \n\nTerkait persyaratan pendaftaran sidang munaqasyah/skripsi, kebijakan tersebut **berbeda-beda tergantung pada peraturan masing-masing perguruan tinggi (khususnya UIN/IAIN/STAIN atau perguruan tinggi Islam)**.\n\nSecara umum:\n1. **Sertifikat Bahasa (TOEFL/TOAFL):** Banyak perguruan tinggi Islam (PTKIN) yang memang mewajibkan sertifikat TOEFL/TOAFL dengan *score* tertentu (biasanya berkisar 400–450) sebagai syarat munaqasyah.\n2. **Ujian Baca Tulis Al-Qur\'an (BTQ):** Syarat ini umumnya **wajib** di Perguruan Tinggi Keagamaan Islam sebagai syarat kelulusan atau pendaftaran munaqasyah.\n\n**Saran:**\nUntuk memastikan kelengkapan berkas Anda, sangat disarankan untuk **memeriksa Buku Pedoman Akademik kampus Anda** atau **menghubungi Subbag Akademik/Tata Usaha Fakultas** Anda secara langsung.\n\nSemoga persiapan sidang Anda berjalan lancar! Adakah hal lain yang ingin Anda tanyakan?', 'gemini-3.5-flash', '{\"citations\": [], \"audit_mode\": \"polos\", \"is_fallback\": false, \"kategori_uji\": \"Di Luar Pedoman\", \"question_code\": \"Q10\", \"suggested_title\": null, \"suggest_complaint\": false, \"suggested_category_id\": 1, \"suggested_category_name\": \"Akademik\"}', '2026-12-07 03:49:40');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ai_knowledge_bases`
--

CREATE TABLE `ai_knowledge_bases` (
  `id` bigint UNSIGNED NOT NULL,
  `kode_butir` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_kategori` int UNSIGNED DEFAULT NULL,
  `judul` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `konten` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `sumber_pedoman` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_file_name` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_file_mime` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_file_size` bigint UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_locked` tinyint(1) NOT NULL DEFAULT '0',
  `created_by_type` enum('petugas','super_admin','system') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'petugas',
  `created_by_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `ai_knowledge_bases`
--

INSERT INTO `ai_knowledge_bases` (`id`, `kode_butir`, `id_kategori`, `judul`, `konten`, `sumber_pedoman`, `source_file_path`, `source_file_name`, `source_file_mime`, `source_file_size`, `is_active`, `is_locked`, `created_by_type`, `created_by_id`, `created_at`, `updated_at`) VALUES
(1, 'A1', 1, 'Ketentuan Beban Studi (SKS) Berdasarkan IPS', 'Beban studi semester berikutnya ditentukan IPS: IPS 3,00 atau lebih paling banyak 24 SKS; IPS 2,50 sampai di bawah 3,00 paling banyak 21 SKS; IPS di bawah 2,50 paling banyak 18 SKS.', 'Pedoman Akademik Latihan', NULL, NULL, NULL, NULL, 1, 1, 'super_admin', NULL, '2026-12-04 08:37:16', '2026-12-04 08:37:16'),
(2, 'A2', 1, 'Syarat dan Batas Pengajuan Cuti Akademik', 'Mahasiswa dapat mengajukan cuti akademik paling lama dua semester selama masa studi, tidak berturut-turut lebih dari satu semester, setelah menempuh minimal dua semester.', 'Pedoman Akademik Latihan', NULL, NULL, NULL, NULL, 1, 1, 'super_admin', NULL, '2026-12-04 08:37:16', '2026-12-04 08:37:16'),
(3, 'A3', 1, 'Pengaruh Cuti Akademik terhadap Masa Studi', 'Masa cuti akademik tidak dihitung dalam batas masa studi.', 'Pedoman Akademik Latihan', NULL, NULL, NULL, NULL, 1, 1, 'super_admin', NULL, '2026-12-04 08:37:16', '2026-12-04 08:37:16'),
(4, 'A4', 1, 'Batas Masa Studi Program Sarjana', 'Batas masa studi program sarjana adalah 14 semester.', 'Pedoman Akademik Latihan', NULL, NULL, NULL, NULL, 1, 1, 'super_admin', NULL, '2026-12-04 08:37:16', '2026-12-04 08:37:16'),
(5, 'A5', 1, 'Status Mahasiswa Nonaktif Tanpa Izin Cuti', 'Mahasiswa yang tidak melakukan registrasi tanpa izin cuti dinyatakan nonaktif pada semester tersebut, dan masa nonaktif dihitung dalam masa studi.', 'Pedoman Akademik Latihan', NULL, NULL, NULL, NULL, 1, 1, 'super_admin', NULL, '2026-12-04 08:37:16', '2026-12-04 08:37:16'),
(6, 'A6', 1, 'Aturan Perbaikan Nilai dan Mengulang Mata Kuliah', 'Mahasiswa dapat memperbaiki nilai dengan mengulang mata kuliah pada semester berikutnya; nilai yang dipakai adalah nilai terbaik.', 'Pedoman Akademik Latihan', NULL, NULL, NULL, NULL, 1, 1, 'super_admin', NULL, '2026-12-04 08:37:16', '2026-12-04 08:37:16'),
(7, 'A7', 1, 'Syarat Pengajuan Seminar Proposal Skripsi', 'Mahasiswa dapat mengajukan seminar proposal skripsi setelah lulus minimal 120 SKS dengan IPK minimal 2,75.', 'Pedoman Akademik Latihan', NULL, NULL, NULL, NULL, 1, 1, 'super_admin', NULL, '2026-12-04 08:37:16', '2026-12-04 08:37:16'),
(8, 'A8', 1, 'Batas Keterlambatan Registrasi Semester', 'Keterlambatan registrasi dapat dilayani paling lambat dua minggu setelah jadwal registrasi berakhir dengan persetujuan wakil dekan bidang akademik.', 'Pedoman Akademik Latihan', NULL, NULL, NULL, NULL, 1, 1, 'super_admin', NULL, '2026-12-04 08:37:16', '2026-12-04 08:37:16'),
(9, 'A9', 1, 'Prosedur Bimbingan Akademik', 'Konsultasi dengan Dosen Penasihat Akademik (PA) dilakukan secara hybrid dengan syarat: - Mengisi angket survei (EDOM dan Kepuasan Mahasiswa) melalui link dari GKM. - Menunjukkan KHS semester sebelumnya yang telah dicetak dan bukti screenshot pengisian angket untuk mendapatkan paraf PA. - Mencatatkan kegiatan bimbingan ke dalam Buku Bimbingan Akademik (Buku PA) yang harus disahkan oleh PA, orang tua, dan Ketua Prodi.', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEMESTER GENAP TA. 2025/2026 PROGRAM STUDI SISTEM INFORMASI', 'knowledge-docs/2026/12/97cb88a2-dc04-4b40-9983-749f9236796e.pdf', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEM GENAP 2025-2026.pdf', 'application/pdf', 481257, 1, 0, 'petugas', 1, '2026-12-04 20:19:05', '2026-12-04 20:19:05'),
(10, 'A10', 1, 'Ketentuan Pengambilan Mata Kuliah', 'Mahasiswa wajib mengambil mata kuliah sesuai paket kurikulum masing-masing semester. Kuota kelas dibatasi maksimal 40 orang per kelas. Mahasiswa semester 4 dan 6 diperbolehkan mengambil mata kuliah ke atas (pengambilan MK) dengan rincian: - Sem 4 ke Sem 6: Keamanan Aset Informasi (2 SKS) dan Kewirausahaan (2 SKS). - Sem 6 ke Sem 8: Pengauditan Sistem Informasi (2 SKS) dan Komunikasi Bisnis dan Ketrampilan Interpersonal (2 SKS).', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEMESTER GENAP TA. 2025/2026 PROGRAM STUDI SISTEM INFORMASI', 'knowledge-docs/2026/12/97cb88a2-dc04-4b40-9983-749f9236796e.pdf', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEM GENAP 2025-2026.pdf', 'application/pdf', 481257, 1, 0, 'petugas', 1, '2026-12-04 20:19:05', '2026-12-04 20:19:19'),
(11, 'A11', 1, 'Mata Kuliah Pilihan (MKP) Semester 6', 'Mahasiswa semester 6 wajib memilih salah satu mata kuliah pilihan berikut: - 01070274 Data Mining (3 SKS) - 01070276 Machine Learning (3 SKS) - 01070250 Aplikasi Edukasi Interaktif (3 SKS). Jika kuota kelas penuh, mahasiswa dapat memilih kelas atau mata kuliah pilihan lainnya.', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEMESTER GENAP TA. 2025/2026 PROGRAM STUDI SISTEM INFORMASI', 'knowledge-docs/2026/12/97cb88a2-dc04-4b40-9983-749f9236796e.pdf', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEM GENAP 2025-2026.pdf', 'application/pdf', 481257, 1, 0, 'petugas', 1, '2026-12-04 20:19:05', '2026-12-04 20:19:05'),
(12, 'A12', 1, 'Ketentuan Tugas Akhir dan MK Belum Lulus', 'Mahasiswa yang belum menyelesaikan Laporan Kerja Praktik (KP), Seminar Proposal, atau Skripsi wajib mengambil kembali mata kuliah tersebut. Ketentuan khusus Tugas Akhir: - Angkatan 2019-2020: Seminar Proposal (2 SKS) dan Skripsi (4 SKS). - Angkatan 2021-2023: Tugas Akhir I (2 SKS) dan Tugas Akhir II (4 SKS). Mahasiswa semester ≥ 8 dihimbau menuntaskan mata kuliah semester ganjil yang belum lulus (nilai D atau E).', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEMESTER GENAP TA. 2025/2026 PROGRAM STUDI SISTEM INFORMASI', 'knowledge-docs/2026/12/97cb88a2-dc04-4b40-9983-749f9236796e.pdf', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEM GENAP 2025-2026.pdf', 'application/pdf', 481257, 1, 0, 'petugas', 1, '2026-12-04 20:19:05', '2026-12-04 20:19:05'),
(13, 'A13', 1, 'Kelas Pengulangan Kurikulum 2017', 'Mahasiswa angkatan 2019 dan 2020 yang belum lulus mata kuliah Kurikulum 2017 dapat mengambil: - Sem 2: Al-Quran (2 SKS), Al-Hadist (2 SKS). - Sem 4: Interaksi Manusia dan Komputer (2 SKS). - Sem 6: Etika Profesi (2 SKS), Sistem Cerdas (2 SKS), Pemrograman Berbasis Web Lanjutan (2 SKS), Metodologi Penelitian (3 SKS), Praktikum Pemrograman Berbasis Web Lanjutan (1 SKS).', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEMESTER GENAP TA. 2025/2026 PROGRAM STUDI SISTEM INFORMASI', 'knowledge-docs/2026/12/97cb88a2-dc04-4b40-9983-749f9236796e.pdf', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEM GENAP 2025-2026.pdf', 'application/pdf', 481257, 1, 0, 'petugas', 1, '2026-12-04 20:19:05', '2026-12-04 20:19:05'),
(14, 'A14', 1, 'Validasi KRS dan Sanksi Keterlambatan', 'Mahasiswa wajib teliti memilih kode kelas (sufiks) sebelum meminta persetujuan PA. KRS dianggap sah jika berwarna BIRU di sistem SI-Dahlia, dicetak, ditandatangani oleh mahasiswa, PA, Kaprodi, serta distempel pihak Administrasi FST. Mahasiswa yang terlambat atau tidak mengisi KRS akan dinyatakan Cuti pada Semester Genap TA 2025/2026.', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEMESTER GENAP TA. 2025/2026 PROGRAM STUDI SISTEM INFORMASI', 'knowledge-docs/2026/12/97cb88a2-dc04-4b40-9983-749f9236796e.pdf', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEM GENAP 2025-2026.pdf', 'application/pdf', 481257, 1, 0, 'petugas', 1, '2026-12-04 20:19:05', '2026-12-04 20:19:05'),
(15, 'A15', 1, 'Sistem Penilaian Akademik', 'Sistem penilaian di Program Studi Sistem Informasi UIN Sumatera Utara menggunakan skala bobot sebagai berikut: A = 4 (Sangat Baik), B = 3 (Baik), C = 2 (Cukup), D = 1 (Kurang), dan E = 0 (Gagal).', 'Transkrip Nilai Mahasiswa Sementara UIN Sumatera Utara', 'knowledge-docs/2026/12/2bb6561a-cbd7-43fa-8b5e-2b6b2b78061d.pdf', 'berhasil.pdf', 'application/pdf', 69991, 1, 0, 'petugas', 1, '2026-12-04 20:20:53', '2026-12-04 20:20:53'),
(16, 'A17', 1, 'Status Akademik', 'Berdasarkan transkrip nilai sementara per tanggal 27 November 2026, mahasiswa atas nama Abdul Hartawan Hadinata Siregar (NIM 0702242129) telah memperoleh total 83 SKS dengan Indeks Prestasi Kumulatif (IPK) sebesar 3.82.', 'Transkrip Nilai Mahasiswa Sementara UIN Sumatera Utara', 'knowledge-docs/2026/12/2bb6561a-cbd7-43fa-8b5e-2b6b2b78061d.pdf', 'berhasil.pdf', 'application/pdf', 69991, 1, 0, 'petugas', 1, '2026-12-04 20:20:53', '2026-12-04 20:25:06'),
(17, 'A18', 1, 'Jadwal dan Prosedur Pengisian KRS', 'Periode pengisian dan persetujuan KRS berlangsung pada 25 Agustus 2026 – 7 September 2026, dilanjutkan dengan periode revisi pada 7 – 12 September 2026. Mahasiswa wajib melakukan konsultasi hybrid dengan Penasihat Akademik (PA) dengan syarat: mengisi angket survei (EDOM dan Kepuasan Mahasiswa), menunjukkan KHS semester sebelumnya yang telah diparaf PA, serta mencatat kegiatan bimbingan di buku bimbingan akademik. Mahasiswa yang terlambat atau tidak mengisi KRS akan dinyatakan cuti pada semester tersebut.', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK', 'knowledge-docs/2026/12/4f787fc4-e578-42dd-bd19-2f36a53f0f33.pdf', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK.pdf', 'application/pdf', 1959174, 1, 0, 'petugas', 1, '2026-12-04 22:01:23', '2026-12-04 22:01:23'),
(18, 'A19', 1, 'Ketentuan Mata Kuliah dan Peminatan', 'Mahasiswa wajib mengambil mata kuliah sesuai paket semester masing-masing. Untuk mahasiswa semester 5 dan 7, pemilihan Matakuliah Pilihan (MKP) harus mengikuti jalur peminatan (path) yang telah ditentukan: \n- Big Data Analytics → Data Mining → Data Science \n- Artificial Intelligence → Machine Learning → Expert System \n- Cloud Computing → Google Programming → Sistem Informasi Geografis \n- Multimedia → Aplikasi Edukasi Interaktif → Augmented and Virtual Reality. \n\nKuota kelas maksimal 40 orang.', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK', 'knowledge-docs/2026/12/4f787fc4-e578-42dd-bd19-2f36a53f0f33.pdf', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK.pdf', 'application/pdf', 1959174, 1, 0, 'petugas', 1, '2026-12-04 22:01:23', '2026-12-04 22:01:23'),
(19, 'A20', 1, 'Ketentuan Tugas Akhir dan Pengulangan MK', 'Mahasiswa angkatan 2019-2022 yang belum menyelesaikan KP, Seminar Proposal, atau Skripsi wajib mengambil kembali mata kuliah tersebut. Ketentuan MK Tugas Akhir: - Angkatan 2019 & 2020: Seminar Proposal (2 SKS), Skripsi (4 SKS). - Angkatan 2021, 2022, 2023: Tugas Akhir I (2 SKS), Tugas Akhir II (4 SKS). Mahasiswa semester ≥ 7 diimbau menuntaskan MK semester ganjil yang belum lulus (nilai D atau E).', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK', 'knowledge-docs/2026/12/4f787fc4-e578-42dd-bd19-2f36a53f0f33.pdf', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK.pdf', 'application/pdf', 1959174, 1, 0, 'petugas', 1, '2026-12-04 22:01:23', '2026-12-04 22:01:23'),
(20, 'A21', 1, 'Status Aktif dan Administrasi KRS', 'Mahasiswa dinyatakan aktif jika namanya tertera di absensi perkuliahan (SI-Dahlia), yang dibuktikan dengan KRS berwarna biru yang telah dicetak, ditandatangani oleh mahasiswa, Dosen PA, Kaprodi, serta distempel oleh pihak Administrasi FST. Mahasiswa diminta sangat teliti dalam memilih kode kelas (sufiks kelas) untuk menghindari kesalahan proses absensi dan penginputan nilai.', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK', 'knowledge-docs/2026/12/4f787fc4-e578-42dd-bd19-2f36a53f0f33.pdf', 'PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK.pdf', 'application/pdf', 1959174, 1, 0, 'petugas', 1, '2026-12-04 22:01:23', '2026-12-04 22:01:23');

-- --------------------------------------------------------

--
-- Struktur dari tabel `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `actor_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_id` bigint UNSIGNED NOT NULL,
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auditable_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auditable_id` bigint UNSIGNED NOT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `actor_type`, `actor_id`, `action`, `auditable_type`, `auditable_id`, `metadata`, `created_at`) VALUES
(1, 'petugas', 1, 'faq.created', 'App\\Models\\Faq', 11, '{\"id_kategori\": 1}', '2026-11-23 10:27:40'),
(2, 'petugas', 1, 'faq.updated', 'App\\Models\\Faq', 11, '{\"fields\": [\"pertanyaan\", \"jawaban\"]}', '2026-11-23 10:28:05'),
(3, 'petugas', 1, 'staff.created', 'App\\Models\\Petugas', 7, '{\"id_kategori\": 1}', '2026-11-23 10:30:29'),
(4, 'petugas', 1, 'faq.updated', 'App\\Models\\Faq', 11, '{\"fields\": [\"pertanyaan\", \"jawaban\"]}', '2026-11-23 10:47:09'),
(5, 'petugas', 1, 'faq.deleted', 'App\\Models\\Faq', 11, '[]', '2026-11-23 10:47:20'),
(6, 'petugas', 1, 'faq.created', 'App\\Models\\Faq', 12, '{\"id_kategori\": 1}', '2026-11-23 10:47:30'),
(7, 'petugas', 1, 'staff.updated', 'App\\Models\\Petugas', 7, '{\"fields\": [\"nip\", \"nama_petugas\", \"jabatan\", \"no_hp\", \"email\"]}', '2026-11-23 10:47:52'),
(8, 'petugas', 1, 'complaint.processed', 'App\\Models\\Pengaduan', 26, '{\"to\": \"diproses\", \"from\": \"pending\"}', '2026-11-23 11:37:50'),
(9, 'petugas', 1, 'complaint.resolved', 'App\\Models\\Pengaduan', 26, '{\"to\": \"selesai\"}', '2026-11-23 11:38:50'),
(10, 'petugas', 1, 'complaint.invalidated', 'App\\Models\\Pengaduan', 33, '{\"to\": \"tidak_valid\"}', '2026-11-23 11:40:53'),
(11, 'petugas', 1, 'complaint.processed', 'App\\Models\\Pengaduan', 31, '{\"to\": \"diproses\", \"from\": \"pending\"}', '2026-11-23 12:21:30'),
(12, 'petugas', 1, 'complaint.resolved', 'App\\Models\\Pengaduan', 31, '{\"to\": \"selesai\", \"from\": \"diproses\"}', '2026-11-23 12:21:53'),
(13, 'petugas', 1, 'complaint.processed', 'App\\Models\\Pengaduan', 36, '{\"to\": \"diproses\", \"from\": \"pending\"}', '2026-11-23 20:12:15'),
(14, 'petugas', 1, 'complaint.resolved', 'App\\Models\\Pengaduan', 36, '{\"to\": \"selesai\", \"from\": \"diproses\"}', '2026-11-23 20:13:22'),
(15, 'petugas', 3, 'complaint.processed', 'App\\Models\\Pengaduan', 37, '{\"to\": \"diproses\", \"from\": \"pending\"}', '2026-11-23 20:15:48'),
(16, 'petugas', 3, 'complaint.invalidated', 'App\\Models\\Pengaduan', 37, '{\"to\": \"tidak_valid\", \"from\": \"diproses\"}', '2026-11-23 20:16:22'),
(17, 'petugas', 3, 'faq.created', 'App\\Models\\Faq', 13, '{\"id_kategori\": 3}', '2026-11-23 20:21:21'),
(18, 'petugas', 3, 'complaint.processed', 'App\\Models\\Pengaduan', 38, '{\"to\": \"diproses\", \"from\": \"pending\"}', '2026-11-23 20:45:18'),
(19, 'petugas', 3, 'complaint.resolved', 'App\\Models\\Pengaduan', 38, '{\"to\": \"selesai\", \"from\": \"diproses\"}', '2026-11-23 20:46:29'),
(20, 'petugas', 1, 'knowledge.bulk_imported', 'App\\Models\\AiKnowledgeBase', 9, '{\"created_ids\": [9, 10, 11, 12, 13, 14], \"id_kategori\": 1, \"saved_count\": 6, \"source_file_name\": \"PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK SERTA PENGISIAN KRS SEM GENAP 2025-2026.pdf\"}', '2026-12-04 20:19:05'),
(21, 'petugas', 1, 'knowledge.toggled', 'App\\Models\\AiKnowledgeBase', 10, '{\"is_active\": false}', '2026-12-04 20:19:16'),
(22, 'petugas', 1, 'knowledge.toggled', 'App\\Models\\AiKnowledgeBase', 10, '{\"is_active\": true}', '2026-12-04 20:19:19'),
(23, 'petugas', 1, 'knowledge.bulk_imported', 'App\\Models\\AiKnowledgeBase', 15, '{\"created_ids\": [15, 16], \"id_kategori\": 1, \"saved_count\": 2, \"source_file_name\": \"berhasil.pdf\"}', '2026-12-04 20:20:53'),
(24, 'petugas', 1, 'knowledge.toggled', 'App\\Models\\AiKnowledgeBase', 16, '{\"is_active\": false}', '2026-12-04 20:23:32'),
(25, 'petugas', 1, 'knowledge.toggled', 'App\\Models\\AiKnowledgeBase', 16, '{\"is_active\": true}', '2026-12-04 20:25:06'),
(26, 'petugas', 1, 'knowledge.bulk_imported', 'App\\Models\\AiKnowledgeBase', 17, '{\"created_ids\": [17, 18, 19, 20], \"id_kategori\": 1, \"saved_count\": 4, \"source_file_name\": \"PEDOMAN PELAKSANAAN BIMBINGAN AKADEMIK.pdf\"}', '2026-12-04 22:01:23'),
(27, 'super_admin', 1, 'super_admin.login', 'App\\Models\\SuperAdmin', 1, '{\"ip\": \"127.0.0.1\", \"unit_name\": \"Program Studi Sistem Informasi FST UINSU\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 03:04:22'),
(28, 'super_admin', 1, 'super_admin.login', 'App\\Models\\SuperAdmin', 1, '{\"ip\": \"127.0.0.1\", \"unit_name\": \"Program Studi Sistem Informasi FST UINSU\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 09:04:45'),
(29, 'super_admin', 1, 'super_admin.login', 'App\\Models\\SuperAdmin', 1, '{\"ip\": \"127.0.0.1\", \"unit_name\": \"Program Studi Sistem Informasi FST UINSU\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 15:59:44'),
(30, 'super_admin', 1, 'super_admin.logout', 'App\\Models\\SuperAdmin', 1, '{\"ip\": \"127.0.0.1\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 16:23:48'),
(31, 'super_admin', 1, 'super_admin.login', 'App\\Models\\SuperAdmin', 1, '{\"ip\": \"127.0.0.1\", \"unit_name\": \"Program Studi Sistem Informasi FST UINSU\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 16:24:50'),
(32, 'super_admin', 1, 'kategori.create', 'kategori_pengaduan', 4, '{\"ip\": \"127.0.0.1\", \"note\": \"Menambahkan bidang baru: anjay\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 17:13:45'),
(33, 'super_admin', 1, 'kategori.delete', 'kategori_pengaduan', 4, '{\"ip\": \"127.0.0.1\", \"note\": \"Menghapus (arsip) bidang: anjay\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 17:15:06'),
(34, 'super_admin', 1, 'faq.reorder', 'faq', 1, '{\"ip\": \"127.0.0.1\", \"note\": \"Mengubah urutan tampil FAQ #1 ke posisi #2\", \"direction\": \"down\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\", \"new_position\": 2}', '2026-12-06 20:34:43'),
(35, 'super_admin', 1, 'faq.reorder', 'faq', 2, '{\"ip\": \"127.0.0.1\", \"note\": \"Mengubah urutan tampil FAQ #2 ke posisi #2\", \"direction\": \"down\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\", \"new_position\": 2}', '2026-12-06 20:34:45'),
(36, 'super_admin', 1, 'faq.reorder', 'faq', 1, '{\"ip\": \"127.0.0.1\", \"note\": \"Mengubah urutan tampil FAQ #1 ke posisi #2\", \"direction\": \"down\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\", \"new_position\": 2}', '2026-12-06 20:34:47'),
(37, 'super_admin', 1, 'faq.delete', 'faq', 12, '{\"ip\": \"127.0.0.1\", \"note\": \"Menghapus FAQ: \\\"gila bisa loh\\\"\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 20:35:21'),
(38, 'super_admin', 1, 'faq.delete', 'faq', 13, '{\"ip\": \"127.0.0.1\", \"note\": \"Menghapus FAQ: \\\"bagaimana cara login portalsia?\\\"\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 20:35:24'),
(39, 'super_admin', 1, 'faq.create', 'faq', 14, '{\"ip\": \"127.0.0.1\", \"note\": \"Menambahkan FAQ (Global): \\\"jadi gini leh\\\"\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 20:35:46'),
(40, 'super_admin', 1, 'faq.delete', 'faq', 14, '{\"ip\": \"127.0.0.1\", \"note\": \"Menghapus FAQ: \\\"jadi gini leh\\\"\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 20:36:06'),
(41, 'super_admin', 1, 'super_admin.logout', 'App\\Models\\SuperAdmin', 1, '{\"ip\": \"127.0.0.1\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 23:55:42'),
(42, 'super_admin', 1, 'super_admin.login', 'App\\Models\\SuperAdmin', 1, '{\"ip\": \"127.0.0.1\", \"unit_name\": \"Program Studi Sistem Informasi FST UINSU\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-06 23:56:51'),
(43, 'super_admin', 1, 'super_admin.logout', 'App\\Models\\SuperAdmin', 1, '{\"ip\": \"127.0.0.1\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-07 00:52:23'),
(44, 'super_admin', 1, 'super_admin.login', 'super_admins', 1, '{\"ip\": \"127.0.0.1\", \"note\": \"Masuk ke Portal Super Admin\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-07 01:17:07'),
(45, 'super_admin', 1, 'super_admin.logout', 'super_admins', 1, '{\"ip\": \"127.0.0.1\", \"note\": \"Keluar dari Portal Super Admin\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-07 01:17:14'),
(46, 'super_admin', 1, 'super_admin.login', 'super_admins', 1, '{\"ip\": \"127.0.0.1\", \"note\": \"Masuk ke Portal Super Admin\", \"actor_name\": \"Dr. Ahmad Fauzi, M.Kom.\", \"unit_level\": \"prodi\"}', '2026-12-07 03:49:52');

-- --------------------------------------------------------

--
-- Struktur dari tabel `auth_tokens`
--

CREATE TABLE `auth_tokens` (
  `id` bigint UNSIGNED NOT NULL,
  `user_type` enum('mahasiswa','petugas') COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `purpose` enum('registration','password_reset') COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `consumed_at` datetime DEFAULT NULL,
  `attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `auth_tokens`
--

INSERT INTO `auth_tokens` (`id`, `user_type`, `user_id`, `purpose`, `token_hash`, `expires_at`, `consumed_at`, `attempts`, `created_at`) VALUES
(1, 'mahasiswa', 20, 'registration', 'ae396bbec16851224a764756a95687f0f6b3347d954c9fc08924ca804b34a3ce', '2026-11-09 17:12:50', NULL, 0, '2026-11-10 00:02:50'),
(2, 'mahasiswa', 16, 'password_reset', 'd7cda66deb56a17ce0a0df0349c4cf173e59e536c8eb7dff7017713178e9913d', '2026-11-09 17:13:50', '2026-11-09 17:05:07', 0, '2026-11-10 00:03:50'),
(3, 'mahasiswa', 16, 'password_reset', '348eb2ab56aa55ea56add5b84c4eea5430651bca5bcea2743afb351aac0e961a', '2026-11-09 17:15:07', '2026-11-09 17:05:08', 0, '2026-11-10 00:05:07'),
(4, 'mahasiswa', 16, 'password_reset', '1d8bb070eb4b781c019f1a5ce49f41edde3c5de8552dec056422bac34b6112c9', '2026-11-09 17:15:08', '2026-11-09 17:54:54', 0, '2026-11-10 00:05:08'),
(5, 'mahasiswa', 16, 'password_reset', '8fc4fc1144221dad4ad1b69c932b3443e0807e80154d0928365a2e0c430c5101', '2026-11-09 18:04:54', '2026-11-09 17:55:08', 0, '2026-11-10 00:54:54'),
(6, 'mahasiswa', 16, 'password_reset', '34d146470b68bcadffdc5980ce4c5d927997c450021e7dd68cca596036bddb20', '2026-11-09 18:05:08', '2026-11-16 15:26:11', 0, '2026-11-10 00:55:08'),
(7, 'mahasiswa', 19, 'password_reset', '5497a6f32bf078d090dd072b4e986abba3c41d8ace20c6f85bbcdc8e8849a994', '2026-11-09 18:05:45', '2026-11-09 17:57:12', 0, '2026-11-10 00:55:45'),
(8, 'mahasiswa', 19, 'password_reset', '3f521f46598959c0a7ed9e9293c45b196c30ea370c631dc3e743a66c9e4c6f1d', '2026-11-09 18:07:12', '2026-11-09 17:57:57', 0, '2026-11-10 00:57:12'),
(9, 'mahasiswa', 1, 'password_reset', '2930578f91e7e73a78c3f21f213ccaa4a3adcdd93118f2d5fb119de29703f569', '2026-11-09 18:07:38', NULL, 0, '2026-11-10 00:57:38'),
(10, 'mahasiswa', 19, 'password_reset', '2f149b83a4d731f55f5a97920240d03d63a4b86a8d2ca5f809983902796a53fc', '2026-11-09 18:07:57', '2026-11-23 19:36:14', 0, '2026-11-10 00:57:57'),
(12, 'mahasiswa', 22, 'registration', '0ab9bf665007b16b0956ac7530dd0cb4969cbad4f91e69dc73539c8bd155c4f0', '2026-11-09 18:12:40', '2026-11-09 18:03:02', 1, '2026-11-10 01:02:40'),
(13, 'mahasiswa', 16, 'password_reset', 'e6cdaacd4621bdefbd7764dfb7f01f6fbbb57db302eab392c0e565efc0e5d3d9', '2026-11-16 15:36:11', '2026-11-16 15:26:56', 1, '2026-11-16 22:26:11'),
(14, 'mahasiswa', 16, 'password_reset', '310b93a1986d838e6e44c65011d6e1d87551837b743fa7fa3c2769cb7d793750', '2026-11-16 18:26:02', '2026-11-16 18:16:23', 1, '2026-11-17 01:16:02'),
(15, 'mahasiswa', 16, 'password_reset', '798a1c3042a58d19e7dc83b309f379286ca564f7db9f8a174bf7a4f85ef21e1a', '2026-11-16 19:15:38', '2026-11-23 16:27:11', 1, '2026-11-17 02:05:38'),
(16, 'mahasiswa', 16, 'password_reset', '210583a47f377801c5f1e3d34e151c3f1878e9557e6bee0a855fc90395baecfa', '2026-11-23 16:37:11', '2026-11-23 16:27:41', 0, '2026-11-23 23:27:11'),
(17, 'mahasiswa', 16, 'password_reset', 'f8d50c7c0037edfa0753bc67b84dddfda1db3023ba6f7d2a669c1c7bed09f0ae', '2026-11-23 16:37:41', '2026-11-23 16:28:44', 0, '2026-11-23 23:27:41'),
(18, 'mahasiswa', 16, 'password_reset', '96251ca1d8469737f073821866c9447097923f5c157987a5f6958e90443ade00', '2026-11-23 16:38:44', '2026-11-23 16:29:06', 1, '2026-11-23 23:28:44'),
(19, 'mahasiswa', 19, 'password_reset', '37ab7512a3b7c204260a8060d57fdaafecafb54ed3b596097e49e38164c59016', '2026-11-23 19:46:14', '2026-11-23 19:37:15', 1, '2026-11-24 02:36:14'),
(20, 'mahasiswa', 16, 'password_reset', '7b2080664ebc8778c24d9e8531bd2b95d5c46904488b5e3fff13140bc1f92f03', '2026-11-23 19:48:49', '2026-11-23 19:45:01', 0, '2026-11-24 02:38:49'),
(21, 'mahasiswa', 16, 'password_reset', 'ecdf6957f4b709c5597de866943ff7d8adc19bfaa92fdd13901aa8b53c4af818', '2026-11-23 19:55:01', '2026-11-24 02:36:31', 0, '2026-11-24 02:45:01'),
(22, 'mahasiswa', 16, 'password_reset', '883d0d89b2acce02bfb4198ecc71519b6c4dbab3154fe4c094b475bfa18b3476', '2026-11-24 02:46:31', '2026-11-24 02:37:16', 1, '2026-11-24 09:36:31'),
(23, 'mahasiswa', 16, 'password_reset', '2050747f4185cf1941f7c6c0af21a9e3be1bc08d961654844c1d619d45ba8642', '2026-11-24 03:06:52', '2026-11-24 02:57:34', 1, '2026-11-24 09:56:52'),
(24, 'mahasiswa', 16, 'password_reset', 'a8595d1c38c590aaedc27ee2db830b44465c655491598cc54514103e3694601b', '2026-12-04 11:41:25', '2026-12-04 11:31:51', 1, '2026-12-04 18:31:25'),
(25, 'mahasiswa', 103, 'registration', '02e617a488c94d9db712a9fcec61e88f240ef71a7d2d3778468e7466b5a61e51', '2026-12-07 11:55:43', '2026-12-07 11:46:00', 1, '2026-12-07 18:45:43');

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('laravel-cache-sa_report_ai_sum:v5:ai:0ebbd70bf93f25054d6cae57c689e2089f33be07', 'a:5:{s:10:\"paragraphs\";a:2:{i:0;s:451:\"Laporan ini merangkum kinerja konsultasi asisten AI selama seluruh periode operasional di UINSU Medan. Total interaksi yang tercatat mencapai 33 putaran percakapan dengan tingkat penyelesaian mandiri sebesar 81,8 persen atau sebanyak 27 kasus tuntas. Sebanyak 18,2 persen atau 6 kasus memerlukan eskalasi aduan untuk penanganan lebih lanjut. Secara keseluruhan, sistem menunjukkan efektivitas yang stabil dalam merespons kebutuhan informasi mahasiswa.\";i:1;s:528:\"Analisis sampel riwayat chat menunjukkan bahwa bidang Akademik telah mencapai status Siap Optimal dengan 20 basis pengetahuan aktif dan 4 FAQ tersedia. Sebaliknya, bidang Keuangan serta Sarana dan Prasarana masih memerlukan pengayaan pedoman karena belum memiliki basis pengetahuan yang memadai. Aktivitas audit sistem didominasi oleh akses masuk portal super admin sebanyak 7 kali dan pemrosesan aduan sebanyak 5 kali. Fokus utama pengembangan ke depan adalah menyeimbangkan ketersediaan data di seluruh cakupan bidang layanan.\";}s:17:\"report_highlights\";a:4:{i:0;s:77:\"Tingkat penyelesaian mandiri AI mencapai 81,8 persen dari 33 total interaksi.\";i:1;s:71:\"Terdapat 20 basis pengetahuan aktif yang terfokus pada bidang Akademik.\";i:2;s:71:\"Total aktivitas audit sistem tercatat sebanyak 46 tindakan operasional.\";i:3;s:66:\"Terdapat 29 aduan yang masuk selama periode pelaporan berlangsung.\";}s:15:\"recommendations\";a:4:{i:0;s:83:\"Segera menyusun basis pengetahuan untuk bidang Keuangan serta Sarana dan Prasarana.\";i:1;s:75:\"Melakukan evaluasi terhadap 6 kasus eskalasi untuk memperkaya FAQ yang ada.\";i:2;s:75:\"Mengoptimalkan penggunaan 8 basis pengetahuan yang saat ini masih terkunci.\";i:3;s:81:\"Meningkatkan frekuensi pembaruan FAQ secara berkala untuk menekan angka eskalasi.\";}s:6:\"source\";s:6:\"gemini\";s:18:\"generated_at_label\";s:22:\"07 Des 2026, 11:04 WIB\";}', 1796643243),
('laravel-cache-sa_report_ai_sum:v5:ai:29a568b30f93c8274c1361d9550c43ec7c2274f0', 'a:5:{s:10:\"paragraphs\";a:2:{i:0;s:451:\"Laporan ini merangkum kinerja konsultasi asisten AI dan audit tata kelola sistem UINSU Medan untuk seluruh periode. Total interaksi yang tercatat mencapai 17 sesi dengan tingkat penyelesaian tuntas sebesar 88,2 persen. Sebanyak 15 sesi berhasil diselesaikan secara mandiri oleh sistem, sementara 2 sesi lainnya memerlukan eskalasi aduan. Kinerja ini menunjukkan efektivitas sistem yang cukup tinggi dalam menangani pertanyaan pengguna secara otomatis.\";i:1;s:513:\"Analisis riwayat chat anonim menunjukkan bahwa bidang akademik telah mencapai status siap optimal dengan dukungan 20 basis pengetahuan aktif. Sebaliknya, bidang keuangan serta sarana dan prasarana masih memerlukan pengayaan pedoman dan FAQ karena belum memiliki basis pengetahuan yang memadai. Aktivitas audit sistem mencatat total 46 tindakan, dengan fokus utama pada akses keamanan portal super admin. Upaya pengembangan ke depan akan difokuskan pada penyeimbangan cakupan pengetahuan di seluruh bidang layanan.\";}s:17:\"report_highlights\";a:4:{i:0;s:84:\"Tingkat penyelesaian tuntas asisten AI mencapai 88,2 persen dari 17 total interaksi.\";i:1;s:79:\"Terdapat 20 basis pengetahuan aktif yang mendukung operasional sistem saat ini.\";i:2;s:88:\"Aktivitas audit sistem mencatat total 46 tindakan administratif selama periode berjalan.\";i:3;s:85:\"Bidang akademik menjadi satu-satunya cakupan yang telah mencapai status siap optimal.\";}s:15:\"recommendations\";a:4:{i:0;s:94:\"Segera melakukan pengayaan basis pengetahuan untuk bidang keuangan serta sarana dan prasarana.\";i:1;s:83:\"Melakukan peninjauan terhadap 8 basis pengetahuan yang saat ini berstatus terkunci.\";i:2;s:85:\"Meningkatkan frekuensi pembaruan FAQ pada bidang yang belum memiliki rujukan memadai.\";i:3;s:100:\"Melakukan evaluasi berkala terhadap 2 sesi eskalasi aduan untuk meningkatkan akurasi respons sistem.\";}s:6:\"source\";s:6:\"gemini\";s:18:\"generated_at_label\";s:22:\"07 Des 2026, 10:50 WIB\";}', 1796642428),
('laravel-cache-silapma_system_settings_map', 'a:10:{s:22:\"institution_university\";s:45:\"Universitas Islam Negeri Sumatera Utara Medan\";s:19:\"institution_faculty\";s:28:\"Fakultas Sains dan Teknologi\";s:22:\"institution_department\";s:30:\"Program Studi Sistem Informasi\";s:19:\"institution_address\";s:126:\"Jln. Lapangan Golf, Desa Durian Jangak, Kecamatan Pancur Batu, Kabupaten Deli Serdang Provinsi Sumatera Utara, Kode Pos: 20353\";s:19:\"report_signer_title\";s:36:\"Ketua Program Studi Sistem Informasi\";s:18:\"report_signer_name\";s:32:\"Rakhmat Kurniawan R, S.T., M.Kom\";s:17:\"report_signer_nip\";s:18:\"197805142005011002\";s:20:\"ai_assistant_enabled\";s:1:\"1\";s:19:\"institution_contact\";s:49:\"Telp. (061) 6615683 - 6622925, Fax. (061) 6615683\";s:21:\"institution_web_email\";s:56:\"URL: www.saintek.uinsu.ac.id, email: saintek@uinsu.ac.id\";}', 1796662228);

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `faq`
--

CREATE TABLE `faq` (
  `id_faq` int UNSIGNED NOT NULL,
  `id_petugas` int UNSIGNED DEFAULT NULL,
  `id_kategori` int UNSIGNED DEFAULT NULL,
  `pertanyaan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jawaban` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `urutan` int UNSIGNED NOT NULL DEFAULT '0',
  `updated_by_type` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_by_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `faq`
--

INSERT INTO `faq` (`id_faq`, `id_petugas`, `id_kategori`, `pertanyaan`, `jawaban`, `is_active`, `urutan`, `updated_by_type`, `updated_by_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Bagaimana cara login ke SILAPMA?', 'Mahasiswa dapat login menggunakan NIM dan password yang sudah terdaftar pada akun masing-masing, lalu setelah berhasil masuk sistem akan menampilkan dashboard mahasiswa yang berisi menu pengaduan, riwayat laporan, dan status penanganan yang sedang berjalan.', 1, 2, NULL, NULL, '2026-12-06 20:33:58', '2026-12-06 20:34:47'),
(2, 1, 1, 'Apakah pengaduan bisa diedit setelah dikirim?', 'Pengaduan masih bisa diedit selama statusnya masih pending, tetapi setelah status berubah menjadi diproses atau selesai maka isi laporan akan dikunci agar data yang sedang ditangani petugas tidak berubah di tengah proses pemeriksaan.', 1, 1, NULL, NULL, '2026-12-06 20:33:58', '2026-12-06 20:34:47'),
(3, 2, 2, 'Bagaimana jika saya salah menuliskan nominal pembayaran?', 'Jika mahasiswa salah menulis nominal pada pengaduan, maka laporan masih bisa diperbaiki selama statusnya belum diproses, tetapi setelah masuk tahap pemeriksaan data akan dianggap resmi sehingga perubahan isi tidak diperbolehkan lagi untuk menjaga ketepatan verifikasi keuangan.', 1, 3, NULL, NULL, '2026-12-06 20:33:58', '2026-12-06 20:34:47'),
(4, 2, 2, 'Apakah pengaduan keuangan harus dilengkapi bukti?', 'Ya, pengaduan keuangan sangat disarankan disertai bukti seperti slip pembayaran, tangkapan layar status transaksi, atau dokumen lain yang relevan agar petugas dapat memeriksa laporan lebih cepat dan menghindari kesalahan penafsiran saat validasi.', 1, 4, NULL, NULL, '2026-12-06 20:33:58', '2026-12-06 20:34:47'),
(5, 3, 3, 'Siapa yang menangani pengaduan sarana dan prasarana?', 'Semua pengaduan yang masuk ke kategori sarana dan prasarana dapat dilihat oleh seluruh petugas yang terdaftar pada kategori tersebut sehingga laporan tidak bergantung pada satu orang saja dan bisa segera ditindaklanjuti oleh petugas yang sedang bertugas.', 1, 5, NULL, NULL, '2026-12-06 20:33:58', '2026-12-06 20:34:47'),
(6, 3, 3, 'Kapan pengaduan dianggap selesai?', 'Pengaduan dianggap selesai setelah petugas memberikan tanggapan final yang menjelaskan hasil pemeriksaan, tindakan perbaikan, atau solusi yang diberikan, lalu status laporan diubah menjadi selesai sehingga pengaduan otomatis masuk ke riwayat mahasiswa.', 1, 6, NULL, NULL, '2026-12-06 20:33:58', '2026-12-06 20:34:47'),
(7, 1, 1, 'Mengapa pengaduan saya bersifat anonim?', 'Sistem SILAPMA dibuat agar identitas mahasiswa tidak ditampilkan kepada petugas demi menjaga kenyamanan dan mengurangi rasa khawatir saat melapor, walaupun data mahasiswa tetap tersimpan di database internal untuk keperluan riwayat dan pengelolaan sistem.', 1, 7, NULL, NULL, '2026-12-06 20:33:58', '2026-12-06 20:34:47'),
(8, 2, 2, 'Apakah satu pengaduan bisa memiliki banyak tanggapan?', 'Tidak, karena pada desain SILAPMA satu pengaduan hanya memiliki satu tanggapan resmi supaya alurnya tetap sederhana, tidak berubah menjadi percakapan seperti chat, dan hasil penyelesaian dapat dibaca dengan jelas oleh mahasiswa.', 1, 8, NULL, NULL, '2026-12-06 20:33:58', '2026-12-06 20:34:47'),
(9, 3, 3, 'Bagaimana cara melihat riwayat pengaduan?', 'Mahasiswa dapat melihat riwayat pengaduan pada menu history di dashboard, dan semua laporan yang sudah berstatus selesai akan tampil di sana sehingga mahasiswa bisa menelusuri seluruh pengaduan lama tanpa harus mencari satu per satu di daftar aktif.', 1, 9, NULL, NULL, '2026-12-06 20:33:58', '2026-12-06 20:34:47'),
(10, 1, 1, 'Apakah semua mahasiswa boleh memakai SILAPMA?', 'Tidak, karena sistem SILAPMA pada rancangan ini dikhususkan untuk mahasiswa Prodi Sistem Informasi saja agar pengelolaan data, pembatasan akses, dan penyesuaian layanan bisa lebih fokus pada kebutuhan prodi, fakultas, laboratorium, maupun bidang lain yang terkait.', 1, 10, NULL, NULL, '2026-12-06 20:33:58', '2026-12-06 20:34:47');

-- --------------------------------------------------------

--
-- Struktur dari tabel `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori_pengaduan`
--

CREATE TABLE `kategori_pengaduan` (
  `id_kategori` int UNSIGNED NOT NULL,
  `nama_kategori` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi_kategori` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `kategori_pengaduan`
--

INSERT INTO `kategori_pengaduan` (`id_kategori`, `nama_kategori`, `deskripsi_kategori`, `is_active`, `deleted_at`) VALUES
(1, 'Akademik', 'Kategori ini dipakai untuk semua pengaduan yang berkaitan dengan layanan akademik prodi dan fakultas, seperti jadwal kuliah, KRS, KHS, nilai mata kuliah yang belum muncul, perubahan data akademik, surat izin akademik, kendala dosen, dan urusan administrasi pembelajaran yang memengaruhi proses perkuliahan mahasiswa.', 1, NULL),
(2, 'Keuangan', 'Kategori ini dipakai untuk pengaduan yang berhubungan dengan pembayaran UKT, tagihan biaya kuliah, verifikasi pembayaran, kesalahan nominal, keringanan biaya, maupun kendala administrasi keuangan lainnya yang membuat mahasiswa tidak bisa melanjutkan proses akademik secara normal.', 1, NULL),
(3, 'Sarana dan Prasarana', 'Kategori ini digunakan untuk pengaduan terkait fasilitas fisik kampus, seperti kursi rusak, meja patah, LCD tidak menyala, AC tidak dingin, stopkontak bermasalah, toilet kotor, lemari laboratorium rusak, atau fasilitas lain yang mengganggu kenyamanan mahasiswa saat belajar di kelas maupun di laboratorium.', 1, NULL),
(4, 'anjay', 'heheheh', 0, '2026-12-06 17:15:06');

-- --------------------------------------------------------

--
-- Struktur dari tabel `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `id_mhs` int UNSIGNED NOT NULL,
  `nim` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_mhs` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_kelamin` enum('L','P') COLLATE utf8mb4_unicode_ci NOT NULL,
  `angkatan` year NOT NULL,
  `semester` tinyint UNSIGNED NOT NULL,
  `kelas` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_mhs` enum('aktif','cuti','lulus','do') COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `verifikasi_email` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `kode_otp` varchar(6) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `mahasiswa`
--

INSERT INTO `mahasiswa` (`id_mhs`, `nim`, `nama_mhs`, `jenis_kelamin`, `angkatan`, `semester`, `kelas`, `no_hp`, `alamat`, `status_mhs`, `email`, `password`, `verifikasi_email`, `is_active`, `kode_otp`, `remember_token`, `deleted_at`) VALUES
(1, '0725000001', 'Alya Putri', 'P', '2025', 2, 'SI-1', '081234000001', 'Medan', 'aktif', 'alya.si25@gmail.com', '$2y$12$y2jh20/3KwegEyymb2Ny6u5ucJkLUWWt7hXeUQLdFzvNXOleeLvRm', '2026-05-01', 1, NULL, NULL, NULL),
(2, '0725000002', 'Rafi Pratama', 'L', '2025', 2, 'SI-2', '081234000002', 'Deli Serdang', 'aktif', 'rafi.si25@gmail.com', '0725000002', '2026-05-01', 1, NULL, NULL, NULL),
(3, '0725000003', 'Nabila Zahra', 'P', '2025', 2, 'SI-3', '081234000003', 'Medan', 'aktif', 'nabila.si25@gmail.com', '0725000003', '2026-05-01', 1, NULL, NULL, NULL),
(4, '0725000004', 'Fikri Ramadhan', 'L', '2024', 4, 'SI-4', '081234000004', 'Binjai', 'aktif', 'fikri.si24@gmail.com', '0725000004', '2026-05-02', 1, NULL, NULL, NULL),
(5, '0725000005', 'Salsabila Aulia', 'P', '2024', 4, 'SI-5', '081234000005', 'Medan', 'aktif', 'salsa.si24@gmail.com', '0725000005', '2026-05-02', 1, NULL, NULL, NULL),
(6, '0725000006', 'Rizky Maulana', 'L', '2024', 4, 'SI-6', '081234000006', 'Langkat', 'aktif', 'rizky.si24@gmail.com', '0725000006', '2026-05-02', 1, NULL, NULL, NULL),
(7, '0725000007', 'Dinda Maharani', 'P', '2023', 6, 'SI-1', '081234000007', 'Medan', 'aktif', 'dinda.si23@gmail.com', '0725000007', '2026-05-03', 1, NULL, NULL, NULL),
(8, '0725000008', 'Arif Nugroho', 'L', '2023', 6, 'SI-2', '081234000008', 'Tembung', 'aktif', 'arif.si23@gmail.com', '0725000008', '2026-05-03', 1, NULL, NULL, NULL),
(9, '0725000009', 'Nisa Khairunnisa', 'P', '2022', 8, 'SI-3', '081234000009', 'Medan', 'aktif', 'nisa.si22@gmail.com', '0725000009', '2026-05-04', 1, NULL, NULL, NULL),
(10, '0725000010', 'Farhan Akbar', 'L', '2022', 8, 'SI-4', '081234000010', 'Medan', 'aktif', 'farhan.si22@gmail.com', '0725000010', '2026-05-04', 1, NULL, NULL, NULL),
(13, '4598649', 'tes', 'L', '2024', 5, 'SI-2', '081234000001', 'tes', 'aktif', 'haha@gmail.com', 'tes', '2026-06-30', 1, NULL, NULL, NULL),
(15, '070897', 'anjayy bisa', 'L', '2024', 4, 'SI-6', '081234000001', 'mencirim', 'aktif', 'hoho@gmail.com', '123', '2026-07-05', 1, NULL, NULL, NULL),
(16, '0702242129', 'Abdul Hartawan Hadinata Siregar', 'L', '2024', 4, 'SI-6', '085296795689', 'mencirim city', 'aktif', 'hartawanmedan123@gmail.com', '$2y$12$BSP3COZR4uNBmdJ5MlRr8efilyjCtOtRfS/zSaMMIQJP6ZlUm45Ha', '2026-07-05', 1, NULL, 'RFeTUUsyQsBPPQZ8vtuA0jBV3M6sEMQcFQpsGybdcqJe3vrdVdVZxIdJs5hQ', NULL),
(19, '0774328658', 'Edi Angkat', 'L', '2024', 4, 'SI-6', '085296795689', 'sutomo', 'aktif', 'abdulhartawan8@gmail.com', '$2y$12$waPs12cpcOXzO8r2fYudTuDfHEMDCn2ETJwN.VQn8nno51QTZ62hK', '2026-07-06', 1, NULL, NULL, NULL),
(22, '0702242130', 'ABDUL HARTAWAN H SIREGAR', 'L', '2024', 5, 'si6', '085296795689', 'Pekan Rebo,', 'aktif', 'hartawanabdul026@gmail.com', '$2y$12$9qbvz7XZUEts0TlI8x63QeCcIF/2yC8VnXtdiWQbwPrRIo.cWLoQW', '2026-11-09', 1, NULL, NULL, NULL),
(83, '0702248201', 'Fadhil Ramadhan Lubis', 'L', '2024', 5, 'SI-1', '081263018201', 'Medan Tuntungan', 'aktif', 'fadhil.lubis@uinsu.ac.id', '$2y$12$YmAfCEpoYZIpi4jizcUG7O09zX0VbRb/agvhckxRzx8Kw7wEiWuQ6', '2026-12-07', 1, NULL, NULL, NULL),
(84, '0702258202', 'Salsabila Azzahra', 'P', '2025', 3, 'SI-2', '081363028202', 'Medan Johor', 'aktif', 'salsabila.az@uinsu.ac.id', '$2y$12$gtxukON1R8/RYTvLug38dOpn.ErLzsWyG6pbQlkKyrAP1WaMB95ye', '2026-12-07', 1, NULL, NULL, NULL),
(85, '0702238203', 'M. Ridhoalfarizi Siregar', 'L', '2023', 7, 'SI-3', '082163038203', 'MedanSelayang', 'aktif', 'ridho.siregar@uinsu.ac.id', '$2y$12$1oSzt1Au5F/N3Yh/D36Qb..BeP8G/wxuTWakzT3H2E4SWz1ddCgce', '2026-12-07', 1, NULL, NULL, NULL),
(86, '0702248204', 'Anisa Fitriani Harahap', 'P', '2024', 5, 'SI-4', '085263048204', 'Medan Sunggal', 'aktif', 'anisa.harahap@uinsu.ac.id', '$2y$12$NyF5YVVcoPgg0BBD5XwbiOPlage6Rnoi6/rYN9TLTJVTeYiIivYXq', '2026-12-07', 1, NULL, NULL, NULL),
(87, '0702258205', 'Galih Pratama Nasution', 'L', '2025', 3, 'SI-5', '081263058205', 'Medan Helvetia', 'aktif', 'galih.pratama@uinsu.ac.id', '$2y$12$uKUjlGb5EuoCBpFdi9m6GOH1wW3W9BB9HKGGyC0Hv3wQEdRvcCKES', '2026-12-07', 1, NULL, NULL, NULL),
(88, '0702228206', 'Ratna Sari Dewi', 'P', '2022', 9, 'SI-6', '081363068206', 'Medan Baru', 'cuti', 'ratna.dewi@uinsu.ac.id', '$2y$12$b4alPtBcyvOggOmhT/Wdp.D03k/Tg4Nx8cHp12rHUrwDfGbgF1ciS', '2026-12-07', 1, NULL, NULL, NULL),
(89, '0702248207', 'Fauzan Hakim', 'L', '2024', 5, 'SI-1', '082263078207', 'Medan Denai', 'aktif', 'fauzan.hakim@uinsu.ac.id', '$2y$12$6wkVL10cVak6pw/r4NXT9e/7KqqneTfJDwkR2JVNxFw.sNBP3Xnn2', '2026-12-07', 1, NULL, NULL, NULL),
(90, '0702238208', 'Mutiara Indah Sari', 'P', '2023', 7, 'SI-2', '085363088208', 'Medan Amplas', 'aktif', 'mutiara.sari@uinsu.ac.id', '$2y$12$h6ha4VWm/btUq1aGKJQ.eeeu2S8M.o6eKCBbcVLPv4MhYuH4doaAa', '2026-12-07', 1, NULL, NULL, NULL),
(91, '0702258209', 'Akbar Maulana Pane', 'L', '2025', 3, 'SI-3', '081263098209', 'Deli Serdang', 'aktif', 'akbar.pane@uinsu.ac.id', '$2y$12$DreV5myjCSuX11Aj7iJhP.TkXkAd0VQrnN/OJloM9ZQnpnc3yiKVK', '2026-12-07', 1, NULL, NULL, NULL),
(92, '0702248210', 'Zahra Amalia Hasibuan', 'P', '2024', 5, 'SI-4', '081363108210', 'Medan Marelan', 'aktif', 'zahra.amalia@uinsu.ac.id', '$2y$12$Mc3YhFQ.ip4a67fl1W325u4DWqiaK2S9xXj.qfuBR4NTqEXfMz3gG', '2026-12-07', 1, NULL, NULL, NULL),
(93, '0702238211', 'Rendy Kurniawan Putra', 'L', '2023', 7, 'SI-5', '082163118211', 'Medan Perjuangan', 'aktif', 'rendy.putra@uinsu.ac.id', '$2y$12$.ndX3N70B0DgZn1WKomEF.cDAqG7pFIYu/ZknF6Mj.6guVJxqTopa', '2026-12-07', 1, NULL, NULL, NULL),
(94, '0702258212', 'Naila Salsabila Dalimunthe', 'P', '2025', 3, 'SI-6', '085263128212', 'Medan Tembung', 'aktif', 'naila.salsabila@uinsu.ac.id', '$2y$12$n2i3/XA2aV3ttYQOECNejuQLgdGzE9g1WX087DcOa3ngDhB5UNq36', '2026-12-07', 1, NULL, NULL, NULL),
(95, '0702248213', 'Bambang Susilo', 'L', '2024', 5, 'SI-1', '081263138213', 'Medan Area', 'aktif', 'bambang.susilo@uinsu.ac.id', '$2y$12$aQR2Ln5VxKAsUrSfG2oZr.iwkhp2pQ4yjJAHXdGE3wpG.Izl4IDpq', '2026-12-07', 1, NULL, NULL, NULL),
(96, '0702258214', 'Cut Putri Maharani', 'P', '2025', 3, 'SI-2', '081363148214', 'Medan Kota', 'aktif', 'cut.putri@uinsu.ac.id', '$2y$12$EciAn15w5YC.xxYD89Eh5OZAPMqQFXauu5d/AVq0EC/5KXrBli..u', '2026-12-07', 1, NULL, NULL, NULL),
(97, '0702238215', 'Rehan Aldiansyah', 'L', '2023', 7, 'SI-3', '082163158215', 'Binjai Barat', 'aktif', 'rehan.aldi@uinsu.ac.id', '$2y$12$hb3LXJwKJgtWB3UJNksuW.Y0rBfJrlTKJ8p9fPgtTqV7X.8fq1t0K', '2026-12-07', 1, NULL, NULL, NULL),
(98, '0702248216', 'Suci Rahmadani Pasaribu', 'P', '2024', 5, 'SI-4', '085263168216', 'Medan Polonia', 'aktif', 'suci.pasaribu@uinsu.ac.id', '$2y$12$umSdAzzV1iZhEiRjrD04UeAjAy00XMSNlZqAuiS7Zq3kyeYO9J6ym', '2026-12-07', 1, NULL, NULL, NULL),
(99, '0702228217', 'Hendra Gunawan', 'L', '2022', 9, 'SI-5', '082263178217', 'Medan Petisah', 'cuti', 'hendra.g@uinsu.ac.id', '$2y$12$JKVONq4cFVOU4H2NcBu/3eUE.tK9oYY3vURQJKp1mT9wkgNmX2i7a', '2026-12-07', 1, NULL, NULL, NULL),
(100, '0702258218', 'Tasya Kamila', 'P', '2025', 3, 'SI-6', '081263188218', 'Medan Maimun', 'aktif', 'tasya.kamila@uinsu.ac.id', '$2y$12$kT4GJe02mqPJHjKlr2aiR.Os5hDVGlvagT2MoOa7lSXlP9zBCLY0G', '2026-12-07', 1, NULL, NULL, NULL),
(101, '0702248219', 'Fikri Haikal', 'L', '2024', 5, 'SI-1', '081363198219', 'Medan Tuntungan', 'aktif', 'fikri.haikal@uinsu.ac.id', '$2y$12$cKOcQv1uvJe5sZfY7JHmFOFr0iORXd80e5ppDh3DhSDuYlE5EjUbC', '2026-12-07', 1, NULL, NULL, NULL),
(102, '0702238220', 'Ayu Lestari Tambunan', 'P', '2023', 7, 'SI-2', '085363208220', 'Medan Johor', 'aktif', 'ayu.tambunan@uinsu.ac.id', '$2y$12$KKL/w2CzoFqiiy9qRihEV.4mX8d/wqDTSjtLnNCwGlBoLmJEvJCiK', '2026-12-07', 1, NULL, NULL, NULL),
(103, '0702242128', 'anjayy', 'L', '2024', 5, 'SI-6', '085296795689', 'medan', 'aktif', 'hartawanabdul5@gmail.com', '$2y$12$juNKa87MFkTKh34xCuIgHuPPBXwbLmU2m.NMtsfNXvKzQ0vY7Cw7G', '2026-12-07', 1, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_09_000001_create_silapma_tables', 1),
(5, '2026_11_09_000002_create_audit_logs_table', 1),
(6, '2026_11_16_180536_add_remember_token', 2),
(7, '2026_12_04_153328_create_ai_assistant_tables', 3),
(8, '2026_12_04_184612_add_source_document_columns_to_ai_knowledge_bases_table', 4),
(9, '2026_12_06_094716_setup_super_admin_foundation', 5),
(10, '2026_12_07_032930_enhance_faq_table_for_super_admin', 6);

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengaduan`
--

CREATE TABLE `pengaduan` (
  `id_pengaduan` int UNSIGNED NOT NULL,
  `id_mhs` int UNSIGNED NOT NULL,
  `id_kategori` int UNSIGNED NOT NULL,
  `judul_pengaduan` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `isi_pengaduan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_bukti` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_pengaduan` enum('pending','diproses','selesai','tidak_valid') COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_pengaduan` date NOT NULL,
  `rerouted_at` timestamp NULL DEFAULT NULL,
  `rerouted_by` bigint UNSIGNED DEFAULT NULL,
  `reroute_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengaduan`
--

INSERT INTO `pengaduan` (`id_pengaduan`, `id_mhs`, `id_kategori`, `judul_pengaduan`, `isi_pengaduan`, `file_bukti`, `status_pengaduan`, `tanggal_pengaduan`, `rerouted_at`, `rerouted_by`, `reroute_note`) VALUES
(1, 1, 3, 'Kursi Rusak di Ruang 301', 'Kursi di ruang 301 patah pada bagian kaki sehingga tidak bisa digunakan saat perkuliahan dan sangat mengganggu posisi duduk mahasiswa ketika kelas berlangsung.', 'bukti_001.jpg', 'pending', '2026-05-01', NULL, NULL, NULL),
(2, 2, 1, 'KRS Tidak Muncul', 'Menu KRS belum tampil pada akun saya walaupun jadwal pengisian sudah dibuka sehingga saya tidak bisa mengisi mata kuliah yang seharusnya diambil pada semester ini.', 'bukti_002.png', 'diproses', '2026-05-01', NULL, NULL, NULL),
(3, 3, 2, 'Tagihan UKT Tidak Sesuai', 'Nominal tagihan UKT saya muncul lebih besar dari yang dijelaskan pada awal semester dan saya membutuhkan pengecekan ulang agar tidak terjadi kesalahan pembayaran.', 'bukti_003.jpg', 'selesai', '2026-05-02', NULL, NULL, NULL),
(4, 4, 3, 'LCD Proyektor Tidak Menyala', 'LCD di kelas tidak menampilkan gambar meskipun kabel sudah terpasang dengan benar sehingga materi kuliah tidak dapat ditampilkan secara optimal.', 'bukti_004.jpg', 'selesai', '2026-05-02', NULL, NULL, NULL),
(5, 5, 1, 'Nilai Belum Muncul', 'Salah satu nilai mata kuliah belum tampil di sistem walaupun perkuliahan sudah selesai dan saya ingin memastikan apakah data tersebut belum diinput atau masih menunggu validasi dosen.', 'bukti_005.png', 'pending', '2026-05-03', NULL, NULL, NULL),
(6, 6, 2, 'Pembayaran Belum Terverifikasi', 'Saya sudah melakukan pembayaran, tetapi status verifikasi masih tertunda di sistem sehingga saya tidak bisa melanjutkan proses administrasi berikutnya.', 'bukti_006.jpg', 'diproses', '2026-05-03', NULL, NULL, NULL),
(7, 7, 3, 'AC Kelas Tidak Dingin', 'AC di ruang kelas terasa panas dan tidak mengeluarkan udara dingin secara normal sehingga suasana belajar menjadi tidak nyaman.', 'bukti_007.jpg', 'selesai', '2026-05-04', NULL, NULL, NULL),
(8, 8, 1, 'Portal KRS Lambat', 'Saat membuka halaman KRS, sistem sangat lambat dan sering gagal saat menyimpan data sehingga saya khawatir data pengisian mata kuliah tidak tersimpan dengan benar.', 'bukti_008.png', 'selesai', '2026-05-05', NULL, NULL, NULL),
(9, 9, 2, 'Permintaan Keringanan UKT', 'Saya ingin mengajukan keringanan UKT karena kondisi ekonomi keluarga sedang menurun dan saya berharap ada arahan lebih lanjut mengenai prosedur pengajuannya.', 'bukti_009.jpg', 'selesai', '2026-05-05', NULL, NULL, NULL),
(10, 10, 3, 'Lemari Laboratorium Rusak', 'Pintu lemari penyimpanan alat laboratorium rusak dan tidak bisa ditutup rapat sehingga alat praktikum berisiko tidak aman saat disimpan.', 'bukti_010.jpg', 'diproses', '2026-05-06', NULL, NULL, NULL),
(11, 1, 1, 'Surat Izin Akademik Belum Diproses', 'Surat izin akademik yang saya ajukan masih belum memiliki status di sistem dan saya membutuhkan kepastian agar tidak mengganggu proses perkuliahan yang sedang berjalan.', 'bukti_011.png', 'selesai', '2026-05-07', NULL, NULL, NULL),
(12, 2, 3, 'Toilet Lantai 2 Kotor', 'Toilet lantai dua perlu dibersihkan karena kondisi kebersihannya sudah mengganggu kenyamanan mahasiswa yang menggunakan fasilitas tersebut setiap hari.', 'bukti_012.jpg', 'pending', '2026-05-08', NULL, NULL, NULL),
(13, 3, 2, 'Data Tagihan Tidak Sesuai', 'Data tagihan semester ini berbeda dengan informasi yang saya terima saat registrasi ulang sehingga saya ingin dilakukan pemeriksaan ulang pada data administrasi keuangan saya.', 'bukti_013.png', 'selesai', '2026-05-09', NULL, NULL, NULL),
(14, 4, 1, 'Nama di KRS Salah', 'Nama pada KRS masih salah dan perlu diperbaiki agar sesuai dengan identitas resmi mahasiswa karena kesalahan data dapat menimbulkan kendala pada administrasi akademik berikutnya.', 'bukti_014.jpg', 'diproses', '2026-05-10', NULL, NULL, NULL),
(15, 5, 3, 'Stopkontak Kelas Bermasalah', 'Stopkontak di kelas sering longgar dan kadang tidak mengalirkan listrik dengan baik sehingga penggunaan alat bantu belajar menjadi terganggu.', 'bukti_015.png', 'selesai', '2026-05-11', NULL, NULL, NULL),
(17, 1, 3, 'jadi gini lee', 'haaahh gitu lah pokoknya', 'bukti_6a43c6548eb30.jpeg', 'pending', '2026-06-30', NULL, NULL, NULL),
(19, 6, 1, 'ada yang berak di celana', 'anjayyy', 'bukti_6a43b2cb13c58.png', 'tidak_valid', '2026-06-30', NULL, NULL, NULL),
(20, 1, 3, 'tes', 'apakah bisa kalau filenya pdf?', 'bukti_6a43c6660a8b7.pdf', 'tidak_valid', '2026-06-30', NULL, NULL, NULL),
(24, 6, 2, 'heheheh', 'tes', 'bukti_6a43e8d69d65e.png', 'pending', '2026-06-30', NULL, NULL, NULL),
(25, 6, 1, 'hohoho', 'tes', 'bukti_6a43e8f02a0a8.jpeg', 'diproses', '2026-06-30', NULL, NULL, NULL),
(26, 16, 1, 'jadi gini lee', 'haaahh gitu lah pokoknya. anjayy bisa gitu rupanya', 'evidence/dpIYKIdB7nndH0Kt08PLQiyCFSXmbuDEXsLubt8p.png', 'selesai', '2026-07-05', NULL, NULL, NULL),
(27, 19, 1, 'Nilai KHS Belum Muncul', 'Di portalsia nilai ipk saya untuk sem  ini belum keluar. bagaimana solusinya?', 'bukti_6a4b29257f01e.png', 'selesai', '2026-07-06', NULL, NULL, NULL),
(31, 16, 1, 'TES 2', 'Sudah saya siapkan pembaruan sesuai alur yang Anda minta.\r\n\r\n## Perilaku baru\r\n\r\n### Tambah pengaduan\r\n\r\nSetelah berhasil:\r\n\r\n```text\r\nPengaduan Baru Berhasil Ditambahkan\r\n```\r\n\r\nPengguna diarahkan ke:\r\n\r\n```text\r\n/mahasiswa/dashboard?page=riwayat\r\n```\r\n\r\nAlert success berwarna hijau muncul tepat di bawah filter status pengaduan.\r\n\r\n### Edit pengaduan\r\n\r\nSetelah berhasil:\r\n\r\n```text\r\nPengaduan Berhasil Di Edit\r\n```\r\n\r\nPengguna juga diarahkan ke halaman riwayat dengan alert hijau.\r\n\r\n### Hapus pengaduan\r\n\r\nSetelah berhasil:\r\n\r\n```text\r\nPengaduan Berhasil Dihapus\r\n```\r\n\r\nPengguna diarahkan ke halaman riwayat dengan alert hijau.\r\n\r\n### Jika sudah memiliki 3 pengaduan aktif\r\n\r\nKetika pengguna menekan tombol **Buat Pengaduan Baru**, sistem akan menampilkan modal:\r\n\r\n> Kamu memiliki 3 pengaduan aktif (maks. 3). Tunggu salah satu selesai sebelum membuat pengaduan baru.\r\n\r\nJadi tidak lagi hanya diam atau menggunakan alert browser bawaan.\r\n\r\n---\r\n\r\n## 1. Perbarui controller\r\n\r\nBuka:\r\n\r\n```text\r\napp/Http/Controllers/MahasiswaController.php\r\n```\r\n\r\nGanti method:\r\n\r\n- `store()`\r\n- `update()`\r\n- `destroy()`\r\n\r\nGunakan kode dari file berikut:\r\n\r\n[Patch Controller Redirect dan Pesan Sukses]( /home/ubuntu/work_silapma/full_blade_replacements/MahasiswaController_success_redirect_patch.php.txt )\r\n\r\nPatch tersebut menggunakan:\r\n\r\n```php\r\n->route(\'mahasiswa.dashboard\', [\'page\' => \'riwayat\'])\r\n```\r\n\r\ndan flash session:\r\n\r\n```php\r\n->with(\'success_message\', \'Pengaduan Baru Berhasil Ditambahkan\');\r\n```\r\n\r\nPesan yang digunakan:\r\n\r\n```php\r\nPengaduan Baru Berhasil Ditambahkan\r\nPengaduan Berhasil Di Edit\r\nPengaduan Berhasil Dihapus\r\n```\r\n\r\n## 2. Perbarui dashboard Blade\r\n\r\nGanti file:\r\n\r\n```text\r\nresources/views/mahasiswa/dashboard.blade.php\r\n```\r\n\r\ndengan file berikut:\r\n\r\n[Dashboard Success Alert dan Limit Modal]( /home/ubuntu/work_silapma/full_blade_replacements/mahasiswa_dashboard_success_and_limit.blade.php )\r\n\r\nFile Blade tersebut sudah mencakup:\r\n\r\n- Alert success di bawah filter status.\r\n- Redirect ke tab Riwayat melalui parameter `page=riwayat`.\r\n- State Alpine `limitModalOpen`.\r\n- Modal batas tiga pengaduan aktif.\r\n- Tombol `Mengerti` untuk menutup modal.\r\n- Tombol close melalui klik area luar modal.\r\n- Dukungan tombol `Escape` untuk menutup modal.\r\n\r\n## 3. Bersihkan cache dan build\r\n\r\nSetelah menyalin file, jalankan:\r\n\r\n```bash\r\nphp artisan optimize:clear\r\nphp artisan view:clear\r\nnpm run build\r\n```\r\n\r\nSaya sudah melakukan validasi sementara:\r\n\r\n```text\r\nController syntax: OK\r\nBlade compilation: OK\r\nRedirect riwayat: OK\r\nSuccess flash: OK\r\nLimit modal: OK\r\n```\r\n\r\nPanduan lengkap pemasangan tersedia di:\r\n\r\n[README Success Redirect dan Limit Modal]( /home/ubuntu/work_silapma/full_blade_replacements/README_SUCCESS_REDIRECT_LIMIT_MODAL.md )\r\n\r\nPerlu diperhatikan bahwa validasi maksimal tiga pengaduan tetap harus dipertahankan di controller. Modal hanya memberikan feedback yang lebih baik kepada pengguna, sedangkan controller tetap menjadi pengaman utama sistem.', 'evidence/ubAdTLUh72dJVwOG7t4V667jHUdXLLtCanZtKC21.pdf', 'selesai', '2026-11-16', NULL, NULL, NULL),
(33, 16, 1, 'TES 2', 'tessssssss', 'evidence/E0k3wv09uICHD4UcoVKmweKiJNplpnCmXwMUAYGx.jpeg', 'tidak_valid', '2026-11-16', NULL, NULL, NULL),
(34, 16, 1, 'apakah bisa', 'anjaayy ternyata bisa', 'evidence/st9ikLYSPyw59lNABVx9CasgvuqELdjpK9ZYxX7L.png', 'pending', '2026-11-24', NULL, NULL, NULL),
(35, 16, 2, 'hemm bisa ga ya', 'gileee wkwkwkw', 'evidence/opKG530dRpI0cy8VbRto4ZeMABLvJmYidmZn9fEX.pdf', 'pending', '2026-11-24', NULL, NULL, NULL),
(36, 16, 1, 'Krs saya belum di tanda tanganin', 'pembimbing saya namanya pak rahmad dan saya kesulitan menemuinya sehingga saya belum tanda tangan', 'evidence/2Z0AtIOR3f6uIVOuiAxbxG3M9rhPap2W1tpo8WsB.png', 'selesai', '2026-11-24', NULL, NULL, NULL),
(37, 16, 3, 'Ac lagi rusak', 'jshfgshsfghk', 'evidence/pXfmYT7K9WoIrktoA3FNvxJmdiu7aVjdLlHDmtBU.pdf', 'tidak_valid', '2026-11-24', NULL, NULL, NULL),
(38, 16, 3, 'remote ac hilang', 'ac ruangan 304', 'evidence/S1CuwBtXHGLw6OftLzbW7zH6ajPaDl0s8MDQ3vWy.png', 'selesai', '2026-11-24', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `petugas`
--

CREATE TABLE `petugas` (
  `id_petugas` int UNSIGNED NOT NULL,
  `nip` varchar(18) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_petugas` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jabatan` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kategori` int UNSIGNED NOT NULL,
  `no_hp` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verifikasi_email` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `petugas`
--

INSERT INTO `petugas` (`id_petugas`, `nip`, `nama_petugas`, `jabatan`, `id_kategori`, `no_hp`, `email`, `password`, `remember_token`, `verifikasi_email`, `is_active`, `deleted_at`) VALUES
(1, '198501012010011000', 'Andi Saputra', 'Petugas Akademik', 1, '081234100009', 'andi.saputra@gmail.com', '$2y$12$ZqNPNZ0Fk14DL4jc21UMi.r5FBnePpgvtvTtp6dfxmL7jJptgDM7u', NULL, '2026-05-01', 1, NULL),
(2, '198602142011011000', 'Budi Santoso', 'Petugas Keuangan', 2, '081234100002', 'budi.santoso@gmail.com', '$2y$12$UC8AdTMrttljn7FrpH4Va.iNRLnAxA2bCI6GRen3d7hwT8u0KOfxC', NULL, '2026-05-01', 1, NULL),
(3, '198703302012011000', 'Dimas Pratama', 'Petugas Sarpras', 3, '081234100003', 'dimas.pratama@gmail.com', '$2y$12$qspBTkMP.33exQp8XFEMZet.MgkzVTeWG5Csk1XGhTyFvw3vXJUmG', NULL, '2026-05-01', 1, NULL),
(4, '358693', 'tes', 'rektor', 2, '085296795689', 'hartawanmedan123@gmail.com', 'tes', NULL, '2026-06-30', 1, NULL),
(5, '46356', 'tes', 'mahasiswa biasa', 3, '085296795689', 'haha@gmail.com', 'tes', NULL, '2026-06-30', 1, NULL),
(6, '12345678', 'Abdul Hartawan Hadinata Siregar', 'Pria Solo😈', 3, '085296795689', 'abdulhartawan8@gmail.com', '12345678', NULL, '2026-07-06', 1, NULL),
(7, '123456', 'ABDUL HARTAWAN H SIREGAR', 'rektor', 1, '085296795680', 'hartawanabdul026@gmail.com', '$2y$12$djCg6YzMEBVXLIpBTGfkT.X7IedDwhzUT4K/J5nlZC4UcAwb2O/Yy', NULL, '2026-11-23', 1, NULL),
(8, '198503142012031001', 'Hendra Wijaya, S.kom.', 'Staf Layanan Akademik', 1, '081260011001', 'hendra.wijaya@uinsu.ac.id', '$2y$12$7Sa.re9jQfsrxDe8ZL4IQukH2vAjDcV5H.4YmvvbHcaLUTrX4jN12', NULL, '2026-12-07', 1, NULL),
(9, '198907212015032002', 'Ratna Sari Dewi, S.e.', 'Bendahara Pengeluaran', 2, '081360021002', 'ratna.dewi@uinsu.ac.id', '$2y$12$0dzIQqJG.EJd.PCRjC2j5.VVTQ24Qbvb.hgY8gIryJ.dS/yjwUHbW', NULL, '2026-12-07', 1, NULL),
(10, '198211052010011003', 'Drs.zulkifli Harahap,M.si', 'Koordinator Aset & Ruang', 3, '082160031003', 'zulkifli.harahap@uinsu.ac.id', '$2y$12$JZRAgbvJIn.HHW1s5CKNGeN.oB2GqwmPjVZge/5YnioQ24ORBqhoG', NULL, '2026-12-07', 1, NULL),
(11, '199104182018032004', 'Fitriani Nasution, M.kom.', 'Staf Administrasi Nilai', 1, '085260041004', 'fitriani.nasution@uinsu.ac.id', '$2y$12$l1YUkasFib.mhhj3DTPvXOejXdh4ummnLzDqGo0oLbIjukqeV6LRm', NULL, '2026-12-07', 1, NULL),
(12, '198709122014031005', 'Ahmad Fauzan Siregar, S.ak.', 'Verifikator UKT & Beasiswa', 2, '081260051005', 'ahmad.fauzan@uinsu.ac.id', '$2y$12$/mKcKGhhgwymyY59JamxpuA3VxXCDIAx7vK3a04lvMeRvm2joOjVq', NULL, '2026-12-07', 1, NULL),
(13, '198406252011011006', 'Bambang Supriyanto, S.t.', 'Teknisi Gedung & Fasilitas', 3, '081360061006', 'bambang.supriyanto@uinsu.ac.id', '$2y$12$id7w6OrvhvAw2FnF1WLWg.v0B8G1chr8tDBS2Ov3IdR7rLjF6lUsC', NULL, '2026-12-07', 1, NULL),
(14, '199002102019032007', 'Nurul Hidayah, S.pd.', 'Staf Layanan Mahasiswa', 1, '082260071007', 'nurul.hidayah@uinsu.ac.id', '$2y$12$lzOKA8vVnCxQ8Ex6JQ62U.mff73BcwSKzOfr4DIRvSPF0R4UOSazi', NULL, '2026-12-07', 1, NULL),
(15, '198608302013032008', 'Dewi Kartika Lubis, M.ak.', 'Koordinator Bidang Keuangan', 2, '085360081008', 'dewi.kartika@uinsu.ac.id', '$2y$12$T0MAAzmRTqFZB8jyVMzC0eYF1mAcmUnFLuU3qBAelDOhEVmrEht7i', NULL, '2026-12-07', 1, NULL),
(16, '199201152020031009', 'Rizky Pratama Pane, S.kom.', 'Pengelola Laboratorium', 3, '081260091009', 'rizky.pane@uinsu.ac.id', '$2y$12$JJrNw9/ydo2XufG1Bk/Ra.r.8DhSrqcGeXqKW6EE4ZhrSUeT9TNFW', NULL, '2026-12-07', 1, NULL),
(17, '198812032016032010', 'Siti Aminah Dalimunthe, M.kom.', 'Koordinator Bidang Akademik', 1, '081360101010', 'siti.aminah@uinsu.ac.id', '$2y$12$lJZu5HtHwZGxSesj8aT4Ze/MEMtqeVgqye2.vU1X8YOgcFRl9NYKW', NULL, '2026-12-07', 1, NULL),
(18, '198305192009011011', 'Agus Salim Tanjung, S.e.', 'Staf Perencanaan Anggaran', 2, '082160111011', 'agus.salim@uinsu.ac.id', '$2y$12$bA/AipzmM7UupOFsFEl85e0MWuLgXXscrlrdNBwYN.KHsDHHGg7Pu', NULL, '2026-12-07', 1, NULL),
(19, '199307282021031012', 'Ilham Ramadhan Pasaribu, S.t.', 'Staf Pemeliharaan Sarpras', 3, '085260121012', 'ilham.pasaribu@uinsu.ac.id', '$2y$12$Op2Y/NfalvAaVqrZY.vXreRrF/PFMUpW5rP3SNYdSWT/EMQ4luxyC', NULL, '2026-12-07', 1, NULL),
(20, '198910112017032013', 'Laila Majnun Hasibuan, S.sos.', 'Operator PDDIKTI & Jadwal', 1, '081260131013', 'laila.hasibuan@uinsu.ac.id', '$2y$12$b3s4YDilQTCFdhx6Jl1eYul1yR68fcy4UdItiRclPWHUWLeiybMpa', NULL, '2026-12-07', 1, NULL),
(21, '198604042014032014', 'Cut Mutia Ramadhan, S.e.', 'Staf Pembukuan & Laporan', 2, '081360141014', 'cut.mutia@uinsu.ac.id', '$2y$12$P/ZclzptwuxKcfuHMlgStOrQJVlDXJcFqODlgrPetBUASzKf0pB.q', NULL, '2026-12-07', 1, NULL),
(22, '198109272008011015', 'Syahrul Gunawan, S.t.', 'Koordinator Sarana Prasarana', 3, '082160151015', 'syahrul.gunawan@uinsu.ac.id', '$2y$12$Mpt2y/n94GiLAczverSnDu4yQfJS9lF9Az.0hx/3F6Q7yF5uGv1Yu', NULL, '2026-12-07', 1, NULL),
(23, '199403162022032016', 'Nadia Puspita Sari, S.kom.', 'Staf Layanan Wisuda', 1, '085260161016', 'nadia.puspita@uinsu.ac.id', '$2y$12$Sp8qhEhX.nfNgppch20IIurTPSpASsZkI6lUCVUUmfTjMLXDzvkRC', NULL, '2026-12-07', 1, NULL),
(24, '198711222015031017', 'Taufik Hidayatullah, S.ak.', 'Staf Pencairan Dana', 2, '082260171017', 'taufik.h@uinsu.ac.id', '$2y$12$xnly8gzu.XL/iys305V/NOjnbptz1tANldjWmj9LmGj/CM5U4jll6', NULL, '2026-12-07', 1, NULL),
(25, '199006092018031018', 'Deni Kurniawan Ritonga, A.md.', 'Petugas Inventaris Barang', 3, '081260181018', 'deni.ritonga@uinsu.ac.id', '$2y$12$lB2a5ri4gXtercBgVDWEp.oabQGneM4pcs6FGT0IEiUcEJKBHb7CO', NULL, '2026-12-07', 1, NULL),
(26, '198508142012032019', 'Sri Wahyuni Tambunan, M.pd.', 'Staf Kurikulum & Akreditasi', 1, '081360191019', 'sri.wahyuni@uinsu.ac.id', '$2y$12$VlEE8Oc5TTIP0XsYwEPZJeqV5pmHplvBk5U9VnADBxETotx99M6lO', NULL, '2026-12-07', 1, NULL),
(27, '199205022020032020', 'Wulan Dari Batubara, S.e.', 'Staf Verifikasi Pembayaran', 2, '085360201020', 'wulan.batubara@uinsu.ac.id', '$2y$12$CTlV9E7ryCEeQjrWepQJ/eV0hyymp9FpNUVYJlzqn3toAKxnmRPza', NULL, '2026-12-07', 1, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('7j1L1XoQ96xh0KpcJbvw4q9I7486RHDKTYWX6jIt', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiI0aG41NTRoUEZYMk9WaGxsN2U4NE5XZFNxRWxpQ3FTcVlqWWYyeDdTIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL3NpbGFwbWEtbGFyYXZlbC50ZXN0XC9tYWhhc2lzd2FcL2Rhc2hib2FyZCIsInJvdXRlIjoibWFoYXNpc3dhLmRhc2hib2FyZCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3N1cGVyX2FkbWluXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfc3VwZXJfYWRtaW4iOiI2ZGEzYzIzMTc1MDk2OWRkNjYyZDg2MGEwODRmMzE4ZGQ0NWQ1OTI3N2YzMDAwYjJiOWZhOGQ1Y2YyZGQ2ZmMwIiwibG9naW5fbWFoYXNpc3dhXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEwMywicGFzc3dvcmRfaGFzaF9tYWhhc2lzd2EiOiJmNmRkNmQwYWFmZWRjNDExNDcwMzU0YmMzYTRmYzk3N2VmOThhMGRiMGE1N2ViYTlhMDhjZTNhOGY0YWZlMzhhIn0=', 1796643978),
('taPk5RwZ0AxoeJdvVVTUBj1mRNCGLyDXEDI0HCVk', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJEbjJ0dGNpSWRuQzI0bno3ZG5VWDFCYlI5cnVaMDhKWDRGSjF2V1NnIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvc2lsYXBtYS1sYXJhdmVsLnRlc3RcL21haGFzaXN3YVwvZGFzaGJvYXJkIiwicm91dGUiOiJtYWhhc2lzd2EuZGFzaGJvYXJkIn0sImxvZ2luX21haGFzaXN3YV81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxNiwicGFzc3dvcmRfaGFzaF9tYWhhc2lzd2EiOiJkZDEwZGE1OTIzNTIyMDQ3ZmM3MGU5NTI3MDQ0NzgyZTEzZjQxODlkNjc3NGI4ZDBhZDNjZjg4OTk1MTA1YWJjIn0=', 1796632734),
('YoDwM0cZyy52wXg0V9vzkTgitfF3c8pB32sph5gI', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', 'eyJfdG9rZW4iOiJ0cjg3M2ZCWlpuN2gwcWllUVg3dzFldlM5NzhOUTN6WlFUaDc3bUdpIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvc2lsYXBtYS1sYXJhdmVsLnRlc3RcL3BldHVnYXNcL2xvZ2luIiwicm91dGUiOiJwZXR1Z2FzLmxvZ2luIn19', 1796630345);

-- --------------------------------------------------------

--
-- Struktur dari tabel `super_admins`
--

CREATE TABLE `super_admins` (
  `id_super_admin` bigint UNSIGNED NOT NULL,
  `nip` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_super_admin` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jabatan` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit_level` enum('prodi','rektorat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'prodi',
  `unit_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `super_admins`
--

INSERT INTO `super_admins` (`id_super_admin`, `nip`, `nama_super_admin`, `jabatan`, `unit_level`, `unit_name`, `email`, `no_hp`, `password`, `is_active`, `last_login_at`, `remember_token`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, '197805142005011002', 'Dr. Ahmad Fauzi, M.Kom.', 'Ketua Program Studi Sistem Informasi', 'prodi', 'Program Studi Sistem Informasi FST UINSU', 'kaprodi.si@uinsu.ac.id', '081260001101', '$2y$12$tYqfHM1IQgoYT8o.1dGMU.TUBz//P5K5uRVjb6JyHJLULzRBx8Hyy', 1, '2026-12-07 03:49:52', NULL, '2026-12-06 02:58:24', '2026-12-07 03:49:52', NULL),
(2, '197209211998031001', 'Prof. Dr. H. Ridwan Lubis, M.Ag.', 'Wakil Rektor Bidang Kemahasiswaan', 'rektorat', 'Rektorat Universitas Islam Negeri Sumatera Utara', 'rektorat@uinsu.ac.id', '081260001102', '$2y$12$Pb9jbCujIs4RXE3WWU3I3u4A547Mj/H97wvDuU7c606lyNzlIQt42', 1, NULL, NULL, '2026-12-06 02:58:24', '2026-12-06 02:58:24', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `system_settings`
--

CREATE TABLE `system_settings` (
  `id` bigint UNSIGNED NOT NULL,
  `key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `group` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `label` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `system_settings`
--

INSERT INTO `system_settings` (`id`, `key`, `value`, `group`, `label`, `created_at`, `updated_at`) VALUES
(1, 'institution_university', 'Universitas Islam Negeri Sumatera Utara Medan', 'report', 'Nama Universitas', '2026-12-06 02:58:24', '2026-12-06 02:58:24'),
(2, 'institution_faculty', 'Fakultas Sains dan Teknologi', 'report', 'Nama Fakultas', '2026-12-06 02:58:24', '2026-12-06 02:58:24'),
(3, 'institution_department', 'Program Studi Sistem Informasi', 'report', 'Nama Program Studi', '2026-12-06 02:58:24', '2026-12-06 02:58:24'),
(4, 'institution_address', 'Jln. Lapangan Golf, Desa Durian Jangak, Kecamatan Pancur Batu, Kabupaten Deli Serdang Provinsi Sumatera Utara, Kode Pos: 20353', 'report', 'Alamat Kop Laporan', '2026-12-06 02:58:24', '2026-12-06 21:24:11'),
(5, 'report_signer_title', 'Ketua Program Studi Sistem Informasi', 'report', 'Jabatan Penandatangan Laporan', '2026-12-06 02:58:24', '2026-12-06 02:58:24'),
(6, 'report_signer_name', 'Rakhmat Kurniawan R, S.T., M.Kom', 'report', 'Nama Penandatangan Laporan', '2026-12-06 02:58:24', '2026-12-06 20:57:59'),
(7, 'report_signer_nip', '197805142005011002', 'report', 'NIP Penandatangan Laporan', '2026-12-06 02:58:24', '2026-12-06 02:58:24'),
(8, 'ai_assistant_enabled', '1', 'ai', 'Aktifkan Layanan Asisten AI Mahasiswa', '2026-12-06 02:58:24', '2026-12-06 02:58:24'),
(9, 'institution_contact', 'Telp. (061) 6615683 - 6622925, Fax. (061) 6615683', 'report', 'Telepon & Fax Kop', '2026-12-06 21:24:11', '2026-12-06 21:24:11'),
(10, 'institution_web_email', 'URL: www.saintek.uinsu.ac.id, email: saintek@uinsu.ac.id', 'report', 'Website & Email Kop', '2026-12-06 21:24:11', '2026-12-06 21:24:11');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tanggapan`
--

CREATE TABLE `tanggapan` (
  `id_tanggapan` int UNSIGNED NOT NULL,
  `id_pengaduan` int UNSIGNED NOT NULL,
  `id_petugas` int UNSIGNED NOT NULL,
  `tanggal_tanggapan` date NOT NULL,
  `tanggapan` text COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tanggapan`
--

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
(12, 27, 1, '2026-07-06', 'Nilai Anda Sudah Kami Input dan sudah tampil di portalsia. silahkan cek kembali'),
(13, 26, 1, '2026-11-23', 'okelah kalau itu mau mu'),
(14, 33, 1, '2026-11-23', 'apalah ga jelas'),
(15, 31, 1, '2026-11-23', 'boleh lah'),
(16, 36, 1, '2026-11-24', 'pak rahmat sudah ada di prodi sampai jam 4 sore. langsung aja kemari'),
(17, 37, 3, '2026-11-24', 'ac nya ga rusak kok mungkin otak anda yang rusak'),
(18, 38, 3, '2026-11-24', 'remote ac sudah ditemukan oleh cs di lantai 3 silahkan ambil');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `ai_chat_messages`
--
ALTER TABLE `ai_chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_chat_mhs_session_index` (`id_mhs`,`session_key`,`id`),
  ADD KEY `ai_chat_mhs_created_index` (`id_mhs`,`created_at`);

--
-- Indeks untuk tabel `ai_knowledge_bases`
--
ALTER TABLE `ai_knowledge_bases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ai_knowledge_kode_butir` (`kode_butir`),
  ADD KEY `ai_knowledge_category_active_index` (`id_kategori`,`is_active`),
  ADD KEY `ai_knowledge_locked_index` (`is_locked`),
  ADD KEY `ai_knowledge_source_file_index` (`source_file_path`);

--
-- Indeks untuk tabel `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_logs_actor_index` (`actor_type`,`actor_id`),
  ADD KEY `audit_logs_auditable_index` (`auditable_type`,`auditable_id`),
  ADD KEY `audit_logs_action_index` (`action`);

--
-- Indeks untuk tabel `auth_tokens`
--
ALTER TABLE `auth_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `auth_tokens_token_hash_unique` (`token_hash`),
  ADD KEY `auth_tokens_user_purpose_index` (`user_type`,`user_id`,`purpose`),
  ADD KEY `auth_tokens_expires_at_index` (`expires_at`);

--
-- Indeks untuk tabel `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indeks untuk tabel `faq`
--
ALTER TABLE `faq`
  ADD PRIMARY KEY (`id_faq`),
  ADD KEY `fk_faq_petugas` (`id_petugas`),
  ADD KEY `fk_faq_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indeks untuk tabel `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kategori_pengaduan`
--
ALTER TABLE `kategori_pengaduan`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indeks untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`id_mhs`),
  ADD UNIQUE KEY `uq_mahasiswa_nim` (`nim`),
  ADD UNIQUE KEY `uq_mahasiswa_email` (`email`);

--
-- Indeks untuk tabel `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indeks untuk tabel `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD PRIMARY KEY (`id_pengaduan`),
  ADD KEY `fk_pengaduan_mahasiswa` (`id_mhs`),
  ADD KEY `fk_pengaduan_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `petugas`
--
ALTER TABLE `petugas`
  ADD PRIMARY KEY (`id_petugas`),
  ADD UNIQUE KEY `uq_petugas_nip` (`nip`),
  ADD UNIQUE KEY `uq_petugas_email` (`email`),
  ADD KEY `fk_petugas_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indeks untuk tabel `super_admins`
--
ALTER TABLE `super_admins`
  ADD PRIMARY KEY (`id_super_admin`),
  ADD UNIQUE KEY `super_admins_nip_unique` (`nip`),
  ADD UNIQUE KEY `super_admins_email_unique` (`email`);

--
-- Indeks untuk tabel `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `system_settings_key_unique` (`key`);

--
-- Indeks untuk tabel `tanggapan`
--
ALTER TABLE `tanggapan`
  ADD PRIMARY KEY (`id_tanggapan`),
  ADD KEY `fk_tanggapan_pengaduan` (`id_pengaduan`),
  ADD KEY `fk_tanggapan_petugas` (`id_petugas`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `ai_chat_messages`
--
ALTER TABLE `ai_chat_messages`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=79;

--
-- AUTO_INCREMENT untuk tabel `ai_knowledge_bases`
--
ALTER TABLE `ai_knowledge_bases`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT untuk tabel `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT untuk tabel `auth_tokens`
--
ALTER TABLE `auth_tokens`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `faq`
--
ALTER TABLE `faq`
  MODIFY `id_faq` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `kategori_pengaduan`
--
ALTER TABLE `kategori_pengaduan`
  MODIFY `id_kategori` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `mahasiswa`
--
ALTER TABLE `mahasiswa`
  MODIFY `id_mhs` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- AUTO_INCREMENT untuk tabel `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `pengaduan`
--
ALTER TABLE `pengaduan`
  MODIFY `id_pengaduan` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT untuk tabel `petugas`
--
ALTER TABLE `petugas`
  MODIFY `id_petugas` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT untuk tabel `super_admins`
--
ALTER TABLE `super_admins`
  MODIFY `id_super_admin` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `tanggapan`
--
ALTER TABLE `tanggapan`
  MODIFY `id_tanggapan` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `ai_chat_messages`
--
ALTER TABLE `ai_chat_messages`
  ADD CONSTRAINT `fk_ai_chat_mahasiswa` FOREIGN KEY (`id_mhs`) REFERENCES `mahasiswa` (`id_mhs`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `ai_knowledge_bases`
--
ALTER TABLE `ai_knowledge_bases`
  ADD CONSTRAINT `fk_ai_knowledge_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_pengaduan` (`id_kategori`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `faq`
--
ALTER TABLE `faq`
  ADD CONSTRAINT `fk_faq_kategori_fk` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_pengaduan` (`id_kategori`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_faq_petugas_fk` FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD CONSTRAINT `fk_pengaduan_kategori_fk` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_pengaduan` (`id_kategori`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pengaduan_mahasiswa_fk` FOREIGN KEY (`id_mhs`) REFERENCES `mahasiswa` (`id_mhs`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `petugas`
--
ALTER TABLE `petugas`
  ADD CONSTRAINT `fk_petugas_kategori_fk` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_pengaduan` (`id_kategori`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tanggapan`
--
ALTER TABLE `tanggapan`
  ADD CONSTRAINT `fk_tanggapan_pengaduan_fk` FOREIGN KEY (`id_pengaduan`) REFERENCES `pengaduan` (`id_pengaduan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tanggapan_petugas_fk` FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
