<?php
// Validasi minimal: pastikan $surat dan $pejabat_ttd tersedia
if (!isset($surat) || !is_array($surat)) {
    die("Error: Data surat tidak valid.");
}
if (!isset($pejabat_ttd) || !is_array($pejabat_ttd)) {
    die("Error: Data pejabat tidak tersedia.");
}



// Data bantuan untuk logika tampilan
$with_ttl_alamat        = ['SKBB', 'SKBN', 'SKK', 'SKKM', 'SKD', 'SKU'];
$with_jenis_kelamin     = ['SKK', 'SKKM', 'SKD', 'SKKM']; // SKKM butuh JK/Agama (berdasarkan template)
$with_pekerjaan         = ['SKBN', 'SKD', 'SKKM']; // SKKM butuh Pekerjaan (berdasarkan template)
$with_agama             = ['SKBB', 'SKK', 'SKKM', 'SKD', 'SKKM'];

// Cek surat yang WAJIB memiliki NIK di kolom detail (SKBB, SKBN, SKD)
$requires_nik = ['SKBB', 'SKBN', 'SKD', 'SKTM']; // NIK ada di hampir semua template Anda.

// Tanggal cetak dalam format Indonesia
function formatTanggalIndo($date)
{
    $bulan = [
        '01' => 'Januari',
        '02' => 'Februari',
        '03' => 'Maret',
        '04' => 'April',
        '05' => 'Mei',
        '06' => 'Juni',
        '07' => 'Juli',
        '08' => 'Agustus',
        '09' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Desember'
    ];
    $parts = explode('-', date('Y-m-d', strtotime($date ?? 'now')));
    return (int)$parts[2] . ' ' . $bulan[$parts[1]] . ' ' . $parts[0];
}

$tanggal_cetak_indo = formatTanggalIndo(date('Y-m-d'));
$kode_surat = htmlspecialchars($kode_surat ?? ''); // dari URL
$judul_surat = htmlspecialchars($judul_surat ?? 'SURAT KETERANGAN'); // dari $validTables
$use_barcode = $use_barcode ?? 'yes'; // Default menggunakan barcode


