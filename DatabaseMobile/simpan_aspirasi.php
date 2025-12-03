<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

date_default_timezone_set('Asia/Jakarta');

include "Koneksi.php";

// $waktu_submit = date('Y-m-d H:i:s');

$judul     = $_POST['judul'] ?? '';
$kategori  = $_POST['kategori'] ?? '';
$deskripsi = $_POST['deskripsi'] ?? '';
$username  = $_POST['username'] ?? '';

$fotoPath = null;

// --- CEK KONEKSI ---
if ($konek->connect_error) {
    echo json_encode([
        "kode" => 0,
        "pesan" => "Koneksi gagal",
        "error" => $konek->connect_error
    ]);
    exit;
}

////////////////////////////////////////////////////////////
//                UPLOAD FOTO OPSIONAL
////////////////////////////////////////////////////////////

if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {

    // Folder tujuan: DatabaseMobile/surat/upload_surat/
    // $targetDir = __DIR__ . "../uploads/upload_aspirasi/";
    $targetDir = "../uploads/upload_aspirasi/";

    // Buat folder jika belum ada
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    // Nama file unik
    $fileName = "aspirasi_" . time() . "_" . basename($_FILES['foto']['name']);
    $targetFile = $targetDir . $fileName;

    // Pindahkan file
    if (move_uploaded_file($_FILES['foto']['tmp_name'], $targetFile)) {
        // Simpan PATH relatif untuk database
        $fotoPath = "../uploads//upload_aspirasi/" . $fileName;
    } else {
        echo json_encode([
            "kode" => 0,
            "pesan" => "Gagal upload foto"
        ]);
        exit;
    }
}

////////////////////////////////////////////////////////////
//                      SIMPAN DATA
////////////////////////////////////////////////////////////

$query = "
INSERT INTO pengajuan_aspirasi 
(judul, kategori, deskripsi, foto, username)
VALUES (?, ?, ?, ?, ?)";

$stmt = $konek->prepare($query);

if (!$stmt) {
    echo json_encode([
        "kode" => 0,
        "pesan" => "Query gagal disiapkan",
        "error" => $konek->error
    ]);
    exit;
}

$stmt->bind_param("sssss", $judul, $kategori, $deskripsi, $fotoPath, $username);

if (!$stmt->execute()) {
    echo json_encode([
        "kode" => 0,
        "pesan" => "Gagal eksekusi",
        "error" => $stmt->error
    ]);
    exit;
}

echo json_encode([
    "kode" => 1,
    "pesan" => "Pengajuan berhasil disimpan",
    "foto" => $fotoPath
]);
