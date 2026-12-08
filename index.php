<?php
// ===== BAGIAN 1: PENGATURAN SESSION DAN FUNGSI =====

// Atur masa hidup session 30 hari (dalam detik) agar data tetap ada walau browser ditutup
$masaHidup = 60 * 60 * 24 * 30;
// Server menyimpan data session selama masa hidup tersebut
ini_set('session.gc_maxlifetime', $masaHidup);
// Cookie session di browser juga berlaku selama masa hidup tersebut
session_set_cookie_params($masaHidup);
// Mulai session (harus sebelum ada output HTML apa pun)
session_start();

// Fungsi untuk membaca data siswa dari session
function bacaData() {
    // Jika session belum berisi data, kembalikan array kosong (belum ada daftar nilai)
    return $_SESSION['data_nilai'] ?? [];
}

// Fungsi untuk menyimpan data siswa ke session
function simpanData($data) {
    // Simpan array siswa ke dalam session
    $_SESSION['data_nilai'] = $data;
}

// Fungsi untuk menghitung statistik satu siswa
function hitungStatistik($mtk, $bhs, $ipa) {
    // Kumpulkan ketiga nilai dalam satu array
    $nilai = [$mtk, $bhs, $ipa];
    // Hitung nilai total
    $total = array_sum($nilai);
    // Hitung rata-rata = total / 3
    $rata = $total / 3;
    // Kembalikan semua hasil perhitungan
    return [
        'total'     => $total,                                  // nilai total
        'tertinggi' => max($nilai),                             // nilai tertinggi siswa
        'terendah'  => min($nilai),                             // nilai terendah siswa
        'rata'      => $rata,                                   // nilai rata-rata
        'keterangan'=> ($rata >= 70) ? 'Lulus' : 'Tidak Lulus' // Lulus jika rata-rata >= 70
    ];
}

// Fungsi singkat untuk mengamankan teks sebelum ditampilkan (mencegah XSS)
function h($teks) {
    // Ubah karakter khusus HTML menjadi aman
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

// Fungsi untuk menentukan nama kelas CSS sesuai keterangan
function kelasKet($ket) {
    // Hijau untuk Lulus, merah untuk Tidak Lulus
    return ($ket === 'Lulus') ? 'lulus' : 'tidak';
}

// ===== BAGIAN 2: PROSES TAMBAH DATA =====

// Siapkan variabel pesan error
$error = '';

// Cek apakah form dikirim dengan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil dan bersihkan nama siswa
    $nama = trim($_POST['nama'] ?? '');
    // Ambil nilai Matematika
    $mtk = $_POST['matematika'] ?? '';
    // Ambil nilai Bahasa
    $bhs = $_POST['bahasa'] ?? '';
    // Ambil nilai IPA
    $ipa = $_POST['ipa'] ?? '';

    // Validasi: nama tidak boleh kosong
    if ($nama === '') {
        $error = 'Nama siswa wajib diisi.';
    // Validasi: semua nilai harus angka antara 0 sampai 100
    } elseif (!is_numeric($mtk) || !is_numeric($bhs) || !is_numeric($ipa)
        || $mtk < 0 || $mtk > 100 || $bhs < 0 || $bhs > 100 || $ipa < 0 || $ipa > 100) {
        $error = 'Nilai harus berupa angka 0 - 100.';
    } else {
        // Baca data lama dari session
        $data = bacaData();
        // Tambahkan siswa baru ke akhir array
        $data[] = [
            'nama'       => $nama,          // nama siswa
            'matematika' => (float)$mtk,    // nilai matematika
            'bahasa'     => (float)$bhs,    // nilai bahasa
            'ipa'        => (float)$ipa     // nilai IPA
        ];
        // Simpan kembali ke session
        simpanData($data);
        // Redirect agar data tidak terkirim ulang saat halaman di-refresh
        header('Location: index.php');
        // Hentikan eksekusi setelah redirect
        exit;
    }
}

// Baca data terbaru untuk ditampilkan
$data = bacaData();