// Helper untuk teks panjang
function safeNl2br($text)
{
    return nl2br(htmlspecialchars((string)$text));
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Surat <?= $judul_surat ?> (<?= $kode_surat ?>)</title>
    
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            margin: 0;
            padding: 50px;
        }

        .container {
            width: 800px;
            margin: auto;
        }

        .header-kop {
            display: flex;
            align-items: center;
            border-bottom: 3px solid black;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .header-logo {
            width: 15%;
            text-align: left;
        }

        .header-text {
            width: 85%;
            text-align: center;
            line-height: 1.1;
        }

        .kop-title {
            font-weight: bold;
            margin: 0;
        }

        .kop-text-1 {
            font-size: 16pt;
        }

        .kop-text-2 {
            font-size: 20pt;
        }

        .kop-alamat {
            font-size: 10pt;
            margin-top: 5px;
        }

        .content {
            margin-top: 20px;
        }

        .center {
            text-align: center;
        }

        .underline {
            text-decoration: underline;
        }

        .indented {
            /* Disesuaikan agar mirip format docx, menggunakan margin kiri */
            padding-left: 50px; 
            text-align: justify;
            text-indent: -50px;
            margin-left: 0;
        }
        
        /* Modifikasi untuk baris pembuka */
        .opening-line {
            padding-left: 0; 
            text-indent: 0;
            margin-left: 0;
        }
        
        .opening-line:first-child {
            padding-left: 50px; 
            text-indent: 50px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            margin-top: 5px;
            /* Tambahkan margin agar terpisah dari paragraf */
            margin-left: 50px; 
        }

        td {
            padding: 5px 0;
            vertical-align: top;
        }

        .td-label {
            width: 200px;
            /* Tambahkan spasi di depan untuk penyesuaian visual */
            padding-left: 5px; 
            white-space: nowrap;
        }

        .ttd-box {
            width: 50%;
            float: right;
            text-align: center;
            margin-top: 50px;
        }

        @media print {
            .no-print {
                display: none;
            }

            .container {
                width: 19cm;
                margin: 0 auto;
            }

            body {
                padding: 0.5cm;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <div class="header-kop">
            <div class="header-logo">
                <img src="../assets/img/logonganjuk_hd.png" alt="Logo Nganjuk" style="width: 100px; height: auto;">
            </div>
            <div class="header-text">
                <p class="kop-title kop-text-1">PEMERINTAH KABUPATEN NGANJUK</p>
                <p class="kop-title kop-text-1">KECAMATAN NGETOS</p>
                <p class="kop-title kop-text-2">DESA KUNCIR</p>
                <p class="kop-alamat">Jalan Panglima Sudirman no 25 Desa Kuncir, Kode POS 64474</p>
            </div>
        </div>

        <div class="center">
            <p class="underline" style="font-weight: bold; font-size: 14pt; margin-bottom: 5px;">
                <?= strtoupper($judul_surat); ?>
            </p>
            <p style="margin-top: 0;">
                Nomor: .......................................
            </p>
        </div>

        <div class="content">
            <p class="indented">
                Yang bertanda tangan di bawah ini <?= htmlspecialchars($pejabat_ttd['jabatan'] ?? 'Pejabat Desa') ?>, Kecamatan Ngetos, Kabupaten Nganjuk. Menerangkan bahwa :
            </p>

            <table>
                <?php if ($kode_surat === 'SKTM'): // BLOK 1: SKTM - Cetak data Orangtua/Wali di tabel utama (TETAP SAMA) ?>
                    <tr>
                        <td class="td-label">Nama Orangtua/Wali</td>
                        <td>: <?= htmlspecialchars($surat['nama_orangtua'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td class="td-label">NIK</td>
                        <td>: <?= htmlspecialchars($surat['nik_orangtua'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td class="td-label">Tempat Tanggal Lahir</td>
                        <td>: <?= htmlspecialchars($surat['tempat_tanggal_lahir_orangtua'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td class="td-label">Pekerjaan</td>
                        <td>: <?= htmlspecialchars($surat['pekerjaan_orangtua'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td class="td-label">Alamat</td>
                        <td>: <?= safeNl2br($surat['alamat_orangtua'] ?? '-'); ?></td>
                    </tr>
                
                <?php elseif ($kode_surat === 'SKBN'): // BLOK 2: Surat Lain (SKBB, SKBN, SKD, SKK, SKKM, SKU) ?>
                    <tr>
                        <td class="td-label">Nama</td>
                        <td>: <?= htmlspecialchars($surat['nama'] ?? '-'); ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td class="td-label">Nama Lengkap</td>
                        <td>: <?= htmlspecialchars($surat['nama_pemohon'] ?? $surat['nama'] ?? '-'); ?></td>
                    </tr>
                <?php endif; ?>
                    <?php if (in_array($kode_surat, $requires_nik) && !empty($surat['nik'])): ?>
                        <tr>
                            <td class="td-label">NIK</td>
                            <td>: <?= htmlspecialchars($surat['nik'] ?? '-'); ?></td>
                        </tr>
                    <?php endif; ?>
                    
                    <?php if (in_array($kode_surat, $with_ttl_alamat)): ?>
                        <tr>
                            <td class="td-label">Tempat Tanggal Lahir</td>
                            <td>: <?= htmlspecialchars($surat['tempat_tanggal_lahir'] ?? '-'); ?></td>
                        </tr>
                    <?php endif; ?>
                    
                    <?php if (in_array($kode_surat, $with_jenis_kelamin)): ?>
                        <tr>
                            <td class="td-label">Jenis Kelamin</td>
                            <td>: <?= htmlspecialchars($surat['jenis_kelamin'] ?? '-'); ?></td>
                        </tr>
                    <?php endif; ?>
                    
                    <?php if (in_array($kode_surat, $with_agama)): ?>
                        <tr>
                            <td class="td-label">Agama</td>
                            <td>: <?= htmlspecialchars($surat['agama'] ?? '-'); ?></td>
                        </tr>
                    <?php endif; ?>
                    
                    <?php if (in_array($kode_surat, $with_pekerjaan)): ?>
                        <tr>
                            <td class="td-label">Pekerjaan</td>
                            <td>: <?= htmlspecialchars($surat['pekerjaan'] ?? '-'); ?></td>
                        </tr>
                    <?php endif; ?>

                    <?php if ($kode_surat === 'SKBB'): ?>
                        <tr>
                            <td class="td-label">Pendidikan</td>
                            <td>: <?= htmlspecialchars($surat['pendidikan'] ?? '-'); ?></td>
                        </tr>
                    <?php endif; ?>

                    <?php if ($kode_surat === 'SKD'): ?>
                        <tr>
                            <td class="td-label">Status Perkawinan</td>
                            <td>: <?= htmlspecialchars($surat['status_perkawinan'] ?? '-'); ?></td>
                        </tr>
                    <?php endif; ?>

                    <?php if (in_array($kode_surat, $with_ttl_alamat) || $kode_surat === 'SKK'): 
                        $alamat_label = 'Alamat lengkap';
                    ?>
                        <tr>
                            <td class="td-label"><?= $alamat_label ?></td>
                            <td>: <?= safeNl2br($surat['alamat'] ?? '-'); ?></td>
                        </tr>
                    <?php endif; ?>
            </table>
            

            <?php if ($kode_surat === 'SKBB'): // Surat Berkelakuan Baik 
            ?>
                <p class="indented">
                    Adalah penduduk Desa Kuncir, Kecamatan Ngetos, Kabupaten Nganjuk. Berkelakuan baik dan tidak pernah terlibat perkara polisi. Surat keterangan ini diberikan untuk keperluan 
                    <span style="font-weight: bold; text-decoration: underline;">
                        <?= htmlspecialchars($surat['keperluan'] ?? 'Nihil'); ?>.
                    </span>
                </p>

            <?php elseif ($kode_surat === 'SKD'): // Surat Domisili 
            ?>
                <p class="indented">
                    Dengan ini menerangkan bahwa yang bersangkutan saat ini berdomisili di <?= safeNl2br($surat['alamat'] ?? '-'); ?>.
                    Surat keterangan ini dibuat untuk keperluan 
                    <span style="font-weight: bold; text-decoration: underline;">
                        <?= htmlspecialchars($surat['keterangan'] ?? '-'); ?>.
                    </span>
                </p>
                
            <?php elseif ($kode_surat === 'SKBN'): // Surat Keterangan Beda Nama 
            ?>
                <p class="opening-line">
                    Sedangkan yang tercantum dalam dokumen lain:
                </p>
                <table>
                    <tr>
                        <td class="td-label">Nama</td>
                        <td>: <?= htmlspecialchars($surat['nama_baru'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td class="td-label">NIK</td>
                        <td>: <?= htmlspecialchars($surat['nik'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td class="td-label">Tempat Tanggal Lahir</td>
                        <td>: <?= htmlspecialchars($surat['tempat_tanggal_lahir'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td class="td-label">Pekerjaan</td>
                        <td>: <?= htmlspecialchars($surat['pekerjaan'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td class="td-label">Alamat</td>
                        <td>: <?= safeNl2br($surat['alamat'] ?? '-'); ?></td>
                    </tr>
                </table>
                <p class="indented">
                    Keterangan : Kedua nama yang tercantum di atas adalah benar-benar satu orang yang sama. Surat ini dibuat untuk keperluan 
                    <span style="font-weight: bold; text-decoration: underline;">
                        <?= safeNl2br($surat['keterangan'] ?? 'Nihil'); ?>.
                    </span>
                </p>
                
            <?php elseif ($kode_surat === 'SKK'): // Surat Kehilangan 
            ?>
                <p class="indented">
                    Bahwa nama tersebut di atas adalah benar-benar penduduk Desa Kuncir, Kecamatan Ngetos, Kabupaten Nganjuk, dan melapor ke desa telah kehilangan :
                </p>
                <p class="indented" style="font-weight: bold;">
                    <?= safeNl2br($surat['keterangan'] ?? 'Detail kehilangan tidak dicantumkan.'); ?>.
                </p>

            <?php elseif ($kode_surat === 'SKU'): // Surat Keterangan Usaha 
            ?>
                <p class="indented">
                    Adalah benar-benar penduduk yang berdomisili di Desa Kuncir, Kecamatan Ngetos, Kabupaten Nganjuk, yang pada saat ini memiliki usaha 
                    <span style="font-weight: bold; text-decoration: underline;">
                        <?= htmlspecialchars($surat['keterangan_usaha'] ?? 'Nihil'); ?>.
                    </span>
                </p>
                <p class="indented">
                    Usaha tersebut dilakukan sejak 
                    <span style="font-weight: bold;">
                        <?= htmlspecialchars($surat['kapan_usaha'] ?? 'Nihil'); ?> 
                    </span>
                    dan sampai sekarang masih berjalan lancar. Adapun usahanya berada di 
                    <span style="font-weight: bold;">
                        <?= htmlspecialchars($surat['lokasi_usaha'] ?? 'Nihil'); ?>.
                    </span>
                </p>

            <?php elseif ($kode_surat === 'SKTM'): // Surat Keterangan Tidak Mampu 
            ?>
                <p class="opening-line">
                    Nama tersebut di atas adalah Orangtua/Wali dari siswa :
                </p>
                <table>
                    <tr>
                        <td class="td-label">Nama Siswa</td>
                        <td>: <?= htmlspecialchars($surat['nama'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td class="td-label">Tempat Tanggal Lahir</td>
                        <td>: <?= htmlspecialchars($surat['tempat_tanggal_lahir'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td class="td-label">Asal Sekolah</td>
                        <td>: <?= htmlspecialchars($surat['asal_sekolah'] ?? '-'); ?></td>
                    </tr>
                </table>
                <p class="indented">
                    Menerangkan bahwa orang tersebut di atas keadaan sosial ekonominya kurang mampu, sehingga yang bersangkutan mohon di beri keringanan untuk:
                    <span style="font-weight: bold; text-decoration: underline;">
                        <?= safeNl2br($surat['keperluan'] ?? 'Nihil'); ?>.
                    </span>
                </p>

            <?php elseif ($kode_surat === 'SKKM'): // Surat Keterangan Kematian 
            ?>
                <p class="indented">
                    Keterangan : Bahwa nama tersebut telah <?= safeNl2br($surat['keterangan'] ?? 'Nihil'); ?>.
                </p>
            <?php endif; ?>

                <p class="indented" style="margin-top: 25px;">
                    Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.
                </p>
            </div>

        <div class="ttd-box">
            Kuncir, <?= $tanggal_cetak_indo; ?>
            <br>
             <span style="font-weight: bold;">
                <?= strtoupper(htmlspecialchars($pejabat_ttd['jabatan'])); ?>
            </span>
        
            <div class="barcode">
                <?php 
                // Logika Barcode: Tampilkan hanya jika $use_barcode = 'yes' DAN data barcode tersedia
                if ($use_barcode === 'yes' && !empty($pejabat_ttd['barcode'])):
                    // Path ke file barcode
                    $barcode_path = "../assets/img/" . htmlspecialchars($pejabat_ttd['barcode']);
                ?>
                    <img src="<?= $barcode_path ?>" alt="Tanda Tangan Digital" style="width: 100px; height: auto; margin-top: 15px; margin-bottom: 5px;">
                <?php else: ?>
                    <div style="height: 100px;"></div>
                <?php endif; ?>
            </div>
        
            <span class="underline" style="font-weight: bold;">
                <?= strtoupper(htmlspecialchars($pejabat_ttd['nama'])); ?>
            </span>
            <!--<br>-->
            <!--<?php if (!empty($pejabat_ttd['nip'])): ?>-->
            <!--    NIP. <?= htmlspecialchars($pejabat_ttd['nip']); ?>-->
            <!--<?php endif; ?>-->
        </div>

        <div style="clear: both;"></div>

        <div class="no-print center" style="margin-top: 50px;">
            <button onclick="window.print()" style="padding: 10px; background: #28a745; color: white; border: none; cursor: pointer; font-size: 16px;">
                🖨 Cetak Dokumen
            </button>
        </div>
        
    </div>

</body>

</html>