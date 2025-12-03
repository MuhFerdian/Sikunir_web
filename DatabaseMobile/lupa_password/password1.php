<?php
header('Content-Type: application/json');
require("../Koneksi.php");
require ("../sender/phpmailer.php");
require '../vendor/autoload.php'; 

// NORMALISASI INPUT
$username = isset($_POST['username']) ? trim($_POST['username']) : "";

if ($username == "") {
    echo json_encode(["kode" => 0, "pesan" => "Username kosong"]);
    exit;
}

$kode_otp = mt_rand(100000, 999999);

$perintah = "SELECT * FROM akun_user WHERE TRIM(username) = '$username'";
$eksekusi = mysqli_query($konek, $perintah);
$cek = mysqli_num_rows($eksekusi);

$response = array();

if ($cek > 0) {
    $data = mysqli_fetch_assoc($eksekusi);
    $email = $data['email'];

    $update = "UPDATE akun_user SET kode_otp = '$kode_otp' WHERE username = '$username'";
    mysqli_query($konek, $update);

    $mail = new EmailSender();
    $mail->sendEmail($email, "Lupa Password", $kode_otp);

    $response["kode"] = 1;
    $response["pesan"] = "OTP berhasil dikirim";

} else {
    $response["kode"] = 0;
    $response["pesan"] = "Username tidak ada";
}

echo json_encode($response);
?>