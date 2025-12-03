<?php
include 'utility/sesionlogin.php';
// Pastikan koneksi tersedia
if (!isset($conn)) {
    include 'koneksi.php';
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID tidak valid.');
}

$id = (int) $_GET['id'];

$query = "DELETE FROM pengajuan_aspirasi WHERE id_pengajuan_aspirasi = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    header("Location: " . $_SERVER['HTTP_REFERER'] . "?status=hapus_sukses");
} else {
    die("Gagal menghapus data.");
}
?>