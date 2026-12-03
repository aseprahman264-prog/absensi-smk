<?php
// Sesuaikan path autoload lo
require_once 'dompdf/autoload.inc.php';

/** @var mysqli $conn */

use Dompdf\Dompdf;
use Dompdf\Options;

include_once '../includes/config.php';

// 1. AMBIL DATA
$id = $_GET['id'];
$query_setting = mysqli_query($conn, "SELECT * FROM setting_sekolah LIMIT 1");
$s = mysqli_fetch_array($query_setting);

$sql = "SELECT g.*, 
        (SELECT SUM(jumlah_jp) FROM mapel WHERE id_guru = g.nip OR id_guru = g.id) as real_jp,
        (SELECT COUNT(*) FROM absensi_guru WHERE nip = g.nip AND status = 'Mangkir') as total_mangkir 
        FROM guru g WHERE g.id = '$id'";
$query = mysqli_query($conn, $sql);
$data = mysqli_fetch_array($query);

// Kalkulasi
$total_jp = (int)$data['real_jp'];
$mangkir = (int)$data['total_mangkir'];
$gaji_pokok = $total_jp * 15000;
$transport = 15000 * 22;
$jabatan = (int)$data['tunjangan_jabatan'];
$potongan = $mangkir * (15000 + 50000);
$total_diterima = ($gaji_pokok + $transport + $jabatan) - $potongan;

// Handle Logo (Base64 agar muncul di PDF)
$path = '../assets/img/' . $s['logo_sekolah'];
$type = pathinfo($path, PATHINFO_EXTENSION);
$data_img = file_get_contents($path);
$base64 = 'data:image/' . $type . ';base64,' . base64_encode($data_img);

