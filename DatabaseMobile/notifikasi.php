<?php
require('Koneksi.php');

$username = $_POST['username'];

$sql = "SELECT 
            pengajuan_surat.id_pengajuan_surat AS id,
            pengajuan_surat.no_pengajuan AS judul,
            pengajuan_surat.kode_surat AS jenis,
            laporan.tanggal,
            laporan.status,
            laporan.alasan
        FROM pengajuan_surat
        JOIN laporan 
            ON pengajuan_surat.id_laporan = laporan.id_laporan
        WHERE pengajuan_surat.username = '$username'

        UNION ALL

        SELECT
            pengajuan_aspirasi.id_pengajuan_aspirasi AS id,
            pengajuan_aspirasi.judul AS judul,
            pengajuan_aspirasi.kategori AS jenis,
            pengajuan_aspirasi.tanggal AS tanggal,
            pengajuan_aspirasi.status AS status,
            '' AS alasan
        FROM pengajuan_aspirasi
        WHERE pengajuan_aspirasi.username = '$username'
        
        ORDER BY tanggal DESC";

$result = $konek->query($sql);

$response = array();

if ($result->num_rows > 0) {
    $response['kode'] = 1;
    $response['pesan'] = "Data Tersedia";
    $response['data'] = array();

    while ($row = $result->fetch_assoc()) {
        $data = array(
            "id" => $row['id'],
            "judul" => $row['judul'],
            "jenis" => $row['jenis'],
            "tanggal" => $row['tanggal'],
            "status" => $row['status'],
            "alasan" => $row['alasan']
        );

        array_push($response['data'], $data);
    }

} else {
    $response['kode'] = 0;
    $response['pesan'] = "Data Tidak Tersedia";
}

header('Content-Type: application/json');
echo json_encode($response);
$konek->close();
?>
