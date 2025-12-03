<?php
session_start(); // Pastikan session aktif
include("koneksi.php");

// Fungsi untuk mendeteksi karakter ilegal (termasuk emoji)
function mengandungKarakterIlegal($teks) {
    return !preg_match('/^[A-Za-z\s.,?!;:()\'"\-\–]+$/u', $teks);
}

// Fungsi untuk menampilkan contoh karakter ilegal
function contohKarakterIlegal($teks) {
    preg_match_all('/[^A-Za-z\s.,?!;:()\'"\-\–]/u', $teks, $matches);
    if (!empty($matches[0])) {
        return htmlspecialchars(implode('', array_unique(array_slice($matches[0], 0, 5))));
    }
    return '';
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = trim($_POST['id'] ?? '');
    $judul = trim($_POST['judul'] ?? '');
    $tanggal = trim($_POST['tanggal'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    // --- Validasi ID ---
    if (empty($id) || !is_numeric($id)) {
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>ID tidak valid.',
            'type' => 'danger'
        ];
        header("Location: kabardesa.php");
        exit();
    }

    // --- Validasi Field Wajib ---
    if (empty($judul) || empty($tanggal) || empty($deskripsi)) {
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Semua field wajib diisi.',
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
        $contoh = contohKarakterIlegal($judul);
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Judul mengandung karakter tidak diizinkan: "' . $contoh . '". Hanya huruf, spasi, dan tanda baca dasar yang diperbolehkan.',
            'type' => 'danger'
        ];
        header("Location: kabardesa.php");
        exit();
    }

    // --- Validasi Deskripsi ---
    if (mengandungKarakterIlegal($deskripsi)) {
        $contoh = contohKarakterIlegal($deskripsi);
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Deskripsi mengandung karakter tidak diizinkan: "' . $contoh . '". Hanya huruf, spasi, dan tanda baca dasar yang diperbolehkan.',
            'type' => 'danger'
        ];
        header("Location: kabardesa.php");
        exit();
    }

    try {
        // Ambil data gambar lama
        $stmt = $conn->prepare("SELECT gambar FROM informasi_desa WHERE id_informasi_desa = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        if (!$row) {
            $_SESSION['notification'] = [
                'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Data tidak ditemukan.',
                'type' => 'danger'
            ];
            header("Location: kabardesa.php");
            exit();
        }

        $gambar = $row['gambar']; // Nilai awal: gambar lama

        // --- Jika ada gambar baru diupload ---
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['gambar']['name'];
            $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (in_array($filetype, $allowed)) {
                // Buat nama unik
                $newname = 'kabar_' . uniqid() . '.' . $filetype;
                $upload_path = 'uploads/' . $newname;

                // Pastikan folder ada
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0755, true);
                }

                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                    // Hapus gambar lama jika ada
                    if ($gambar && file_exists('uploads/' . $gambar)) {
                        unlink('uploads/' . $gambar);
                    }
                    $gambar = $newname; // Gunakan gambar baru
                } else {
                    $_SESSION['notification'] = [
                        'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Gagal mengunggah gambar baru.',
                        'type' => 'danger'
                    ];
                    header("Location: kabardesa.php");
                    exit();
                }
            } else {
                $_SESSION['notification'] = [
                    'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Jenis file tidak diizinkan. Gunakan JPG, JPEG, PNG, atau GIF.',
                    'type' => 'danger'
                ];
                header("Location: kabardesa.php");
                exit();
            }
        }

        // --- Update data ke database ---
        $stmt = $conn->prepare("UPDATE informasi_desa SET judul = ?, tanggal = ?, deskripsi = ?, gambar = ? WHERE id_informasi_desa = ?");
        $stmt->bind_param("ssssi", $judul, $tanggal, $deskripsi, $gambar, $id);

        if ($stmt->execute()) {
            $_SESSION['notification'] = [
                'message' => '<i class="fas fa-edit me-2"></i>Informasi desa berhasil diperbarui.',
                'type' => 'primary'
            ];
            header("Location: kabardesa.php?status=updated");
        } else {
            throw new Exception("Gagal memperbarui data di database.");
        }

    } catch (Exception $e) {
        $_SESSION['notification'] = [
            'message' => '<i class="fas fa-exclamation-triangle me-2"></i>Error: ' . htmlspecialchars($e->getMessage()),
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