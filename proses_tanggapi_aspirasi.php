<?php
header("Content-Type: application/json");
include 'utility/sesionlogin.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id_pengajuan_aspirasi'] ?? '';
    $tanggapan = $_POST['tanggapan'] ?? '';

    // Validasi kelengkapan data
    if (empty($id) || empty($tanggapan)) {
        echo json_encode(["kode" => 0, "pesan" => "Data tidak lengkap"]);
        exit;
    }

    // 🔹 Update tanggapan aspirasi
    // Menggunakan prepared statement untuk keamanan
    $update = $conn->prepare("UPDATE pengajuan_aspirasi SET tanggapan=?, status='Ditanggapi' WHERE id_pengajuan_aspirasi=?");
    $update->bind_param("si", $tanggapan, $id);

    if ($update->execute()) {
        // Jika update berhasil, berikan respons sukses
        echo json_encode([
            "kode" => 1,
            "pesan" => "Tanggapan berhasil disimpan"
        ]);
    } else {
        // Jika update gagal, berikan respons error
        echo json_encode([
            "kode" => 0,
            "pesan" => "Gagal menyimpan tanggapan",
            "error_mysql" => $update->error
        ]);
    }
}
?>