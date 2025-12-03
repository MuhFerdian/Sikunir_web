<?php
require("Koneksi.php");
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["kode"=>0, "pesan"=>"Method not allowed"]);
    exit;
}

// Ambil input
$username      = $_POST['username'] ?? '';
$nama          = $_POST['nama'] ?? '';
$email         = $_POST['email'] ?? '';
$password      = $_POST['password'] ?? '';
$base64_image  = $_POST['profile_image_base64'] ?? '';

if (empty($username)) {
    echo json_encode(["kode"=>0,"pesan"=>"Username diperlukan"]);
    exit;
}

// Folder upload
$root_path = __DIR__ . "/upload_profil/";    
$base_url  = "https://sikunir.pbltifnganjuk.com/DatabaseMobile/upload_profil/";

if (!is_dir($root_path)) mkdir($root_path, 0777, true);

// Ambil foto lama
$stmt_old = $konek->prepare("SELECT profile_image FROM akun_user WHERE username=?");
$stmt_old->bind_param("s",$username);
$stmt_old->execute();
$old = $stmt_old->get_result()->fetch_assoc();
$old_file = $old['profile_image'] ?? null;
$stmt_old->close();

// Proses Base64
$new_image_name = null;

if (!empty($base64_image) && strlen($base64_image) > 100) {

    if (strpos($base64_image, "base64,") !== false) {
        $base64_image = explode("base64,", $base64_image)[1];
    }

    $image_data = base64_decode($base64_image);

    if ($image_data === false) {
        echo json_encode(["kode"=>0,"pesan"=>"Base64 tidak valid"]);
        exit;
    }

    $new_image_name = $username . "_" . time() . ".jpg";

    if (!file_put_contents($root_path . $new_image_name, $image_data)) {
        echo json_encode(["kode"=>0,"pesan"=>"Gagal menyimpan gambar"]);
        exit;
    }

    // Hapus foto lama
    if ($old_file && file_exists($root_path . $old_file)) {
        unlink($root_path . $old_file);
    }
}

// Update dinamis
$fields = []; 
$params = []; 
$types = "";

// Nama
if ($nama !== "") {
    $fields[] = "nama=?";
    $params[] = $nama;
    $types .= "s";
}

// Email
if ($email !== "") {
    $fields[] = "email=?";
    $params[] = $email;
    $types .= "s";
}

// Foto profil
if (!empty($new_image_name)) {
    $fields[] = "profile_image=?";
    $params[] = $new_image_name;
    $types .= "s";
}

// Password pakai MD5 agar sesuai login.php
if (!empty($password)) {
    $hashed = md5($password);
    $fields[] = "password=?";
    $params[] = $hashed;
    $types .= "s";
}

if (empty($fields)) {
    echo json_encode(["kode"=>1,"pesan"=>"Tidak ada yang diubah"]);
    exit;
}

// WHERE username
$params[] = $username;
$types .= "s";

$sql = "UPDATE akun_user SET ".implode(", ", $fields)." WHERE username=?";
$stmt = $konek->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$stmt->close();

// Ambil data terbaru
$stmt2 = $konek->prepare("SELECT username, nama, email, profile_image FROM akun_user WHERE username=?");
$stmt2->bind_param("s",$username);
$stmt2->execute();
$data = $stmt2->get_result()->fetch_assoc();
$stmt2->close();

$data["url_gambar_profil"] = $data["profile_image"] 
    ? $base_url . rawurlencode($data["profile_image"]) 
    : "";

echo json_encode([
    "kode"=>1,
    "pesan"=>"Berhasil update",
    "data"=>$data
]);
?>
