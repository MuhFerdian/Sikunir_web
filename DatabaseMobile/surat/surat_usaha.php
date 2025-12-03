<?php
include("../Koneksi.php");
header("Content-Type: application/json");
error_reporting(E_ALL);
ini_set('display_errors', 1);

// DATA dari masyarakat
$username           = $_POST['username'] ?? '';
$nama               = $_POST['nama'] ?? '';
$alamat             = $_POST['alamat'] ?? '';
$keterangan_usaha   = $_POST['keterangan_usaha'] ?? '';
$ttl                = $_POST['tempat_tanggal_lahir'] ?? '';
$kapan_usaha        = $_POST['kapan_usaha'] ?? '';       // Tambahan
$lokasi_usaha       = $_POST['lokasi_usaha'] ?? '';      // Tambahan
$kode_surat         = $_POST['kode_surat'] ?? 'SKU';

// VALIDASI WAJIB
if (empty($username) || empty($nama) || empty($alamat) || empty($keterangan_usaha) || empty($ttl)) {
    echo json_encode([
        "status" => false,
        "message" => "Lengkapi semua data!"
    ]);
    exit;
}

// Nomor pengajuan otomatis
$no_pengajuan = "SKU-" . time();

// PROCESS FILE OPSIONAL
$fileName = null;
if (!empty($_FILES['file']['name']) && $_FILES['file']['error'] == 0) {
    $folder = "../surat/upload_surat/"; 
    if (!file_exists($folder)) {
        mkdir($folder, 0777, true);
    }

    // Hindari nama file duplikat
    $fileExt = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
    $fileName = $no_pengajuan . "." . $fileExt;

    if (!move_uploaded_file($_FILES['file']['tmp_name'], $folder . $fileName)) {
        echo json_encode([
            "status" => false,
            "message" => "Gagal meng-upload file!"
        ]);
        exit;
    }
}

// Insert ke TABEL SKU
$sql = "INSERT INTO surat_keterangan_usaha 
        (no_pengajuan, nama, alamat, keterangan_usaha, tempat_tanggal_lahir, kapan_usaha, lokasi_usaha, file, kode_surat, username)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $konek->prepare($sql);
$stmt->bind_param(
    "ssssssssss",
    $no_pengajuan,
    $nama,
    $alamat,
    $keterangan_usaha,
    $ttl,
    $kapan_usaha,   // Tambahan
    $lokasi_usaha,  // Tambahan
    $fileName,
    $kode_surat,
    $username
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => true,
        "message" => "Pengajuan berhasil dikirim!",
        "no_pengajuan" => $no_pengajuan
    ]);
} else {
    echo json_encode([
        "status" => false,
        "message" => "Gagal mengirim pengajuan"
    ]);
}
?>
