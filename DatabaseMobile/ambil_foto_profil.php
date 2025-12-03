<?php
require("Koneksi.php");
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode([
        "kode" => 0,
        "pesan" => "Method not allowed"
    ]);
    exit;
}

$username = isset($_GET['username']) ? trim($_GET['username']) : '';

if (empty($username)) {
    echo json_encode([
        "kode" => 0,
        "pesan" => "Username diperlukan"
    ]);
    exit;
}

$base_url = "https://sikunir.pbltifnganjuk.com/DatabaseMobile/upload_profil/";

// ambil data user
$stmt = $konek->prepare(
    "SELECT username, nama, email, profile_image 
     FROM akun_user 
     WHERE username = ?"
);
$stmt->bind_param("s", $username);
$stmt->execute();
$res = $stmt->get_result();
$data = $res->fetch_assoc();
$stmt->close();

if ($data) {

    // jika profile_image tidak kosong, buat URL-nya
    $url = "";
    if (!empty($data["profile_image"])) {
        $url = $base_url . rawurlencode($data["profile_image"]);
    }

    echo json_encode([
        "kode" => 1,
        "username" => $data["username"],
        "nama" => $data["nama"],
        "email" => $data["email"],
        "profile_image" => $data["profile_image"],   // hanya nama file
        "url_gambar_profil" => $url                 // url lengkap untuk gambar
    ]);

} else {
    echo json_encode([
        "kode" => 0,
        "pesan" => "User tidak ditemukan"
    ]);
}

$konek->close();
?>