// Cek apakah sedang membuka halaman detail (?detail=nomor_index)
$tampilDetail = isset($_GET['detail']) && isset($data[(int)$_GET['detail']]);
?>
<!DOCTYPE html>
<!-- Dokumen HTML5 -->
<html lang="id">
<head>
    <!-- Pengkodean karakter -->
    <meta charset="UTF-8">
    <!-- Agar tampil baik di layar HP -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Judul tab browser -->
    <title><?= $tampilDetail ? 'Detail Nilai Siswa' : 'Aplikasi Pengolahan Nilai Ujian' ?></title>
    <style>
        /* Gaya dasar seluruh halaman */
        body { font-family: Arial, sans-serif; font-size: 13px; margin: 0; padding: 20px 30px; color: #222; }
        /* Bagian kepala (logo dan judul) di tengah */
        .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 20px; }
        /* Batasi ukuran logo sekolah agar tidak terlalu besar */
        .kop img, .kop svg { height: 70px; width: auto; }
        /* Judul utama */
        .kop h2 { margin: 4px 0 0; font-size: 14px; }
        /* Alamat sekolah */
        .kop small { font-size: 10px; }
        /* Kotak form diletakkan di tengah */
        .form-box { width: 260px; margin: 0 auto 25px; }
        /* Label form */
        .form-box label { display: block; font-size: 10px; margin-top: 8px; }
        /* Kolom input form */
        .form-box input { width: 100%; box-sizing: border-box; padding: 5px; border: 1px solid #999; border-radius: 3px; }
        /* Tombol tambah data */
        .btn { margin-top: 12px; background: #4CAF50; color: #fff; border: 0; padding: 6px 12px; border-radius: 3px; cursor: pointer; }
        /* Pesan kesalahan */
        .error { color: #c00; font-size: 11px; margin-top: 8px; }
        /* Judul bagian */
        h3 { font-size: 13px; margin: 15px 0 8px; }
        /* Gaya tabel */
        table { border-collapse: collapse; width: 100%; }
        /* Sel tabel */
        th, td { text-align: left; padding: 5px 8px; border-bottom: 1px solid #ddd; font-size: 11px; }
        /* Header tabel */
        th { background: #f2f2f2; }
        /* Warna teks Lulus */
        .lulus { color: green; }
        /* Warna teks Tidak Lulus */
        .tidak { color: red; }
        /* Kotak ringkasan nilai tertinggi dan terendah */
        .ringkas { margin: 12px 0; padding: 8px 12px; background: #f7f7f7; border: 1px solid #ddd; font-size: 12px; }
        /* Tabel detail dibuat lebih sempit */
        .detail table { width: auto; }
    </style>
</head>
<body>

<?php if ($tampilDetail): // ===== HALAMAN DETAIL ===== ?>
    <?php
    // Ambil data siswa sesuai index yang diklik
    $s = $data[(int)$_GET['detail']];
    // Hitung statistik siswa tersebut
    $st = hitungStatistik($s['matematika'], $s['bahasa'], $s['ipa']);
    ?>
    <!-- Wadah halaman detail -->
    <div class="detail">
        <!-- Judul halaman detail -->
        <h3>Detail Nilai Siswa</h3>
        <!-- Tabel detail siswa -->
        <table>
            <!-- Baris judul kolom -->
            <tr>
                <th>Nama</th><th>Matematika</th><th>Bahasa</th><th>IPA</th>
                <th>Total</th><th>Tertinggi</th><th>Terendah</th><th>Rata-rata</th><th>Keterangan</th>
            </tr>
            <!-- Baris isi data siswa -->
            <tr>
                <td><?= h($s['nama']) ?></td>
                <td><?= h($s['matematika']) ?></td>
                <td><?= h($s['bahasa']) ?></td>
                <td><?= h($s['ipa']) ?></td>
                <td><?= h($st['total']) ?></td>
                <td><?= h($st['tertinggi']) ?></td>
                <td><?= h($st['terendah']) ?></td>
                <td><?= number_format($st['rata'], 2) ?></td>
                <td class="<?= kelasKet($st['keterangan']) ?>"><?= h($st['keterangan']) ?></td>
            </tr>
        </table>
        <!-- Tautan kembali ke halaman utama -->
        <p><a href="index.php">&laquo; Kembali</a></p>
    </div>

<?php else: // ===== HALAMAN UTAMA ===== ?>

    <!-- Kepala halaman: logo, judul, alamat -->
    <div class="kop">
        <?php if (file_exists(__DIR__ . '/logo.png')): // Jika file logo.png ada, pakai logo asli ?>
            <!-- Logo sekolah dari file logo.png -->
            <img src="logo.png" alt="Logo SMK Negeri 1 Tengaran">
        <?php else: // Jika belum ada, tampilkan logo sementara ?>
          <img src="SMKNTENGARAN.png" alt="Logo" style="height:70px; width:auto;">
        <?php endif; ?>
        <!-- Judul aplikasi -->
        <h2>Aplikasi Pengolahan Nilai Ujian<br>SMK Negeri 1 Tengaran</h2>
        <!-- Alamat sekolah -->
        <small>Jl. Darun'naim Desa Karangduren Kec. Tengaran Kab. Semarang</small>
    </div>

    <!-- Form input data siswa -->
    <form class="form-box" method="post" action="index.php">
        <!-- Input nama siswa -->
        <label>Nama Siswa:</label>
        <input type="text" name="nama" required value="<?= h($_POST['nama'] ?? '') ?>">
        <!-- Input nilai Matematika -->
        <label>Nilai Matematika:</label>
        <input type="number" name="matematika" min="0" max="100" step="any" required>
        <!-- Input nilai Bahasa -->
        <label>Nilai Bahasa:</label>
        <input type="number" name="bahasa" min="0" max="100" step="any" required>
        <!-- Input nilai IPA -->
        <label>Nilai IPA:</label>
        <input type="number" name="ipa" min="0" max="100" step="any" required>
        <!-- Tampilkan pesan error jika ada -->
        <?php if ($error): ?><div class="error"><?= h($error) ?></div><?php endif; ?>
        <!-- Tombol kirim -->
        <button class="btn" type="submit">Tambah Data</button>
    </form>

    <?php if (count($data) > 0): // Tampilkan daftar HANYA jika sudah ada data ?>
        <?php
        // Siapkan array untuk menampung hasil hitung semua siswa
        $hasil = [];
        // Hitung statistik setiap siswa
        foreach ($data as $i => $s) {
            $hasil[$i] = hitungStatistik($s['matematika'], $s['bahasa'], $s['ipa']);
        }
        // Ambil seluruh rata-rata untuk mencari yang tertinggi dan terendah
        $semuaRata = array_column($hasil, 'rata');
        // Cari rata-rata tertinggi
        $rataMax = max($semuaRata);
        // Cari rata-rata terendah
        $rataMin = min($semuaRata);
        // Cari nama siswa pemilik rata-rata tertinggi
        $namaMax = $data[array_search($rataMax, $semuaRata)]['nama'];
        // Cari nama siswa pemilik rata-rata terendah
        $namaMin = $data[array_search($rataMin, $semuaRata)]['nama'];
        ?>

        <!-- Judul daftar -->
        <h3>Daftar Nilai Siswa</h3>
        <!-- Tabel daftar nilai -->
        <table>
            <!-- Baris judul kolom -->
            <tr>
                <th>No</th><th>Nama</th><th>Matematika</th><th>Bahasa</th><th>IPA</th>
                <th>Total</th><th>Tertinggi</th><th>Terendah</th><th>Rata-rata</th><th>Keterangan</th><th>Detail</th>
            </tr>
            <!-- Ulangi baris untuk setiap siswa -->
            <?php foreach ($data as $i => $s): $st = $hasil[$i]; ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= h($s['nama']) ?></td>
                <td><?= h($s['matematika']) ?></td>
                <td><?= h($s['bahasa']) ?></td>
                <td><?= h($s['ipa']) ?></td>
                <td><?= h($st['total']) ?></td>
                <td><?= h($st['tertinggi']) ?></td>
                <td><?= h($st['terendah']) ?></td>
                <td><?= number_format($st['rata'], 2) ?></td>
                <td class="<?= kelasKet($st['keterangan']) ?>"><?= h($st['keterangan']) ?></td>
                <td><a href="index.php?detail=<?= $i ?>">Detail</a></td>
            </tr>
            <?php endforeach; ?>
        </table>

        <!-- Ringkasan nilai tertinggi dan terendah -->
        <div class="ringkas">
            <!-- Rata-rata tertinggi beserta nama siswa -->
            <strong>Nilai Tertinggi:</strong> <?= number_format($rataMax, 2) ?> (<?= h($namaMax) ?>) &nbsp;|&nbsp;
            <!-- Rata-rata terendah beserta nama siswa -->
            <strong>Nilai Terendah:</strong> <?= number_format($rataMin, 2) ?> (<?= h($namaMin) ?>)
        </div>
    <?php endif; ?>

<?php endif; ?>

</body>
</html>
