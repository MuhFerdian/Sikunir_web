<?php
require('Koneksi.php');

$username = $_POST['username'];

$sql = "
    (
        SELECT 
            pengajuan_surat.no_pengajuan AS judul,
            laporan.status AS status,
            laporan.alasan AS alasan,
            DATE(laporan.tanggal) AS tanggal,
            TIME(laporan.tanggal) AS jam,
            'surat' AS jenis
        FROM pengajuan_surat
        JOIN laporan ON pengajuan_surat.id_laporan = laporan.id_laporan
        WHERE pengajuan_surat.username = '$username'
          AND (laporan.status = 'Tolak' OR laporan.status = 'Selesai')
        ORDER BY laporan.tanggal DESC
        LIMIT 1
    )
    UNION ALL
    (
        SELECT
            pengajuan_aspirasi.judul AS judul,
            pengajuan_aspirasi.status AS status,
            '' AS alasan,
            DATE(pengajuan_aspirasi.tanggal) AS tanggal,
            TIME(pengajuan_aspirasi.tanggal) AS jam,
            'aspirasi' AS jenis
        FROM pengajuan_aspirasi
        WHERE pengajuan_aspirasi.username = '$username'
          AND (pengajuan_aspirasi.status = 'ditolak' OR pengajuan_aspirasi.status = 'selesai')
        ORDER BY pengajuan_aspirasi.tanggal DESC
        LIMIT 1
    )
    ORDER BY tanggal DESC, jam DESC
    LIMIT 1
";

$result = $konek->query($sql);
$response = array();

if ($result->num_rows > 0) {
    $row = $result->fetch_object();

    $response['kode'] = 1;
    $response['judul'] = $row->judul;
    $response['status'] = $row->status;
    $response['alasan'] = $row->alasan;
    $response['tanggal'] = $row->tanggal;
    $response['jam'] = $row->jam;
    $response['jenis'] = $row->jenis;
    $response['pesan'] = "Data Tersedia";

} else {
    $response['kode'] = 0;
    $response['pesan'] = "Data Tidak Tersedia";
}

header('Content-Type: application/json');
echo json_encode($response);
$konek->close();
?>
