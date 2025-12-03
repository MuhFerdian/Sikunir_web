<?php

include 'utility/sesionlogin.php';
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
// session_start();

include 'koneksi.php';

if (!isset($conn) || $conn->connect_error) {
    die("Koneksi ke database gagal.");
}

// --- Tambahkan di awal, setelah koneksi ---
$arsip = $_GET['arsip'] ?? 'all';
$validArsip = ['all', 'harian', 'mingguan', 'bulanan', 'tahunan'];
if (!in_array($arsip, $validArsip)) {
    $arsip = 'all';
}

// // Inisialisasi
$whereClause = "WHERE laporan.status IN ('Selesai', 'Tolak')"; // <-- TAMBAHKAN KONDISI INI
$params = [];
$types = '';
$judulTampilan = 'Semua';
$isCustomFilter = false;

// Cek filter custom
$mulai = $_GET['mulai'] ?? '';
$akhir = $_GET['akhir'] ?? '';

if ($mulai && $akhir) {
    if (strtotime($mulai) && strtotime($akhir) && strtotime($mulai) <= strtotime($akhir)) {
        // Gabungkan kondisi filter status dan filter tanggal
        $whereClause .= " AND DATE(laporan.tanggal) BETWEEN ? AND ?";
        $params = [$mulai, $akhir];
        $types = 'ss';
        $judulTampilan = "Custom (" . date('d M Y', strtotime($mulai)) . " – " . date('d M Y', strtotime($akhir)) . ")";
        $isCustomFilter = true;
    } else {
        $mulai = $akhir = '';
    }
} 

// Jika TIDAK ada filter custom, gunakan $arsip yang sudah didefinisikan
if (!$isCustomFilter) {
    $today = date('Y-m-d');
    $firstDayOfWeek = date('Y-m-d', strtotime('monday this week'));
    $firstDayOfMonth = date('Y-m-01');
    $firstDayOfYear = date('Y-01-01');

    if ($arsip === 'harian') {
        $whereClause .= " AND DATE(laporan.tanggal) = ?";
        $params = [$today];
        $types = 's';
        $judulTampilan = 'Harian';
    } elseif ($arsip === 'mingguan') {
        $whereClause .= " AND DATE(laporan.tanggal) >= ?";
        $params = [$firstDayOfWeek];
        $types = 's';
        $judulTampilan = 'Mingguan';
    } elseif ($arsip === 'bulanan') {
        $whereClause .= " AND DATE(laporan.tanggal) >= ?";
        $params = [$firstDayOfMonth];
        $types = 's';
        $judulTampilan = 'Bulanan';
    } elseif ($arsip === 'tahunan') {
        $whereClause .= " AND DATE(laporan.tanggal) >= ?";
        $params = [$firstDayOfYear];
        $types = 's';
        $judulTampilan = 'Tahunan';
    }
    // Jika $arsip === 'all', $whereClause hanya berisi filter status.
}

