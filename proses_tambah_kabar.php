<?php
session_start();
include("koneksi.php");

// Fungsi untuk mendeteksi karakter ilegal (termasuk emoji)
function mengandungKarakterIlegal($teks) {
    return !preg_match('/^[A-Za-z\s.,?!;:()\'"\-\–]+$/u', $teks);
}

function cariKarakterIlegal($teks) {
    preg_match_all('/[^A-Za-z\s.,?!;:()\'"\-\–]/u', $teks, $matches);
    if (!empty($matches[0])) {
        $unik = array_unique($matches[0]);
        return implode('', array_slice($unik, 0, 5));
    }
    return '';
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $judul = trim($_POST['judul'] ?? '');
    $tanggal = trim($_POST['tanggal'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    // --- Validasi Wajib Isi (termasuk gambar) ---
    if (empty($judul) || empty($tanggal) || empty($deskripsi)) {
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Semua field, termasuk gambar, wajib diisi.',
            'type' => 'danger'
        ];
        header("Location: kabardesa.php");
        exit();
    }

    // --- Validasi Tanggal ---
    if (!strtotime($tanggal)) {
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Format tanggal tidak valid.',
            'type' => 'danger'
        ];
        header("Location: kabardesa.php");
        exit();
    }

    // --- Validasi Judul ---
    if (mengandungKarakterIlegal($judul)) {
        $ilegal = cariKarakterIlegal($judul);
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Judul mengandung karakter tidak diizinkan: "' . htmlspecialchars($ilegal) . '". Hanya huruf, spasi, dan tanda baca dasar yang diperbolehkan.',
            'type' => 'danger'
        ];
        header("Location: kabardesa.php");
        exit();
    }

    // --- Validasi Deskripsi ---
    if (mengandungKarakterIlegal($deskripsi)) {
        $ilegal = cariKarakterIlegal($deskripsi);
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Deskripsi mengandung karakter tidak diizinkan: "' . htmlspecialchars($ilegal) . '". Hanya huruf, spasi, dan tanda baca dasar yang diperbolehkan.',
            'type' => 'danger'
        ];
        header("Location: kabardesa.php");
        exit();
    }

    // --- WAJIB: Validasi Upload Gambar ---
    if (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Gambar wajib diunggah. Pastikan file gambar dipilih.',
            'type' => 'danger'
        ];
        header("Location: kabardesa.php");
        exit();
    }

    // --- Validasi Jenis File Gambar ---
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $filename = $_FILES['gambar']['name'];
    $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($filetype, $allowed)) {
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Jenis file tidak diizinkan. Gunakan hanya: JPG, JPEG, PNG, atau GIF.',
            'type' => 'danger'
        ];
        header("Location: kabardesa.php");
        exit();
    }

    // --- Proses Upload Gambar ---
    $newname = 'kabar_' . uniqid() . '.' . $filetype;
    $upload_path = 'uploads/' . $newname;

    if (!is_dir('uploads')) {
        mkdir('uploads', 0755, true);
    }

    if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Gagal mengunggah gambar. Pastikan folder uploads dapat ditulis.',
            'type' => 'danger'
        ];
        header("Location: kabardesa.php");
        exit();
    }

    $gambar = $newname;

    // --- Simpan ke Database ---
    try {
        $sql = "INSERT INTO informasi_desa (judul, tanggal, deskripsi, gambar) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $judul, $tanggal, $deskripsi, $gambar);

        if ($stmt->execute()) {
            $_SESSION['notification'] = [
                'message' => '<i class="fas fa-check-circle me-2"></i>Informasi desa berhasil ditambahkan.',
                'type' => 'success'
            ];
            header("Location: kabardesa.php?status=success");
        } else {
            throw new Exception("Gagal menyimpan data ke database.");
        }
    } catch (Exception $e) {
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Error sistem: ' . htmlspecialchars($e->getMessage()),
            'type' => 'danger'
        ];
        header("Location: kabardesa.php");
    }
    exit();
} else {
    header("Location: kabardesa.php");
    exit();
}
?>