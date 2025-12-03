<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

include 'koneksi.php'; // Pastikan koneksi.php ada

if (!isset($conn) || $conn->connect_error) {
    die("Koneksi ke database gagal.");
}

// -----------------------------------------------------------
// LOGIKA FILTER (SAMA SEPERTI laporan.php)
// -----------------------------------------------------------

// Mendefinisikan tanggal dasar untuk filter
$today = date('Y-m-d');
$firstDayOfWeek = date('Y-m-d', strtotime('monday this week'));
$firstDayOfMonth = date('Y-m-01');
$firstDayOfYear = date('Y-01-01');

$arsip = $_GET['arsip'] ?? 'all';
$judulTampilan = 'Semua';

// Inisialisasi
$whereClause = "WHERE laporan.status IN ('Selesai', 'Tolak')"; 
$params = [];
$types = '';
$judulArsip = 'Semua';
$isCustomFilter = false;

$mulai = $_GET['mulai'] ?? '';
$akhir = $_GET['akhir'] ?? '';

if ($mulai && $akhir) {
    if (strtotime($mulai) && strtotime($akhir) && strtotime($mulai) <= strtotime($akhir)) {
        $whereClause .= " AND DATE(laporan.tanggal) BETWEEN ? AND ?";
        $params = [$mulai, $akhir];
        $types = 'ss';
        $judulArsip = "Custom_" . date('Ymd', strtotime($mulai)) . "_" . date('Ymd', strtotime($akhir));
        $judulTampilan = "Custom (" . date('d F Y', strtotime($mulai)) . " – " . date('d F Y', strtotime($akhir)) . ")";
        $isCustomFilter = true;
    } else {
        $mulai = $akhir = '';
    }
}

if (!$isCustomFilter) {
    if ($arsip === 'harian') {
        $whereClause .= " AND DATE(laporan.tanggal) = ?";
        $params = [$today];
        $types = 's';
        $judulArsip = 'Harian_' . date('Ymd');
        $judulTampilan = 'Harian';
    } elseif ($arsip === 'mingguan') {
        $whereClause .= " AND DATE(laporan.tanggal) >= ?";
        $params = [$firstDayOfWeek];
        $types = 's';
        $judulArsip = 'Mingguan_' . date('Ymd');
        $judulTampilan = 'Mingguan';
    } elseif ($arsip === 'bulanan') {
        $whereClause .= " AND DATE(laporan.tanggal) >= ?";
        $params = [$firstDayOfMonth];
        $types = 's';
        $judulArsip = 'Bulanan_' . date('Ym');
        $judulTampilan = 'Bulanan';
    } elseif ($arsip === 'tahunan') {
        $whereClause .= " AND DATE(laporan.tanggal) >= ?";
        $params = [$firstDayOfYear];
        $types = 's';
        $judulArsip = 'Tahunan_' . date('Y');
        $judulTampilan = 'Tahunan';
    }
}

// -----------------------------------------------------------
// QUERY DATA
// -----------------------------------------------------------
$sql = "SELECT
            laporan.id_laporan,
            pengajuan_surat.username, 
            pengajuan_surat.nama,
            pengajuan_surat.kode_surat,
            DATE(laporan.tanggal) AS tanggal,
            laporan.status,
            COALESCE(
                surat_domisili.alamat, 
                surat_berkelakuan_baik.alamat,
                surat_kehilangan.alamat,
                surat_keterangan_beda_nama.alamat,
                surat_keterangan_kematian.alamat,
                surat_keterangan_usaha.alamat,
                surat_sktm.alamat_orangtua 
            ) AS alamat_lengkap
        FROM laporan
        INNER JOIN pengajuan_surat ON pengajuan_surat.id_laporan = laporan.id_laporan
        LEFT JOIN surat_domisili ON pengajuan_surat.kode_surat = 'SKD' AND pengajuan_surat.no_pengajuan = surat_domisili.no_pengajuan
        LEFT JOIN surat_berkelakuan_baik ON pengajuan_surat.kode_surat = 'SKBB' AND pengajuan_surat.no_pengajuan = surat_berkelakuan_baik.no_pengajuan
        LEFT JOIN surat_kehilangan ON pengajuan_surat.kode_surat = 'SKK' AND pengajuan_surat.no_pengajuan = surat_kehilangan.no_pengajuan
        LEFT JOIN surat_keterangan_beda_nama ON pengajuan_surat.kode_surat = 'SKBN' AND pengajuan_surat.no_pengajuan = surat_keterangan_beda_nama.no_pengajuan
        LEFT JOIN surat_keterangan_kematian ON pengajuan_surat.kode_surat = 'SKKM' AND pengajuan_surat.no_pengajuan = surat_keterangan_kematian.no_pengajuan
        LEFT JOIN surat_keterangan_usaha ON pengajuan_surat.kode_surat = 'SKU' AND pengajuan_surat.no_pengajuan = surat_keterangan_usaha.no_pengajuan
        LEFT JOIN surat_sktm ON pengajuan_surat.kode_surat = 'SKTM' AND pengajuan_surat.no_pengajuan = surat_sktm.no_pengajuan
        $whereClause
        ORDER BY laporan.tanggal DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();


// -----------------------------------------------------------
// EKSPOR KE EXCEL (HTML/XLS)
// -----------------------------------------------------------
$filename = "Laporan_Surat_Arsip_" . $judulArsip . ".xls";

// Header untuk memaksa download file Excel
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
?>
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Laporan Surat Arsip <?= htmlspecialchars($judulTampilan) ?></title>
    <style>
        body { font-family: Arial, sans-serif; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; vertical-align: top; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .title { font-size: 18pt; font-weight: bold; margin-bottom: 5px; }
        .subtitle { font-size: 12pt; margin-bottom: 20px; }
        /* Style ini akan membantu Excel menampilkan data lebih rapi */
        .text-center { text-align: center; }
        .text-wrap { white-space: normal; }
    </style>
</head>
<body>

<div class="title">LAPORAN ARSIP SURAT</div>
<div class="subtitle">Filter: <?= htmlspecialchars($judulTampilan) ?></div>

<table>
    <thead>
        <tr>
            <th style="width: 5%;" class="text-center">ID Laporan</th>
            <th style="width: 10%;">Username</th>
            <th style="width: 15%;">Nama Pemohon</th>
            <th style="width: 35%;">Alamat</th>
            <th style="width: 10%;" class="text-center">Kode Surat</th>
            <th style="width: 15%;" class="text-center">Tanggal Pengajuan</th>
            <th style="width: 10%;" class="text-center">Status</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td class="text-center"><?= htmlspecialchars($row['id_laporan']) ?></td>
                    <td><?= htmlspecialchars($row['username']) ?></td>
                    <td><?= htmlspecialchars($row['nama']) ?></td>
                    <td class="text-wrap">
                        <?php 
                        // Membersihkan line break untuk tampilan Excel yang lebih baik
                        echo nl2br(htmlspecialchars($row['alamat_lengkap'])); 
                        ?>
                    </td>
                    <td class="text-center"><?= htmlspecialchars($row['kode_surat']) ?></td>
                    <td class="text-center"><?= htmlspecialchars(date('d F Y', strtotime($row['tanggal']))) ?></td>
                    <td class="text-center"><?= htmlspecialchars($row['status']) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="7" class="text-center">Tidak ada data laporan ditemukan.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

</body>
</html>
<?php
exit();
?>