// Eksekusi query
$sql = "SELECT
            laporan.id_laporan,
            pengajuan_surat.username, 
            pengajuan_surat.nama,
            pengajuan_surat.kode_surat,
            DATE(laporan.tanggal) AS tanggal,
            laporan.status,
            pengajuan_surat.no_pengajuan,
            -- Mengambil alamat dari tabel detail yang relevan
            COALESCE(
                surat_domisili.alamat, 
                surat_berkelakuan_baik.alamat,
                surat_kehilangan.alamat,
                surat_keterangan_beda_nama.alamat,
                surat_keterangan_kematian.alamat,
                surat_keterangan_usaha.alamat,
                surat_sktm.alamat_orangtua 
            ) AS alamat_lengkap
        FROM laporan
        INNER JOIN pengajuan_surat ON pengajuan_surat.id_laporan = laporan.id_laporan
        LEFT JOIN surat_domisili ON pengajuan_surat.kode_surat = 'SKD' AND pengajuan_surat.no_pengajuan = surat_domisili.no_pengajuan
        LEFT JOIN surat_berkelakuan_baik ON pengajuan_surat.kode_surat = 'SKBB' AND pengajuan_surat.no_pengajuan = surat_berkelakuan_baik.no_pengajuan
        LEFT JOIN surat_kehilangan ON pengajuan_surat.kode_surat = 'SKK' AND pengajuan_surat.no_pengajuan = surat_kehilangan.no_pengajuan
        LEFT JOIN surat_keterangan_beda_nama ON pengajuan_surat.kode_surat = 'SKBN' AND pengajuan_surat.no_pengajuan = surat_keterangan_beda_nama.no_pengajuan
        LEFT JOIN surat_keterangan_kematian ON pengajuan_surat.kode_surat = 'SKKM' AND pengajuan_surat.no_pengajuan = surat_keterangan_kematian.no_pengajuan
        LEFT JOIN surat_keterangan_usaha ON pengajuan_surat.kode_surat = 'SKU' AND pengajuan_surat.no_pengajuan = surat_keterangan_usaha.no_pengajuan
        LEFT JOIN surat_sktm ON pengajuan_surat.kode_surat = 'SKTM' AND pengajuan_surat.no_pengajuan = surat_sktm.no_pengajuan
        $whereClause
        ORDER BY laporan.tanggal DESC, laporan.id_laporan DESC";


$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Laporan</title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="css/styles.css" rel="stylesheet" />
    <link rel="icon" href="assets/img/logonganjuk.png" type="image/png" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-blue: #3629B7;
            --secondary-blue: #B36CFF;
            --success-green: #10b981;
            --warning-orange: #f59e0b;
            --danger-red: #ef4444;
            --info-cyan: #06b6d4;
            --light-bg: #f8fafc;
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        body {
            padding: 1rem 0;
            background: var(--light-bg);
            color: #1e293b;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
        }

        .page-header {
            padding: 1rem 0;
            margin: -1rem -1rem 2rem -1rem;
            border-radius: 0 0 20px 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        }

        .page-header h1 {
            font-weight: 700;
            font-size: 1.75rem;
            margin: 0;
            letter-spacing: -0.5px;
        }

        .page-header .breadcrumb {
            background: transparent;
            margin: 0.5rem 0 0 0;
            padding: 0;
        }

        .page-header .breadcrumb-item,
        .page-header .breadcrumb-item a {
            font-size: 0.875rem;
            font-weight: 500;
        }

        .header-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            background: rgba(54, 41, 183, 0.1);
            color: var(--primary-blue);
            border-radius: 12px;
            margin-right: 15px;
            font-size: 1.5rem;
        }

        .card {
            border: none;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            background: white;
            overflow: hidden;
        }

        .card-body {
            padding: 24px;
        }

        .table {
            font-size: 0.95rem;
        }

        #datatablesSimple thead th {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            border: none;
            padding: 16px 12px;
            white-space: nowrap;
        }

        #datatablesSimple tbody td {
            padding: 14px 12px;
            vertical-align: middle;
            color: #334155;
            border-color: #e2e8f0;
            font-size: 0.9rem;
        }

        #datatablesSimple tbody tr {
            transition: all 0.3s ease;
        }

        #datatablesSimple tbody tr:hover {
            background-color: #f1f5f9;
            transform: scale(1.01);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .badge {
            padding: 0.5em 0.8em;
            font-weight: 600;
            font-size: 0.75rem;
            border-radius: 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .btn {
            font-weight: 600;
            border-radius: 10px;
            padding: 10px 24px;
            transition: all 0.3s ease;
            border: none;
            font-family: 'Inter', sans-serif;
            color: white;
        }

        .btn-sm {
            padding: 6px 16px;
            font-size: 0.875rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--info-cyan) 0%, #0891b2 100%);
            color: white;
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(6, 182, 212, 0.4);
        }

        .btn-outline-primary {
            background: transparent;
            color: var(--info-cyan);
            border: 1px solid var(--info-cyan);
        }

        .btn-outline-primary:hover {
            background: rgba(6, 182, 212, 0.1);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--success-green) 0%, #059669 100%);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        }

        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 6px 12px;
        }

        .dataTable-wrapper .dataTable-container {
            border: none !important;
        }

        .dataTable-wrapper .dataTable-top,
        .dataTable-wrapper .dataTable-bottom {
            padding: 1rem 0 0 0;
            border: none;
        }

        .dataTable-input,
        .dataTable-selector {
            border-radius: 10px;
            padding: 8px 12px;
            border: 1px solid #e2e8f0;
        }

        .empty-state {
            padding: 3rem;
            text-align: center;
            color: #64748b;
        }

        .empty-state i {
            font-size: 3rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .container-fluid.px-5 {
                padding-left: 1rem !important;
                padding-right: 1rem !important;
            }
        }
    </style>
