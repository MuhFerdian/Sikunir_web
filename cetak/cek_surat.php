<?php
// Memastikan file koneksi tersedia
require("../koneksi.php");

// Daftar whitelist kode surat beserta nama tabel dan judul surat (untuk keamanan)
$validTables = [
    'SKK'  => ['table' => 'surat_kehilangan',               'judul' => 'SURAT KETERANGAN KEHILANGAN'],
    'SKBB' => ['table' => 'surat_berkelakuan_baik',         'judul' => 'SURAT KETERANGAN BERKELAKUAN BAIK'],
    'SKD'  => ['table' => 'surat_domisili',                 'judul' => 'SURAT KETERANGAN DOMISILI'],
    'SKTM' => ['table' => 'surat_sktm',                     'judul' => 'SURAT KETERANGAN TIDAK MAMPU'],
    'SKKM' => ['table' => 'surat_keterangan_kematian',      'judul' => 'SURAT KETERANGAN KEMATIAN'],
    'SKBN' => ['table' => 'surat_keterangan_beda_nama',     'judul' => 'SURAT KETERANGAN BEDA NAMA'],
    'SKU'  => ['table' => 'surat_keterangan_usaha',         'judul' => 'SURAT KETERANGAN USAHA'],
    // Tambahkan kode surat lain di sini jika diperlukan
];

// Mengambil dan memvalidasi parameter dari URL
$no_pengajuan = $_GET['no_pengajuan'] ?? '';
$kode_surat   = strtoupper($_GET['kode_surat'] ?? '');
$ttd_pilihan  = $_GET['ttd'] ?? 'kepaladesa';      // Default: tanda tangan Kepala Desa
$use_barcode  = $_GET['barcode'] ?? 'no';         // Opsi: 'yes' atau 'no'

// Validasi parameter wajib
if (empty($no_pengajuan) || empty($kode_surat) || !array_key_exists($kode_surat, $validTables)) {
    die("Error: Parameter pengajuan tidak lengkap atau kode surat tidak valid.");
}

// Mendapatkan informasi tabel dan judul surat berdasarkan kode
$table_name   = $validTables[$kode_surat]['table'];
$judul_surat  = $validTables[$kode_surat]['judul'];

/**
 * Fungsi: Mengambil data surat berdasarkan nomor pengajuan
 * 
 * @param mysqli $conn Koneksi database
 * @param string $table_name Nama tabel surat
 * @param string $no_pengajuan Nomor pengajuan
 * @return array|null Data surat + nama pemohon, atau null jika tidak ditemukan
 */
function getSuratData($conn, $table_name, $no_pengajuan) {
    $query = "SELECT 
                s.*, 
                p.nama AS nama_pemohon
              FROM `$table_name` s
              LEFT JOIN pengajuan_surat p 
                ON s.no_pengajuan = p.no_pengajuan
              WHERE s.no_pengajuan = ?";

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        die("Gagal prepare data surat: " . $conn->error);
    }

    $stmt->bind_param("s", $no_pengajuan);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();

    return $data;
}

/**
 * Fungsi: Mengambil data pejabat desa berdasarkan kunci jabatan
 * 
 * @param mysqli $conn Koneksi database
 * @param string $jabatan_key Kunci jabatan ('kepaladesa', 'sekretaris', dll)
 * @return array|null Data pejabat, atau null jika tidak ditemukan
 */
function getPejabatData($conn, $jabatan_key) {
    $map = [
        'kepaladesa' => 'Kepala Desa Kuncir',
        'sekretaris' => 'Sekretaris Desa Kuncir'
    ];

    if (!isset($map[$jabatan_key])) {
        return null;
    }

    $jabatan = $map[$jabatan_key];
    $query = "SELECT nama, nip, jabatan, barcode 
              FROM pejabat_desa 
              WHERE jabatan = ?";

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param("s", $jabatan);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();

    return $data;
}

// Ambil data surat dan data pejabat penandatangan
$surat = getSuratData($conn, $table_name, $no_pengajuan);
$pejabat_ttd = getPejabatData($conn, $ttd_pilihan);

// Fallback jika data pejabat tidak ditemukan di database
if (!$pejabat_ttd) {
    $pejabat_ttd = [
        'nama'     => 'Pejabat Belum Terdaftar',
        'nip'      => 'NIP. -',
        'jabatan'  => 'Pejabat Desa',
        'barcode'  => null
    ];
}

// Validasi keberadaan data surat
if (!$surat) {
    die("Data surat tidak ditemukan untuk No. Pengajuan: " . htmlspecialchars($no_pengajuan));
}

// Format tanggal cetak dalam bahasa Indonesia
setlocale(LC_TIME, 'id_ID.utf8', 'id_ID', 'indonesian');
$tanggal_cetak_indo = strftime('%d %B %Y');

// Render template surat
require 'cetak_surat.php';
?>