<?php
header('Content-Type: application/json; charset=UTF-8');
require("../Koneksi.php"); // Pastikan $konek sudah terkoneksi di sini

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Fungsi log (opsional)
function logcat($msg) { error_log("[SKTM LOG] " . $msg); }

// Cek Koneksi Database
if (!isset($konek) || $konek->connect_error) {
    http_response_code(500);
    echo json_encode(["kode" => 0, "pesan" => "Koneksi database gagal."]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['kode' => 0, 'pesan' => 'Metode tidak diizinkan']);
    $konek->close();
    exit;
}

// 1. Ambil dan Sanitasi Data
$nama = mysqli_real_escape_string($konek, $_POST['nama'] ?? '');
$ttl = mysqli_real_escape_string($konek, $_POST['tempat_tanggal_lahir'] ?? '');
$sekolah = mysqli_real_escape_string($konek, $_POST['asal_sekolah'] ?? '');
$keperluan = mysqli_real_escape_string($konek, $_POST['keperluan'] ?? '');

$namaOrtu = mysqli_real_escape_string($konek, $_POST['nama_orangtua'] ?? '');
$nikOrtu = mysqli_real_escape_string($konek, $_POST['nik_orangtua'] ?? '');
$alamatOrtu = mysqli_real_escape_string($konek, $_POST['alamat_orangtua'] ?? '');
$ttlOrtu = mysqli_real_escape_string($konek, $_POST['tempat_tanggal_lahir_orangtua'] ?? '');
$pekerjaanOrtu = mysqli_real_escape_string($konek, $_POST['pekerjaan_orangtua'] ?? '');

$username = mysqli_real_escape_string($konek, $_POST['username'] ?? '');

// Cek data wajib
if (empty($nama) || empty($nikOrtu) || empty($username)) {
    http_response_code(400);
    echo json_encode(["kode" => 0, "pesan" => "Data wajib (Nama Pemohon, NIK Orang Tua, Username) tidak lengkap."]);
    $konek->close();
    exit;
}

// 2. Penanganan File Upload dan Perbaikan Path
// DIREKTORI DISAMAKAN DENGAN SKK: "../surat/upload_surat/"
$target_dir = "../surat/upload_surat/"; // Path penyimpanan di server
$file_db_name = NULL; // Nama file yang disimpan di database (NULL jika tidak ada file)

// Cek dan buat direktori
if (!is_dir($target_dir)) {
    if (!mkdir($target_dir, 0777, true)) {
        http_response_code(500);
        echo json_encode(["kode" => 0, "pesan" => "Gagal membuat folder upload."]);
        $konek->close();
        exit();
    }
}

if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $f = $_FILES['file'];
    
    // Validasi dasar
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
    if (!in_array($ext, $allowed_ext)) {
        http_response_code(400);
        echo json_encode(["kode" => 0, "pesan" => "Tipe file tidak valid. (Hanya JPG, PNG, PDF)"]);
        $konek->close();
        exit;
    }
    
    // Nama file unik (mirip dengan SKK)
    $temp = explode(".", $f["name"]);
    $newfilename = round(microtime(true)) . '.' . end($temp);
    $target = $target_dir . $newfilename;
    
    // $safe_name = "sktm_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext; // Dihapus, diganti format skk
    // $target = $target_dir . $safe_name;

    if (move_uploaded_file($f['tmp_name'], $target)) {
        // INI PENTING: SKK menyimpan HANYA NAMA FILE di database.
        $file_db_name = $newfilename;
    } else {
        http_response_code(500);
        echo json_encode(["kode" => 0, "pesan" => "Gagal menyimpan file upload di server."]);
        $konek->close();
        exit;
    }
}

$kode_surat = "SKTM";

// 3. Query dengan String Interpolation
$query = "INSERT INTO surat_sktm 
(kode_surat, nama, tempat_tanggal_lahir, asal_sekolah, keperluan, 
 nama_orangtua, nik_orangtua, alamat_orangtua, tempat_tanggal_lahir_orangtua, 
 pekerjaan_orangtua, username, file)
VALUES 
('$kode_surat', '$nama', '$ttl', '$sekolah', '$keperluan', 
 '$namaOrtu', '$nikOrtu', '$alamatOrtu', '$ttlOrtu', 
 '$pekerjaanOrtu', '$username', '$file_db_name')"; // Menggunakan $file_db_name

// 4. Eksekusi Query
if (mysqli_query($konek, $query)) {
    echo json_encode(["kode" => 1, "pesan" => "Pengajuan SKTM berhasil dikirim"]);
} else {
    http_response_code(500);
    echo json_encode(["kode" => 0, "pesan" => "Gagal menyimpan data ke database.", "error" => mysqli_error($konek)]);
}

$konek->close();
?>