</head>

<body class="sb-nav-fixed">
    <?php include('navbar/upbar.php'); ?>
    <div id="layoutSidenav">
        <div id="layoutSidenav_nav">
            <?php include("navbar/lefbar.php"); ?>
        </div>

        <div id="layoutSidenav_content">
            <main>
                <div class="container-fluid px-5" style="padding-top: 24px; padding-bottom: 40px;">

                    <div class="page-header">
                        <div class="container-fluid px-4">
                            <div class="d-flex align-items-center">
                                <div class="header-icon">
                                    <i class="fas fa-file-archive"></i>
                                </div>
                                <div>
                                    <h1>Laporan <?= htmlspecialchars($judulTampilan) ?></h1>
                                    <ol class="breadcrumb mb-0">
                                        <li class="breadcrumb-item"><a href="dashboard.php"><i class="fas fa-home me-1"></i>Dashboard</a></li>
                                        <li class="breadcrumb-item active">Laporan</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Arsip -->
                    <div class="mb-4 d-flex flex-wrap gap-2">
                        <a href="?arsip=all" class="btn <?= ($arsip === 'all') ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm">Semua</a>
                        <a href="?arsip=harian" class="btn <?= ($arsip === 'harian') ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm">Harian</a>
                        <a href="?arsip=mingguan" class="btn <?= ($arsip === 'mingguan') ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm">Mingguan</a>
                        <a href="?arsip=bulanan" class="btn <?= ($arsip === 'bulanan') ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm">Bulanan</a>
                        <a href="?arsip=tahunan" class="btn <?= ($arsip === 'tahunan') ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm">Tahunan</a>
                    </div>
                    
                    <!-- Filter Tanggal Custom -->
                    <form id="filterTanggalForm" method="GET" class="mb-4">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label for="tanggal_mulai" class="form-label fw-semibold">Tanggal Mulai</label>
                                <input type="date" class="form-control form-control-sm" id="tanggal_mulai" name="mulai"
                                    value="<?= htmlspecialchars($_GET['mulai'] ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="tanggal_akhir" class="form-label fw-semibold">Tanggal Akhir</label>
                                <input type="date" class="form-control form-control-sm" id="tanggal_akhir" name="akhir"
                                    value="<?= htmlspecialchars($_GET['akhir'] ?? '') ?>">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary btn-sm w-100">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                            </div>
                            
                            <div class="col-md-2">
                                <button type="button" id="resetFilter" class="btn btn-outline-secondary btn-sm w-100">
                                    <i class="fas fa-redo me-1"></i> Reset
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="datatablesSimple" class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Username</th>
                                            <th>Nama</th>
                                            <th>Alamat</th>
                                            <th>Jenis Surat</th>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result && $result->num_rows > 0): ?>
                                            <?php while ($r = $result->fetch_assoc()): ?>
                                                <?php
                                                $statusDisplay = htmlspecialchars($r['status'] ?? 'N/A');
                                                $statusColor = match ($statusDisplay) {
                                                    'Masuk', 'Proses' => 'primary',
                                                    'Selesai' => 'success',
                                                    'Tolak' => 'danger',
                                                    default => 'secondary'
                                                };
                                                ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($r['id_laporan']) ?></strong></td>
                                                    <td><?= htmlspecialchars($r['username']) ?></td>
                                                    <td><?= htmlspecialchars($r['nama']) ?></td>
                                                    <td><?= htmlspecialchars($r['alamat_lengkap'] ?? 'N/A') ?></td>
                                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($r['kode_surat']) ?></span></td>
                                                    <td><i class="fas fa-calendar-alt me-1 text-muted"></i><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
                                                    <td><span class="badge bg-<?= $statusColor ?>"><?= $statusDisplay ?></span></td>
                                                    <td class="text-center">
                                                      <a class="btn btn-primary btn-sm"
                                                         href="cetak/cek_surat.php?no_pengajuan=<?= urlencode($r['no_pengajuan']) ?>&kode_surat=<?= urlencode($r['kode_surat']) ?>"
                                                         target="_blank"
                                                         rel="noopener noreferrer">
                                                        <i class="fas fa-eye me-1"></i> Detail
                                                      </a>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-4">
                                                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                    <p>Tidak ada data laporan ditemukan.</p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-start mb-4">
                        <a href="export_excel.php?arsip=<?= htmlspecialchars($arsip) ?>&mulai=<?= htmlspecialchars($_GET['mulai'] ?? '') ?>&akhir=<?= htmlspecialchars($_GET['akhir'] ?? '') ?>" 
                           class="btn btn-success" target="_blank">
                            <i class="fas fa-file-excel me-1"></i> Export Semua ke Excel
                        </a>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="js/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js" crossorigin="anonymous"></script>

    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const form = document.getElementById('filterTanggalForm');
        const mulaiInput = document.getElementById('tanggal_mulai');
        const akhirInput = document.getElementById('tanggal_akhir');
        const resetBtn = document.getElementById('resetFilter');
    
        // Fungsi: Simpan filter ke sessionStorage
        function simpanFilter() {
            sessionStorage.setItem('filter_laporan_mulai', mulaiInput.value);
            sessionStorage.setItem('filter_laporan_akhir', akhirInput.value);
        }
    
        // Fungsi: Muat filter dari sessionStorage
        function muatFilter() {
            const savedMulai = sessionStorage.getItem('filter_laporan_mulai');
            const savedAkhir = sessionStorage.getItem('filter_laporan_akhir');
            if (savedMulai) mulaiInput.value = savedMulai;
            if (savedAkhir) akhirInput.value = savedAkhir;
        }
    
        // Fungsi: Reset filter (hapus sessionStorage & kosongkan input)
        function resetFilter() {
            sessionStorage.removeItem('filter_laporan_mulai');
            sessionStorage.removeItem('filter_laporan_akhir');
            mulaiInput.value = '';
            akhirInput.value = '';
            
            // Arahkan ke halaman tanpa parameter
            window.location.href = 'laporan.php';
        }
    
        // Muat filter saat halaman dimuat
        muatFilter();
    
        // Simpan filter saat form disubmit
        if (form) {
            form.addEventListener('submit', function (e) {
                // Validasi minimal tanggal mulai diisi (opsional)
                if (mulaiInput.value || akhirInput.value) {
                    if (!mulaiInput.value) {
                        alert('Silakan isi Tanggal Mulai.');
                        e.preventDefault();
                        return;
                    }
                    if (!akhirInput.value) {
                        alert('Silakan isi Tanggal Akhir.');
                        e.preventDefault();
                        return;
                    }
                    if (mulaiInput.value > akhirInput.value) {
                        alert('Tanggal Mulai tidak boleh lebih besar dari Tanggal Akhir.');
                        e.preventDefault();
                        return;
                    }
                }
                // Jika lolos validasi, simpan & lanjutkan submit
                simpanFilter();
            });
        }
    
        // Handle klik reset
        if (resetBtn) {
            resetBtn.addEventListener('click', resetFilter);
        }
    
        // Opsional: Simpan otomatis saat input berubah (tanpa submit)
        // mulaiInput.addEventListener('change', simpanFilter);
        // akhirInput.addEventListener('change', simpanFilter);
    });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const table = document.getElementById("datatablesSimple");
            if (table) {
                new simpleDatatables.DataTable(table);
            }
        });
    </script>
</body>

</html>