$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        @page { margin: 0; }
        body { 
            font-family: "Helvetica", sans-serif; 
            background-color: #f0f2f5; 
            padding: 40px;
            color: #2d3436;
        }
        .slip-card { 
            background: #ffffff; 
            width: 17.5cm; 
            margin: 0 auto; 
            padding: 40px; 
            border-radius: 25px; 
            position: relative;
        }
        .watermark {
            position: absolute;
            top: 40%; left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 120px;
            font-weight: bold;
            color: #f6f6f6;
            z-index: -1;
        }
        .header-table { width: 100%; border-bottom: 2px solid #f1f2f6; padding-bottom: 20px; }
        .school-name { font-size: 18px; font-weight: bold; color: #1a237e; }
        .badge-official { 
            background-color: #28a745; color: white; padding: 3px 10px; 
            font-size: 9px; border-radius: 5px; font-weight: bold;
        }
        .info-box { 
            background-color: #f8f9fa; border-left: 5px solid #4318FF;
            padding: 15px; border-radius: 10px; margin: 20px 0; 
        }
        .rincian-title { 
            font-size: 11px; font-weight: bold; color: #4318FF; 
            text-transform: uppercase; margin-bottom: 10px; 
        }
        .line-item { width: 100%; margin-bottom: 5px; }
        .line-item td { font-size: 13px; padding: 4px 0; }
        .total-banner { 
            background-color: #4318FF; color: white; 
            padding: 25px; border-radius: 20px; margin-top: 30px;
        }
        .footer-table { width: 100%; margin-top: 40px; text-align: center; }
        
        /* Ikon Centang Manual */
        .check-icon {
            display: inline-block;
            width: 20px;
            height: 20px;
            line-height: 20px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            text-align: center;
            font-size: 12px;
            margin-bottom: 3px;
        }
    </style>
</head>
<body>
    <div class="slip-card">
        <div class="watermark">' . strtoupper(date('M')) . '</div>

        <table class="header-table">
            <tr>
                <td width="70"><img src="' . $base64 . '" style="width:60px;"></td>
                <td>
                    <div class="school-name">' . $s['nama_sekolah'] . '</div>
                    <div style="font-size:11px; color:#636e72;">' . $s['alamat'] . '</div>
                </td>
                <td align="right">
                    <div style="font-size:22px; font-weight:bold;">PAYSLIP</div>
                    <span class="badge-official">OFFICIAL DOCUMENT</span>
                </td>
            </tr>
        </table>

        <div class="info-box">
            <table width="100%">
                <tr>
                    <td>
                        <small style="color:#636e72;">NAMA PENERIMA</small><br>
                        <span style="font-size:16px; font-weight:bold;">' . $data['nama'] . '</span>
                    </td>
                    <td align="right">
                        <small style="color:#636e72;">PERIODE PEMBAYARAN</small><br>
                        <span style="font-size:14px; font-weight:bold;">' . date('F Y') . '</span>
                    </td>
                </tr>
            </table>
        </div>

        <table width="100%">
            <tr>
                <td width="55%" valign="top" style="border-right: 1px solid #f1f2f6; padding-right: 20px;">
                    <div class="rincian-title">Penghasilan (Earnings)</div>
                    <table class="line-item">
                        <tr><td>Gaji Pokok (' . $total_jp . ' JP)</td><td align="right"><b>Rp ' . number_format($gaji_pokok, 0, ',', '.') . '</b></td></tr>
                        <tr><td>Tunjangan Transport</td><td align="right"><b>Rp ' . number_format($transport, 0, ',', '.') . '</b></td></tr>
                        <tr><td>Tunjangan Jabatan</td><td align="right"><b>Rp ' . number_format($jabatan, 0, ',', '.') . '</b></td></tr>
                    </table>
                </td>
                <td width="45%" valign="top" style="padding-left: 20px;">
                    <div class="rincian-title" style="color:#e53935;">Potongan (Deductions)</div>
                    <table class="line-item">
                        <tr><td>Mangkir (' . $mangkir . ' hari)</td><td align="right" style="color:#e53935;"><b>- Rp ' . number_format($potongan, 0, ',', '.') . '</b></td></tr>
                        <tr><td>PPH / Lainnya</td><td align="right"><b>Rp 0</b></td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <div class="total-banner">
    <table width="100%">
        <tr>
            <td>
                <small style="text-transform:uppercase; opacity:0.8; letter-spacing:1px;">Take Home Pay</small><br>
                <span style="font-size:26px; font-weight:bold;">Rp ' . number_format($total_diterima, 0, ',', '.') . '</span>
            </td>
            <td align="right" valign="bottom">
                <div style="display: inline-block; margin-bottom: 5px;">
                    <div style="width: 12px; height: 6px; border-left: 3px solid #2ecc71; border-bottom: 3px solid #2ecc71; transform: rotate(-45deg); margin-bottom: 8px; margin-right: 5px;"></div>
                </div>
                <div style="font-size:10px; opacity:0.9;">Status: <span style="color: #2ecc71; font-weight: bold;">Sent to Bank</span></div>
            </td>
        </tr>
    </table>
</div>

        <table class="footer-table">
            <tr>
                <td width="33%">
                    <small style="color:#636e72;">Penerima,</small><br><br><br><br>
                    <b><u>' . $data['nama'] . '</u></b><br>
                    <small>ID: ' . $data['nip'] . '</small>
                </td>
                <td width="33%">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=60x60&data=VERIFIED-' . $data['nip'] . '" style="opacity:0.3; margin-top:20px;">
                    <div style="font-size:10px; color:#ccc;">Verified</div>
                </td>
                <td width="33%">
                    <small style="color:#636e72;">Bendahara,</small><br><br><br><br>
                    <b><u>Hedar Sumarlin</u></b><br>
                    <small>Auth. Signature</small>
                </td>
            </tr>
        </table>

        <div style="text-align:center; font-style:italic; font-size:10px; color:#b2bec3; margin-top:30px;">
            "Terima kasih atas dedikasi Bapak/Ibu dalam mendidik putra-putri bangsa."
        </div>
    </div>
</body>
</html>';

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("Slip_Gaji_" . $data['nama'] . ".pdf", array("Attachment" => 0));
