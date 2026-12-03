<?php
session_start();

// PREVENT BROWSER CACHING
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once '../../includes/config.php';
include_once '../../includes/header.php';
include_once '../../includes/sidebar.php';

/** @var mysqli $conn */

// Ambil status awal sistem dari database
$q_awal      = @mysqli_query($conn, "SELECT status_absensi FROM setting_absensi WHERE id = 1");
$s_awal      = $q_awal ? mysqli_fetch_assoc($q_awal) : null;
$status_skrg = isset($s_awal['status_absensi']) ? $s_awal['status_absensi'] : 'buka';
$is_open     = ($status_skrg === 'buka');
?>

<!-- Font Google Plus Jakarta Sans & Poppins -->
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel='stylesheet' href='https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
<!-- Lucide Icons Script -->
<script src="https://unpkg.com/lucide@latest"></script>
<!-- Face-API.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<style>
    @keyframes slideUpFade {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes faceLaserScan {
        0% {
            top: 10%;
            opacity: 0.25;
        }

        50% {
            top: 86%;
            opacity: 1;
        }

        100% {
            top: 10%;
            opacity: 0.25;
        }
    }

    /* HILANGKAN GARIS HITAM / OUTLINE PADA SWEETALERT2 & BUTTON */
    .swal2-styled,
    .swal2-styled:focus,
    .swal2-styled:active,
    .swal2-confirm,
    .swal2-confirm:focus,
    .swal2-confirm:active,
    .swal2-cancel,
    .swal2-cancel:focus,
    .swal2-cancel:active,
    .swal2-deny,
    .swal2-deny:focus,
    button:focus,
    a:focus,
    select:focus {
        outline: none !important;
        box-shadow: none !important;
    }

    /* SCOPED CSS DASHBOARD (IDENTIK DENGAN RFID & QR, 100% BEBAS UNGU) */
    .face-dashboard-body {
        --bg-body: #F4F7FE;
        --primary: #2563eb;
        --navy: #1B2559;
        --grey: #64748b;
        --light-grey: #cbd5e1;
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --cyan: #06b6d4;
        --white: #ffffff;
        --border-color: #E0E5F2;
        --shadow-sm: 0 4px 12px rgba(112, 144, 176, 0.06);
        --shadow-md: 0 12px 30px rgba(112, 144, 176, 0.1);

        background-color: var(--bg-body);
        font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif;
        color: var(--navy);
        padding: 20px 24px;
        min-height: 100vh;
        box-sizing: border-box;
        animation: slideUpFade 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .face-dashboard-body * {
        box-sizing: border-box;
    }

    .face-dashboard-body i,
    .face-dashboard-body svg {
        display: inline-block !important;
        vertical-align: middle;
    }

    /* HELPER ICON BADGE */
    .face-dashboard-body .glow-icon-badge {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 7px;
        margin-right: 8px;
        flex-shrink: 0;
        color: #fff;
    }

    .face-dashboard-body .mini-icon-badge {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
        border-radius: 5px;
        margin-right: 6px;
        flex-shrink: 0;
        color: #fff;
    }

    /* HEADER STYLING (TERKUNCI CENTER MUTLAK DI NORMAL MAUPUN FULLSCREEN) */
    .face-dashboard-body .main-header {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        margin-bottom: 18px;
        padding: 0 4px;
        gap: 12px;
        width: 100%;
    }

    .face-dashboard-body .header-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        justify-self: start;
    }

    .face-dashboard-body .logo-box {
        background: var(--white);
        padding: 7px;
        border-radius: 14px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-sm);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .face-dashboard-body .school-title {
        font-weight: 800;
        color: var(--navy);
        font-size: 0.92rem;
        margin: 0;
    }

    .face-dashboard-body .school-subtitle {
        color: var(--grey);
        font-weight: 600;
        font-size: 0.68rem;
    }

    .face-dashboard-body .header-terminal-title {
        text-align: center;
        justify-self: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .face-dashboard-body .terminal-tag {
        color: #0891b2;
        font-weight: 700;
        font-size: 0.7rem;
        letter-spacing: 1px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .face-dashboard-body .terminal-heading {
        font-weight: 800;
        color: var(--navy);
        font-size: 1.18rem;
        margin: 2px 0 0;
    }

    .face-dashboard-body .header-time-pill {
        background: var(--white);
        padding: 6px 14px;
        border-radius: 50px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-sm);
        display: flex;
        align-items: center;
        gap: 6px;
        font-weight: 700;
        font-size: 0.76rem;
        justify-self: end;
    }

    .face-dashboard-body .vr-divider {
        width: 1px;
        height: 14px;
        background: var(--light-grey);
        margin: 0 3px;
    }

    .face-dashboard-body .btn-header-pill {
        background: #F8FAFC;
        border: 1px solid #CBD5E1;
        color: var(--navy) !important;
        border-radius: 50px;
        padding: 5px 12px;
        font-size: 0.7rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.2s ease;
    }

    .face-dashboard-body .btn-header-pill:hover {
        background: #EFF6FF;
        border-color: #3B82F6;
        color: #1D4ED8 !important;
    }

    .face-dashboard-body .btn-header-pill.voice-on {
        background: #ECFDF5;
        border-color: #10B981;
        color: #059669 !important;
    }

    /* LAYOUT GRID 3 KOLOM */
    .face-dashboard-body .dashboard-container {
        display: grid;
        grid-template-columns: 315px 1fr 315px;
        gap: 16px;
        max-width: 1600px;
        margin: 0 auto;
        align-items: stretch;
    }

    .face-dashboard-body .dashboard-col {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .face-dashboard-body .card-custom {
        background: var(--white);
        border-radius: 20px;
        padding: 16px 18px;
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border-color);
    }

    .face-dashboard-body .card-title {
        color: var(--navy);
        font-size: 0.73rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
    }

    /* AUTO SLIDER PROGRES KELAS STYLING */
    .face-dashboard-body #class-list-container {
        min-height: 180px;
        position: relative;
    }

    .face-dashboard-body .class-slide-group {
        display: flex;
        flex-direction: column;
        gap: 10px;
        transition: opacity 0.4s ease-in-out;
    }

    .face-dashboard-body .kelas-item-box {
        background: #F8FAFC;
        padding: 10px 12px;
        border-radius: 14px;
        border: 1px solid var(--border-color);
    }

    .face-dashboard-body .kelas-item-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 6px;
    }

    .face-dashboard-body .progress-bar-bg {
        height: 7px;
        border-radius: 10px;
        background: #E2E8F0;
        overflow: hidden;
    }

    .face-dashboard-body .progress-bar-fill {
        height: 100%;
        border-radius: 10px;
        transition: width 0.5s ease;
        background: linear-gradient(90deg, #06b6d4 0%, #0284c7 100%);
    }

    /* GRID CONTAINER CARD REKAP PULANG PER KELAS */
    .face-dashboard-body .pulang-grid-container {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 7px;
        max-height: 200px;
        overflow-y: auto;
        padding-right: 2px;
    }

    .face-dashboard-body .pulang-card-mini {
        border-radius: 12px;
        padding: 7px 10px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .face-dashboard-body .pulang-card-mini:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 12px rgba(0, 0, 0, 0.07);
    }

    /* PALET WARNA GRADIENT UNTUK TIAP KELAS (100% BEBAS UNGU) */
    .pulang-card-theme-0 {
        background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%);
        border-color: #BFDBFE !important;
        color: #1E40AF;
    }

    .pulang-card-theme-1 {
        background: linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
        border-color: #A7F3D0 !important;
        color: #065F46;
    }

    .pulang-card-theme-2 {
        background: linear-gradient(135deg, #ECFEFF 0%, #CFFAFE 100%);
        border-color: #A5F3FC !important;
        color: #155E75;
    }

    .pulang-card-theme-3 {
        background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%);
        border-color: #FDE68A !important;
        color: #92400E;
    }

    .pulang-card-theme-4 {
        background: linear-gradient(135deg, #F0FDFA 0%, #CCFBF1 100%);
        border-color: #99F6E4 !important;
        color: #115E59;
    }

    .pulang-card-theme-5 {
        background: linear-gradient(135deg, #FEF2F2 0%, #FEE2E2 100%);
        border-color: #FECACA !important;
        color: #991B1B;
    }

    .face-dashboard-body .pulang-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .face-dashboard-body .pulang-card-title {
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.2px;
    }

    .face-dashboard-body .pulang-card-number {
        font-size: 1rem;
        font-weight: 800;
        line-height: 1;
    }

    .face-dashboard-body .pulang-card-sub {
        font-size: 0.6rem;
        font-weight: 600;
        opacity: 0.85;
    }

    /* STATS BOX SOLID */
    .face-dashboard-body .grid-2-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .face-dashboard-body .stat-box-solid {
        padding: 13px;
        border-radius: 14px;
        color: var(--white);
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.08);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .face-dashboard-body .stat-box-solid.primary-bg {
        background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%);
    }

    .face-dashboard-body .stat-box-solid.success-bg {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    }

    .face-dashboard-body .stat-box-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        opacity: 0.92;
        margin-bottom: 6px;
    }

    .face-dashboard-body .stat-box-solid .stat-number {
        font-size: 1.45rem;
        font-weight: 800;
        line-height: 1;
    }

    .face-dashboard-body .stat-box-solid .stat-label {
        color: rgba(255, 255, 255, 0.95);
        font-weight: 700;
        font-size: 0.62rem;
        letter-spacing: 0.5px;
    }

    /* GRID 3 KOLOM KETEPATAN SISWA */
    .face-dashboard-body .grid-3-col {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 8px;
    }

    .face-dashboard-body .stat-box-mini-solid {
        padding: 10px 6px;
        border-radius: 13px;
        text-align: center;
        color: var(--white);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 3px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
    }

    .face-dashboard-body .stat-box-mini-solid.solid-success {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    }

    .face-dashboard-body .stat-box-mini-solid.solid-warning {
        background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
    }

    .face-dashboard-body .stat-box-mini-solid.solid-danger {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
    }

    .face-dashboard-body .stat-box-mini-solid .mini-number {
        font-size: 1.18rem;
        font-weight: 800;
        line-height: 1;
    }

    .face-dashboard-body .stat-box-mini-solid .mini-label {
        font-size: 0.6rem;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.95);
    }

    /* SCAN CENTER CARD (KAMERA FACE AI + BINGKAI PEMINDAI + OVERLAY HASIL) */
    .face-dashboard-body .scan-center-card {
        text-align: center;
        background: var(--white);
        border-radius: 24px;
        padding: 22px 24px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-md);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        align-items: center;
        min-height: 580px;
        position: relative;
        overflow: hidden;
    }

    .face-dashboard-body .badge-system-online-solid {
        background: linear-gradient(135deg, #06b6d4 0%, #0284c7 100%);
        color: var(--white);
        padding: 6px 20px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 0.76rem;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        box-shadow: 0 4px 12px rgba(6, 182, 212, 0.28);
        z-index: 5;
    }

    .face-dashboard-body .badge-system-online-solid.offline {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.28);
    }

    .face-dashboard-body .dot-online-white {
        width: 7px;
        height: 7px;
        background-color: var(--white);
        border-radius: 50%;
    }

    /* VIEWPORT KAMERA FACE RECOGNITION */
    .face-dashboard-body .face-camera-wrapper {
        position: relative;
        width: 100%;
        height: 360px;
        margin: 14px 0;
        border-radius: 22px;
        overflow: hidden;
        background: #0F172A;
        border: 3px solid #E2E8F0;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
    }

    .face-dashboard-body #face-video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: scaleX(-1);
        /* Mirror agar natural saat menghadap kamera */
        display: block;
    }

    .face-dashboard-body #face-canvas {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        transform: scaleX(-1);
        pointer-events: none;
        z-index: 4;
    }

    /* TARGET BINGKAI WAJAH & LASER SCAN */
    .face-dashboard-body .face-target-guide {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 215px;
        height: 255px;
        border-radius: 50% / 45%;
        border: 2.5px dashed rgba(56, 189, 248, 0.85);
        box-shadow: 0 0 0 9999px rgba(15, 23, 42, 0.36);
        pointer-events: none;
        z-index: 5;
        overflow: hidden;
    }

    .face-dashboard-body .face-laser-line {
        position: absolute;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, transparent, #38bdf8, #10b981, #38bdf8, transparent);
        box-shadow: 0 0 12px #38bdf8;
        animation: faceLaserScan 2.6s ease-in-out infinite;
    }

    .face-dashboard-body .face-ai-status-pill {
        position: absolute;
        bottom: 12px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(15, 23, 42, 0.78);
        backdrop-filter: blur(6px);
        color: #F8FAFC;
        padding: 5px 14px;
        border-radius: 50px;
        font-size: 0.7rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        z-index: 6;
        white-space: nowrap;
        border: 1px solid rgba(255, 255, 255, 0.14);
    }

    /* OVERLAY SAAT TERMINAL NON-AKTIF ATAU SAAT HASIL SCAN MUNCUL */
    .face-dashboard-body .camera-overlay-panel {
        position: absolute;
        inset: 0;
        background: #FFFFFF;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 18px;
        z-index: 15;
    }

    .face-dashboard-body .profile-main-wrapper {
        position: relative;
        width: 190px;
        height: 190px;
        margin: 0 auto 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .face-dashboard-body .profile-ring {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        border-width: 7px;
        border-style: solid;
        border-color: var(--success);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
    }

    .face-dashboard-body .img-main {
        width: 164px;
        height: 164px;
        border-radius: 50%;
        object-fit: cover;
        z-index: 3;
        border: 4px solid var(--white);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
    }

    .face-dashboard-body .badge-status-result {
        position: absolute;
        bottom: -10px;
        left: 50%;
        transform: translateX(-50%);
        padding: 5px 18px;
        border-radius: 50px;
        font-weight: 800;
        color: var(--white);
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.74rem;
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.18);
        white-space: nowrap;
        z-index: 4;
    }

    .face-dashboard-body .res-nama-title {
        font-size: 1.28rem;
        color: var(--navy);
        font-weight: 800;
        margin: 4px 0;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }

    .face-dashboard-body .role-pill-badge-solid {
        background: linear-gradient(135deg, #06b6d4 0%, #0284c7 100%);
        color: var(--white);
        padding: 6px 20px;
        border-radius: 50px;
        font-weight: 700;
        font-size: 0.74rem;
        display: inline-block;
        box-shadow: 0 4px 12px rgba(6, 182, 212, 0.28);
    }

    .face-dashboard-body .role-pill-badge-solid.offline {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.28);
    }

    .face-dashboard-body .schedule-chip {
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 0.72rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    /* TABEL RIWAYAT */
    .face-dashboard-body .table-header-flex {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }

    .face-dashboard-body .table-log {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.75rem;
    }

    .face-dashboard-body .table-log th {
        background-color: #F4F7FE;
        color: var(--grey);
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        padding: 9px 10px;
        text-align: left;
    }

    .face-dashboard-body .table-log td {
        padding: 8px 10px;
        font-weight: 500;
        border-bottom: 1px solid #F1F5F9;
    }

    .face-dashboard-body .badge-role-tag {
        padding: 3px 9px;
        border-radius: 50px;
        font-size: 0.65rem;
        font-weight: 700;
        color: var(--white);
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    /* TERMINAL SWITCH BOX */
    .face-dashboard-body .terminal-switch-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #F8FAFC;
        padding: 10px 12px;
        border-radius: 14px;
        border: 1px solid var(--border-color);
    }

    .face-dashboard-body .switch-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .face-dashboard-body .switch-status-text {
        font-size: 0.78rem;
        font-weight: 700;
        color: var(--navy);
        line-height: 1.1;
    }

    .face-dashboard-body .switch-subtext {
        font-size: 0.65rem;
        color: var(--grey);
    }

    /* TOGGLE BUTTON SWITCHER */
    .face-dashboard-body .toggle-btn {
        width: 44px;
        height: 24px;
        border-radius: 50px;
        background-color: var(--danger);
        border: none;
        cursor: pointer;
        position: relative;
        transition: background-color 0.3s ease;
        padding: 2px;
    }

    .face-dashboard-body .toggle-btn.active {
        background-color: var(--success);
    }

    .face-dashboard-body #toggle-pulang-btn.active {
        background-color: var(--warning) !important;
    }

    .face-dashboard-body .toggle-thumb {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background-color: var(--white);
        transition: transform 0.3s ease;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    }

    .face-dashboard-body .toggle-btn.active .toggle-thumb {
        transform: translateX(20px);
    }

    /* CIRCULAR PROGRESS STYLING */
    .face-dashboard-body .circular-progress-container {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .face-dashboard-body .circular-progress {
        position: relative;
        width: 75px;
        height: 75px;
    }

    .face-dashboard-body .circular-progress svg {
        width: 75px;
        height: 75px;
        transform: rotate(-90deg);
    }

    .face-dashboard-body .circular-progress circle {
        fill: none;
        stroke-width: 8;
    }

    .face-dashboard-body .bg-circle {
        stroke: #F1F5F9;
    }

    .face-dashboard-body .fg-circle {
        stroke-linecap: round;
        transition: stroke-dashoffset 0.8s ease-in-out;
    }

    .face-dashboard-body .percentage-text {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.95rem;
        color: var(--navy);
    }

    .face-dashboard-body .stat-list-item {
        font-size: 0.72rem;
        font-weight: 600;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .face-dashboard-body .icon-text-row {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    /* DAFTAR BELUM ABSEN PER KELAS */
    .face-dashboard-body .list-belum-absen {
        max-height: 200px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .face-dashboard-body .kelas-group-box {
        background: #F8FAFC;
        border-radius: 12px;
        padding: 8px 10px;
        border: 1px solid var(--border-color);
    }

    .face-dashboard-body .kelas-group-title {
        font-size: 0.7rem;
        font-weight: 800;
        color: var(--primary);
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .face-dashboard-body .item-belum-absen {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 5px 8px;
        background: var(--white);
        border-radius: 8px;
        margin-bottom: 4px;
        border-left: 3px solid var(--danger);
    }

    .face-dashboard-body .avatar-initial {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: var(--danger);
        color: var(--white);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
        font-weight: 700;
    }

    .face-dashboard-body .item-nama {
        font-size: 0.72rem;
        font-weight: 600;
        color: var(--navy);
        line-height: 1.1;
    }

    @keyframes pulse {
        0% {
            opacity: 1;
            transform: scale(1);
        }

        50% {
            opacity: 0.4;
            transform: scale(0.9);
        }

        100% {
            opacity: 1;
            transform: scale(1);
        }
    }

    .pulse-icon {
        animation: pulse 1.8s infinite ease-in-out;
    }

    /* --- PROTEKSI FULLSCREEN MUTLAK --- */
    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) #mainSidebar,
    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) .sidebar,
    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) .main-sidebar,
    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) #sidebar,
    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) .main-header-nav,
    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) .navbar,
    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) .top-bar,
    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) footer {
        display: none !important;
        visibility: hidden !important;
        opacity: 0 !important;
        width: 0 !important;
        height: 0 !important;
    }

    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) .content-wrapper,
    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) .main-content,
    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) body {
        margin: 0 !important;
        padding: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        background: #F4F7FE !important;
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
    }

    :is(:root:fullscreen, body:fullscreen, html:fullscreen, .is-fullscreen) .face-dashboard-body {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        z-index: 9999999 !important;
        overflow-y: auto !important;
        background-color: #F4F7FE !important;
        padding: 20px !important;
    }

    @media (max-width: 1024px) {
        .face-dashboard-body .dashboard-container {
            grid-template-columns: 1fr;
        }

        .face-dashboard-body .main-header {
            grid-template-columns: 1fr;
            justify-items: center;
            text-align: center;
        }

        .face-dashboard-body .header-brand,
        .face-dashboard-body .header-terminal-title,
        .face-dashboard-body .header-time-pill {
            justify-self: center;
        }
    }
</style>

<div class="face-dashboard-body">
    <!-- HEADER DASHBOARD (GRID 3 KOLOM SIMETRIS) -->
    <header class="main-header">
        <div class="header-brand">
            <div class="logo-box">
                <img src="../../assets/img/logo.png" id="school-logo" alt="Logo" style="width: 35px; height: 35px; object-fit: contain;">
            </div>
            <div>
                <h6 class="school-title" id="school-name">SMKS PUTRA KABANDUNGAN</h6>
                <span class="school-subtitle">SISTEM MONITORING ABSENSI FACE AI</span>
            </div>
        </div>

        <div class="header-terminal-title">
            <span class="terminal-tag">
                <span class="glow-icon-badge" style="background: linear-gradient(135deg, #06b6d4 0%, #0284c7 100%); box-shadow: 0 3px 8px rgba(6, 182, 212, 0.35);">
                    <i data-lucide="scan-face" style="width: 12px; height: 12px;"></i>
                </span>
                BIOMETRIC FACE AI
            </span>
            <h2 class="terminal-heading">SISTEM MONITORING ABSENSI WAJAH</h2>

            <!-- BARIS KREDIT PENGEMBANG -->
            <div style="font-size: 0.68rem; color: var(--grey); font-weight: 500; margin-top: 2px; display: flex; align-items: center; justify-content: center; gap: 4px;">
                <span>Dikembangkan oleh</span>
                <i data-lucide="code-2" style="width: 12px; height: 12px; color: var(--primary);"></i>
                <b style="color: var(--navy); font-weight: 700;">Asep Rahman, S.Kom</b>
            </div>
        </div>

        <div class="header-time-pill">
            <span class="glow-icon-badge" style="background: linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%); box-shadow: 0 3px 8px rgba(59, 130, 246, 0.35);">
                <i data-lucide="calendar" style="width: 12px; height: 12px;"></i>
            </span>
            <span id="clock-date">-- --- ----</span>
            <div class="vr-divider"></div>
            <span class="glow-icon-badge" style="background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%); box-shadow: 0 3px 8px rgba(6, 182, 212, 0.35);">
                <i data-lucide="clock" style="width: 12px; height: 12px;"></i>
            </span>
            <span id="clock-time">00:00:00</span>
            <span style="color: var(--grey); font-size: 0.68rem;">WIB</span>

            <div class="vr-divider"></div>

            <button type="button" id="btn-voice-toggle" onclick="toggleVoice()" class="btn-header-pill" title="Aktifkan/Matikan Suara TTS">
                <i data-lucide="volume-x" id="voice-icon" style="width: 13px; height: 13px;"></i>
                <span id="voice-label">Suara Off</span>
            </button>

            <a href="absensi.php" class="btn-header-pill" title="Kembali ke Hub Metode">
                <i data-lucide="arrow-left" style="width: 13px; height: 13px;"></i>
                <span>Hub</span>
            </a>

            <button type="button" onclick="toggleFullscreen()" class="btn-header-pill" title="Layar Penuh" style="padding: 5px 8px;">
                <i data-lucide="maximize" style="width: 13px; height: 13px;"></i>
            </button>
        </div>
    </header>

    <!-- DASHBOARD GRID -->
    <div class="dashboard-container">

        <!-- KOLOM KIRI -->
        <div class="dashboard-col">
            <!-- 1. PROGRES KELAS (AUTO SLIDE 3 KELAS) -->
            <div class="card-custom">
                <div class="card-title" style="justify-content: space-between;">
                    <div style="display: flex; align-items: center;">
                        <span class="glow-icon-badge" style="background: linear-gradient(135deg, #06b6d4 0%, #0284c7 100%); box-shadow: 0 3px 8px rgba(6, 182, 212, 0.35);">
                            <i data-lucide="pie-chart" style="width: 12px; height: 12px;"></i>
                        </span>
                        <span>Progres Kelas (Masuk)</span>
                    </div>
                    <span id="slide-page-indicator" style="font-size: 0.65rem; color: #0284c7; font-weight: 800; background: #ECFEFF; padding: 2px 8px; border-radius: 50px;">
                        1 / 1
                    </span>
                </div>
                <div id="class-list-container">
                    <!-- Diisi Auto Slider via JavaScript AJAX -->
                </div>
            </div>

            <!-- 2. REKAP ABSEN PULANG PER KELAS (GRID CARD MINI) -->
            <div class="card-custom">
                <div class="card-title">
                    <span class="glow-icon-badge" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); box-shadow: 0 3px 8px rgba(245, 158, 11, 0.35);">
                        <i data-lucide="log-out" style="width: 12px; height: 12px;"></i>
                    </span>
                    <span>Rekap Absen Pulang per Kelas</span>
                </div>
                <div id="pulang-list-container" class="pulang-grid-container">
                    <!-- Diisi via JavaScript AJAX -->
                </div>
            </div>

            <!-- 3. RINGKASAN REALTIME -->
            <div class="card-custom">
                <div class="card-title">
                    <span class="glow-icon-badge" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); box-shadow: 0 3px 8px rgba(59, 130, 246, 0.35);">
                        <i data-lucide="users" style="width: 12px; height: 12px;"></i>
                    </span>
                    <span>Ringkasan Realtime</span>
                </div>
                <div class="grid-2-col">
                    <div class="stat-box-solid primary-bg">
                        <div class="stat-box-header">
                            <span class="stat-label">SISWA HADIR</span>
                            <i data-lucide="graduation-cap" style="width: 18px; height: 18px;"></i>
                        </div>
                        <span class="stat-number" id="count-siswa">0</span>
                    </div>
                    <div class="stat-box-solid success-bg">
                        <div class="stat-box-header">
                            <span class="stat-label">GURU HADIR</span>
                            <i data-lucide="user-check" style="width: 18px; height: 18px;"></i>
                        </div>
                        <span class="stat-number" id="count-guru">0</span>
                    </div>
                </div>
            </div>

            <!-- 4. KETEPATAN MASUK (SISWA AKTIF) -->
            <div class="card-custom">
                <div class="card-title">
                    <span class="glow-icon-badge" style="background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%); box-shadow: 0 3px 8px rgba(6, 182, 212, 0.35);">
                        <i data-lucide="activity" style="width: 12px; height: 12px;"></i>
                    </span>
                    <span>Status Ketepatan Masuk (Siswa)</span>
                </div>
                <div class="grid-3-col">
                    <div class="stat-box-mini-solid solid-success">
                        <i data-lucide="check-circle-2" style="width: 16px; height: 16px;"></i>
                        <span class="mini-number" id="count-tepat">0</span>
                        <span class="mini-label">Tepat Waktu</span>
                    </div>
                    <div class="stat-box-mini-solid solid-warning">
                        <i data-lucide="timer" style="width: 16px; height: 16px;"></i>
                        <span class="mini-number" id="count-late">0</span>
                        <span class="mini-label">Terlambat</span>
                    </div>
                    <div class="stat-box-mini-solid solid-danger">
                        <i data-lucide="x-circle" style="width: 16px; height: 16px;"></i>
                        <span class="mini-number" id="count-alpa">0</span>
                        <span class="mini-label">Alpa</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM TENGAH (KAMERA FACE RECOGNITION AI + HASIL SCAN) -->
        <div class="dashboard-col">
            <div class="scan-center-card">
                <div style="display: flex; align-items: center; justify-content: center; width: 100%; flex-wrap: wrap; gap: 10px;">
                    <span id="badge-online" class="badge-system-online-solid <?php echo (!$is_open) ? 'offline' : ''; ?>">
                        <span class="dot-online-white"></span>
                        <span id="status-text-online"><?php echo ($is_open) ? 'FACE AI ONLINE' : 'FACE AI OFFLINE'; ?></span>
                    </span>

                    <div style="display: flex; align-items: center; justify-content: center; gap: 8px; flex-wrap: wrap;">
                        <span class="schedule-chip" style="background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE;">
                            <i data-lucide="log-in" style="width: 12px; height: 12px;"></i> IN: <b id="res-jam-in">--:--</b>
                        </span>
                        <span class="schedule-chip" style="background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA;">
                            <i data-lucide="log-out" style="width: 12px; height: 12px;"></i> OUT: <b id="res-jam-out">--:--</b>
                        </span>
                    </div>
                </div>

                <!-- VIEWPORT KAMERA FACE AI -->
                <div class="face-camera-wrapper">
                    <video id="face-video" autoplay muted playsinline></video>
                    <canvas id="face-canvas"></canvas>

                    <!-- BINGKAI TARGET WAJAH & GARIS LASER -->
                    <div class="face-target-guide">
                        <div class="face-laser-line"></div>
                    </div>

                    <!-- STATUS MODEL AI -->
                    <div class="face-ai-status-pill" id="ai-engine-pill">
                        <i data-lucide="cpu" style="width: 13px; height: 13px; color: #38bdf8;"></i>
                        <span id="ai-engine-text">Memuat Model AI Wajah...</span>
                    </div>

                    <!-- OVERLAY SAAT TERMINAL NON-AKTIF -->
                    <div id="ui-closed" class="camera-overlay-panel" style="<?php echo ($is_open) ? 'display:none;' : ''; ?>">
                        <div class="profile-main-wrapper" style="width: 150px; height: 150px;">
                            <div class="profile-ring" style="border-color: var(--danger);"></div>
                            <div style="width: 126px; height: 126px; border-radius: 50%; background: #FEF2F2; display: flex; align-items: center; justify-content: center; color: var(--danger);">
                                <i data-lucide="camera-off" style="width: 52px; height: 52px;"></i>
                            </div>
                        </div>
                        <h3 class="res-nama-title" style="color: var(--danger);">TERMINAL NON-AKTIF</h3>
                        <span class="role-pill-badge-solid offline">KONEKSI KAMERA DIMATIKAN</span>
                    </div>

                    <!-- OVERLAY SAAT WAJAH BERHASIL / GAGAL DIKENALI -->
                    <div id="ui-result" class="camera-overlay-panel" style="display:none; z-index: 25;">
                        <div class="profile-main-wrapper">
                            <div id="profile-ring" class="profile-ring" style="border-color: var(--success);"></div>
                            <img id="res-photo" src="../../assets/img/default.jpg" alt="User" class="img-main">
                            <div id="res-badge" class="badge-status-result" style="background-color: var(--success);">
                                <i id="res-badge-icon" data-lucide="check-circle-2" style="width: 13px; height: 13px;"></i>
                                <span id="res-badge-text">TEPAT WAKTU</span>
                            </div>
                        </div>
                        <h2 id="res-name" class="res-nama-title">--</h2>
                        <span id="res-role-badge" class="role-pill-badge-solid">--</span>
                    </div>
                </div>

                <!-- BARIS INFO STATUS & JAM (CENTER) -->
                <div style="width: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; text-align: center;">
                    <span id="scan-instruction-pill" class="role-pill-badge-solid <?php echo (!$is_open) ? 'offline' : ''; ?>">
                        <?php echo ($is_open) ? 'HADAPKAN WAJAH KE DALAM BINGKAI KAMERA' : 'AKTIFKAN KONEKSI TERMINAL'; ?>
                    </span>

                    <div style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; font-weight: 800; font-size: 0.92rem; color: var(--navy);">
                        <span class="glow-icon-badge" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); box-shadow: 0 3px 8px rgba(245, 158, 11, 0.35); margin-right: 0;">
                            <i data-lucide="sparkles" style="width: 12px; height: 12px;"></i>
                        </span>
                        <span id="res-time">00:00:00</span>
                        <span style="font-size: 0.68rem; color: var(--grey);">WIB</span>
                    </div>
                </div>
            </div>

            <!-- TABEL LOG REALTIME -->
            <div class="card-custom" style="display: flex; flex-direction: column; margin-bottom: 0;">
                <div class="table-header-flex">
                    <div class="card-title" style="margin-bottom: 0;">
                        <span class="glow-icon-badge" style="background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%); box-shadow: 0 3px 8px rgba(2, 132, 199, 0.35);">
                            <i data-lucide="history" style="width: 12px; height: 12px;"></i>
                        </span>
                        <span>Riwayat Absensi Terakhir</span>
                    </div>
                    <span style="background: var(--success); color: var(--white); padding: 3px 10px; border-radius: 50px; font-size: 0.65rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                        <i data-lucide="radio" class="pulse-icon" style="width: 11px; height: 11px;"></i>
                        Live Feed
                    </span>
                </div>

                <table class="table-log" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Nama</th>
                            <th style="text-align: center;">Status</th>
                            <th style="text-align: center;">Peran</th>
                        </tr>
                    </thead>
                    <tbody id="log-list-tbody">
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 16px 10px;">
                                <div style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 50px; background: #F1F5F9; border: 1px solid #E2E8F0; color: #64748B; font-size: 0.73rem; font-weight: 600;">
                                    <i data-lucide="scan-face" style="width: 14px; height: 14px; color: #0891b2;"></i>
                                    <span>Belum ada aktivitas scan wajah baru</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- KOLOM KANAN -->
        <div class="dashboard-col">
            <!-- 1. KONEKSI TERMINAL SWITCH -->
            <div class="card-custom">
                <div class="card-title" style="color: var(--navy); justify-content: space-between; margin-bottom: 8px;">
                    <div style="display: flex; align-items: center;">
                        <span id="switch-icon-badge" class="glow-icon-badge" style="background: <?php echo ($is_open) ? 'linear-gradient(135deg, #10b981 0%, #047857 100%)' : 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)'; ?>;">
                            <i data-lucide="power" style="width: 12px; height: 12px;"></i>
                        </span>
                        <span>KONEKSI TERMINAL</span>
                    </div>
                </div>

                <div class="terminal-switch-box">
                    <div class="switch-info">
                        <span id="switch-wifi-icon" style="color: <?php echo ($is_open) ? 'var(--success)' : 'var(--danger)'; ?>;">
                            <i data-lucide="<?php echo ($is_open) ? 'video' : 'video-off'; ?>" style="width: 18px; height: 18px;"></i>
                        </span>
                        <div>
                            <div id="switch-status-title" class="switch-status-text"><?php echo ($is_open) ? 'Kamera AI Aktif' : 'Non-Aktif'; ?></div>
                            <span id="switch-status-sub" class="switch-subtext"><?php echo ($is_open) ? 'Siap mendeteksi wajah' : 'Scan wajah ditolak'; ?></span>
                        </div>
                    </div>

                    <button type="button" id="toggle-btn" class="toggle-btn <?php echo ($is_open) ? 'active' : ''; ?>" onclick="handleToggleTerminal()">
                        <div class="toggle-thumb"></div>
                    </button>
                </div>

                <!-- SELECTOR HARI JADWAL -->
                <div style="margin-top: 10px;">
                    <select id="select-hari" onchange="changeDay(this.value)" style="width: 100%; padding: 8px 12px; border-radius: 12px; border: 1.5px solid var(--border-color); background: #F8FAFC; color: var(--navy); font-weight: 700; font-size: 0.74rem; cursor: pointer;">
                        <option value="today">Jadwal: Hari Ini (Otomatis)</option>
                        <option value="Monday">Jadwal: Senin</option>
                        <option value="Tuesday">Jadwal: Selasa</option>
                        <option value="Wednesday">Jadwal: Rabu</option>
                        <option value="Thursday">Jadwal: Kamis</option>
                        <option value="Friday">Jadwal: Jumat</option>
                        <option value="Saturday">Jadwal: Sabtu</option>
                    </select>
                </div>
            </div>

            <!-- 2. MODE PULANG CEPAT SWITCH -->
            <div class="card-custom">
                <div class="card-title" style="color: var(--navy); justify-content: space-between; margin-bottom: 8px;">
                    <div style="display: flex; align-items: center;">
                        <span id="pulang-icon-badge" class="glow-icon-badge" style="background: linear-gradient(135deg, #64748b 0%, #475569 100%);">
                            <i data-lucide="zap" style="width: 12px; height: 12px;"></i>
                        </span>
                        <span>MODE PULANG CEPAT</span>
                    </div>
                </div>

                <div class="terminal-switch-box">
                    <div class="switch-info">
                        <span id="pulang-zap-icon" style="color: var(--grey);">
                            <i data-lucide="zap" style="width: 18px; height: 18px;"></i>
                        </span>
                        <div>
                            <div id="pulang-status-title" class="switch-status-text">Mode Masuk Biasa</div>
                            <span id="pulang-status-sub" class="switch-subtext">Scan biasa/masuk</span>
                        </div>
                    </div>

                    <button type="button" id="toggle-pulang-btn" class="toggle-btn" onclick="handleTogglePulangCepat()">
                        <div class="toggle-thumb"></div>
                    </button>
                </div>
            </div>

            <!-- 3. KEHADIRAN GURU -->
            <div class="card-custom">
                <div class="card-title" style="color: var(--navy);">
                    <span class="glow-icon-badge" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);">
                        <i data-lucide="user-check" style="width: 12px; height: 12px;"></i>
                    </span>
                    <span>KEHADIRAN GURU</span>
                </div>
                <div class="circular-progress-container">
                    <div class="circular-progress">
                        <svg viewBox="0 0 75 75">
                            <circle class="bg-circle" cx="37.5" cy="37.5" r="30" />
                            <circle id="guru-progress-circle" class="fg-circle" cx="37.5" cy="37.5" r="30" stroke="var(--success)" stroke-dasharray="188.4" stroke-dashoffset="188.4" />
                        </svg>
                        <div id="guru-percent-text" class="percentage-text">0%</div>
                    </div>
                    <div class="stat-list-item">
                        <div class="icon-text-row" style="color: var(--success); font-weight: 700;">
                            <span class="mini-icon-badge" style="background: var(--success);"><i data-lucide="check" style="width: 10px; height: 10px;"></i></span>
                            <span id="guru-hadir-text">0 Hadir</span>
                        </div>
                        <div class="icon-text-row" style="color: var(--danger); font-weight: 600;">
                            <span class="mini-icon-badge" style="background: var(--danger);"><i data-lucide="x" style="width: 10px; height: 10px;"></i></span>
                            <span id="guru-belum-text">0 Belum Absen</span>
                        </div>
                        <div class="icon-text-row" style="color: var(--grey);">
                            <span class="mini-icon-badge" style="background: var(--grey);"><i data-lucide="user" style="width: 10px; height: 10px;"></i></span>
                            <span id="guru-total-text">0 Total Guru</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. KEHADIRAN SISWA (AKTIF) -->
            <div class="card-custom">
                <div class="card-title" style="color: var(--navy);">
                    <span class="glow-icon-badge" style="background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%);">
                        <i data-lucide="graduation-cap" style="width: 12px; height: 12px;"></i>
                    </span>
                    <span>KEHADIRAN SISWA (AKTIF)</span>
                </div>
                <div class="circular-progress-container">
                    <div class="circular-progress">
                        <svg viewBox="0 0 75 75">
                            <circle class="bg-circle" cx="37.5" cy="37.5" r="30" />
                            <circle id="siswa-progress-circle" class="fg-circle" cx="37.5" cy="37.5" r="30" stroke="var(--warning)" stroke-dasharray="188.4" stroke-dashoffset="188.4" />
                        </svg>
                        <div id="siswa-percent-text" class="percentage-text">0%</div>
                    </div>
                    <div class="stat-list-item">
                        <div class="icon-text-row" style="color: var(--warning); font-weight: 700;">
                            <span class="mini-icon-badge" style="background: var(--warning);"><i data-lucide="check" style="width: 10px; height: 10px;"></i></span>
                            <span id="siswa-hadir-text">0 Hadir</span>
                        </div>
                        <div class="icon-text-row" style="color: var(--danger); font-weight: 600;">
                            <span class="mini-icon-badge" style="background: var(--danger);"><i data-lucide="x" style="width: 10px; height: 10px;"></i></span>
                            <span id="siswa-belum-text">0 Belum Absen</span>
                        </div>
                        <div class="icon-text-row" style="color: var(--grey);">
                            <span class="mini-icon-badge" style="background: var(--grey);"><i data-lucide="user" style="width: 10px; height: 10px;"></i></span>
                            <span id="siswa-total-text">0 Total Siswa</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. BELUM ABSEN HARI INI (PER KELAS) -->
            <div class="card-custom">
                <div class="table-header-flex">
                    <div class="card-title" style="margin-bottom: 0;">
                        <span class="glow-icon-badge" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                            <i data-lucide="user-x" style="width: 12px; height: 12px;"></i>
                        </span>
                        <span>BELUM ABSEN HARI INI</span>
                    </div>
                    <span id="badge-count-belum" style="background: var(--danger); color: var(--white); padding: 2px 9px; border-radius: 20px; font-size: 0.68rem; font-weight: 700;">
                        0
                    </span>
                </div>

                <div id="list-belum-absen" class="list-belum-absen">
                    <!-- Diisi via JavaScript secara terkelompok per kelas -->
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    function renderIcons() {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    // DUAL-RING SPINNER MUTER STANDAR
    function showActionSpinner(titleText, subText, callback) {
        Swal.fire({
            title: '',
            html: `
                <style>
                    .swal2-popup { 
                        font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; 
                        border-radius: 24px !important; 
                        padding: 24px 20px !important; 
                        width: 320px !important; 
                    }
                    .dual-ring-wrapper {
                        position: relative;
                        width: 60px; height: 60px; margin: 6px auto 14px;
                        display: flex; align-items: center; justify-content: center;
                    }
                    .ring-outer {
                        position: absolute;
                        width: 100%; height: 100%;
                        border: 4px solid rgba(59, 130, 246, 0.15);
                        border-top-color: #3B82F6;
                        border-right-color: #FF9100;
                        border-bottom-color: #10B981;
                        border-radius: 50%;
                        animation: ringRotate 0.9s linear infinite;
                    }
                    .ring-inner {
                        position: absolute;
                        width: 68%; height: 68%;
                        border: 3.5px solid rgba(16, 185, 129, 0.15);
                        border-top-color: #10B981;
                        border-left-color: #EF4444;
                        border-radius: 50%;
                        animation: ringRotateReverse 0.7s linear infinite;
                    }
                    .ring-icon {
                        font-size: 22px; color: #10B981;
                        animation: colorMorph 1.2s infinite alternate;
                    }
                    @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                    @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                    @keyframes colorMorph { 0% { color: #3B82F6; } 50% { color: #FF9100; } 100% { color: #10B981; } }

                    .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                    .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                </style>
                <div class="dual-ring-wrapper">
                    <div class="ring-outer"></div>
                    <div class="ring-inner"></div>
                    <i class="fi fi-rr-refresh ring-icon"></i>
                </div>
                <div class="spin-title">${titleText}</div>
                <div class="spin-sub">${subText}</div>
            `,
            showConfirmButton: false,
            allowOutsideClick: false,
            timer: 850
        }).then(() => {
            if (typeof callback === 'function') callback();
        });
    }

    var isBusy = false,
        voiceActive = false,
        selectedDay = "today",
        currentSystemStatus = "<?php echo $status_skrg; ?>",
        isModePulangCepat = false,
        indonesianVoice = null,
        resetTimer = null,
        recentLogs = [],
        classListData = [],
        currentSlideGroupIndex = 0,
        slideIntervalTimer = null,
        faceMatcher = null,
        modelsLoaded = false,
        detectLoopTimer = null;

    const scanSound = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');
    // Path model face-api.js (ubah jika disimpan lokal di ../../assets/models)
    const MODEL_URL = 'https://justadudewhohacks.github.io/face-api.js/models';

    // --- TOGGLE SUARA TTS ---
    function toggleVoice() {
        voiceActive = !voiceActive;
        const btn = $('#btn-voice-toggle');
        if (voiceActive) {
            loadVoices();
            btn.addClass('voice-on');
            $('#voice-icon').attr('data-lucide', 'volume-2');
            $('#voice-label').text('Suara On');
            scanSound.play().catch(() => {});
            speakText("Suara notifikasi diaktifkan");
        } else {
            btn.removeClass('voice-on');
            $('#voice-icon').attr('data-lucide', 'volume-x');
            $('#voice-label').text('Suara Off');
            window.speechSynthesis.cancel();
        }
        renderIcons();
    }

    // --- LOGIKA SUARA (TTS) ---
    function loadVoices() {
        let voices = window.speechSynthesis.getVoices();
        indonesianVoice = voices.find(v => v.lang === 'id-ID' || v.lang.includes('id_ID'));
    }
    window.speechSynthesis.onvoiceschanged = loadVoices;

    function speakText(teks) {
        if (!voiceActive) return;
        window.speechSynthesis.cancel();
        let msg = new SpeechSynthesisUtterance(teks);
        if (indonesianVoice) msg.voice = indonesianVoice;
        msg.lang = 'id-ID';
        msg.rate = 1.0;
        window.speechSynthesis.speak(msg);
    }

    // --- UPDATE JADWAL SESUAI HARI ---
    function changeDay(val) {
        selectedDay = val;
        updateJadwalUI();
    }

    function updateJadwalUI() {
        $.getJSON('get_jadwal_hari_ini.php', {
            hari: selectedDay
        }, function(res) {
            if (res && res.status === 'success') {
                $('#res-jam-in').text(res.jam_buka);
                $('#res-jam-out').text(res.jam_pulang);
                if (res.full_date) $('#clock-date').text(res.full_date);
            }
        });
    }

    // --- TOGGLE PULANG CEPAT ---
    function handleTogglePulangCepat() {
        if (!isModePulangCepat) {
            Swal.fire({
                html: `
                    <style>
                        .swal2-popup { font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important; border-radius: 24px !important; padding: 24px 20px !important; width: 350px !important; }
                        .warn-icon-box { width: 62px; height: 62px; background: #FFFBEB; border: 2.5px solid #F59E0B; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 2px auto 14px; box-shadow: 0 8px 20px rgba(245, 158, 11, 0.18); }
                        .warn-icon-box i { font-size: 28px; color: #D97706 !important; line-height: 1; }
                        .warn-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
                        .warn-text { font-size: 12.5px; color: #64748B; line-height: 1.5; margin-bottom: 16px; }
                        .swal2-actions { display: flex !important; justify-content: center !important; gap: 12px !important; width: 100% !important; margin-top: 8px !important; }
                        .btn-amber-confirm { background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%) !important; color: #FFFFFF !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; outline: none !important; box-shadow: 0 6px 18px rgba(245, 158, 11, 0.3) !important; cursor: pointer !important; }
                        .btn-amber-cancel { background: #F1F5F9 !important; color: #64748B !important; border-radius: 12px !important; padding: 10.5px 22px !important; font-weight: 600 !important; font-size: 13px !important; border: none !important; outline: none !important; box-shadow: none !important; cursor: pointer !important; }
                    </style>
                    <div class="warn-icon-box"><i class="fi fi-rr-bolt"></i></div>
                    <div class="warn-title">Aktifkan Mode Pulang Cepat?</div>
                    <p class="warn-text">Semua pemindaian wajah setelah ini akan langsung dicatat sebagai <b>JAM PULANG</b>.</p>
                `,
                showCancelButton: true,
                confirmButtonText: 'Ya, Aktifkan',
                cancelButtonText: 'Batal',
                customClass: {
                    confirmButton: 'btn-amber-confirm',
                    cancelButton: 'btn-amber-cancel'
                },
                buttonsStyling: false,
                allowOutsideClick: false,
                didOpen: () => {
                    if (document.activeElement) document.activeElement.blur();
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    showActionSpinner("Menyinkronkan Mode", "Mengaktifkan mode pulang cepat...", function() {
                        setModePulang(true);
                        $.post('update_mode_absensi.php', {
                            status: 'aktif'
                        });
                    });
                }
            });
        } else {
            showActionSpinner("Menyinkronkan Mode", "Mengembalikan mode masuk biasa...", function() {
                setModePulang(false);
                $.post('update_mode_absensi.php', {
                    status: 'nonaktif'
                });
            });
        }
    }

    function setModePulang(status) {
        isModePulangCepat = status;

        if (status) {
            $('#toggle-pulang-btn').addClass('active');
            $('#pulang-status-title').text('Pulang Cepat Aktif').css('color', '#d97706');
            $('#pulang-status-sub').text('Scan otomatis jam pulang');
            $('#pulang-zap-icon').css('color', 'var(--warning)');
            $('#pulang-icon-badge').css('background', 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)');
            speakText("Mode pulang cepat diaktifkan");
        } else {
            $('#toggle-pulang-btn').removeClass('active');
            $('#pulang-status-title').text('Mode Masuk Biasa').css('color', 'var(--navy)');
            $('#pulang-status-sub').text('Scan biasa/masuk');
            $('#pulang-zap-icon').css('color', 'var(--grey)');
            $('#pulang-icon-badge').css('background', 'linear-gradient(135deg, #64748b 0%, #475569 100%)');
            speakText("Kembali ke mode presensi normal");
        }
        renderIcons();
    }

    // --- TOGGLE TERMINAL ONLINE / OFFLINE ---
    function handleToggleTerminal() {
        let newStatus = (currentSystemStatus === 'buka') ? 'tutup' : 'buka';
        let labelSpin = (newStatus === 'buka') ? "Mengaktifkan Kamera Face AI..." : "Mematikan Kamera Face AI...";

        showActionSpinner("Sinkronisasi Terminal", labelSpin, function() {
            updateSystemStatus(newStatus);
        });
    }

    function updateSystemStatus(status) {
        currentSystemStatus = status;
        let isOpen = (status === 'buka');

        if (isOpen) {
            $('#toggle-btn').addClass('active');
            $('#badge-online').removeClass('offline');
            $('#status-text-online').text('FACE AI ONLINE');
            $('#switch-icon-badge').css('background', 'linear-gradient(135deg, #10b981 0%, #047857 100%)');
            $('#switch-wifi-icon').html('<i data-lucide="video" style="width: 18px; height: 18px;"></i>').css('color', 'var(--success)');
            $('#switch-status-title').text('Kamera AI Aktif');
            $('#switch-status-sub').text('Siap mendeteksi wajah');
            $('#scan-instruction-pill').removeClass('offline').text('HADAPKAN WAJAH KE DALAM BINGKAI KAMERA');
            $('#ui-closed').fadeOut(250);
            speakText("Sistem absensi wajah dibuka");
        } else {
            $('#toggle-btn').removeClass('active');
            $('#badge-online').addClass('offline');
            $('#status-text-online').text('FACE AI OFFLINE');
            $('#switch-icon-badge').css('background', 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)');
            $('#switch-wifi-icon').html('<i data-lucide="video-off" style="width: 18px; height: 18px;"></i>').css('color', 'var(--danger)');
            $('#switch-status-title').text('Non-Aktif');
            $('#switch-status-sub').text('Scan wajah ditolak');
            $('#scan-instruction-pill').addClass('offline').text('AKTIFKAN KONEKSI TERMINAL');
            $('#ui-result').fadeOut(200, () => $('#ui-closed').fadeIn(250));
            speakText("Sistem absensi wajah ditutup");
        }

        renderIcons();
        $.post('update_absensi_status.php', {
            status: status
        });
    }

    // --- FACE RECOGNITION AI ENGINE ---
    async function initFaceEngine() {
        try {
            $('#ai-engine-text').text('Memuat Model Neural AI...');
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
                faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
            ]);

            $('#ai-engine-text').text('Memuat Dataset Wajah...');
            await loadLabeledFaceDescriptors();

            await startFaceWebcam();
            modelsLoaded = true;
            startFaceDetectionLoop();
        } catch (err) {
            console.error('Face AI Init Error:', err);
            $('#ai-engine-text').text('Kamera / Model AI tidak tersedia');
        }
    }

    async function loadLabeledFaceDescriptors() {
        try {
            const resp = await fetch('get_face_descriptors.php');
            const dataset = await resp.json();

            if (!Array.isArray(dataset) || dataset.length === 0) {
                $('#ai-engine-text').text('Siap Mendeteksi (0 Dataset Wajah)');
                return;
            }

            const labeledDescriptors = [];
            for (const item of dataset) {
                if (item.descriptor && Array.isArray(item.descriptor) && item.descriptor.length === 128) {
                    const float32 = new Float32Array(item.descriptor);
                    // Label disimpan sebagai "role|uid_face|nama"
                    const labelKey = `${item.role}|${item.uid_face}|${item.nama}`;
                    labeledDescriptors.push(new faceapi.LabeledFaceDescriptors(labelKey, [float32]));
                }
            }

            if (labeledDescriptors.length > 0) {
                faceMatcher = new faceapi.FaceMatcher(labeledDescriptors, 0.48);
                $('#ai-engine-text').text(`AI Siap (${labeledDescriptors.length} Wajah Terdaftar)`);
            } else {
                $('#ai-engine-text').text('Dataset Wajah Kosong');
            }
        } catch (e) {
            $('#ai-engine-text').text('Standby Pemindai Wajah');
        }
    }

    async function startFaceWebcam() {
        const video = document.getElementById('face-video');
        if (!video) return;

        const stream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: 'user',
                width: {
                    ideal: 640
                },
                height: {
                    ideal: 480
                }
            },
            audio: false
        });
        video.srcObject = stream;
    }

    function startFaceDetectionLoop() {
        const video = document.getElementById('face-video');
        const canvas = document.getElementById('face-canvas');
        if (!video || !canvas) return;

        const options = new faceapi.TinyFaceDetectorOptions({
            inputSize: 224,
            scoreThreshold: 0.55
        });

        detectLoopTimer = setInterval(async () => {
            if (!modelsLoaded || isBusy || currentSystemStatus === 'tutup' || video.paused || video.ended) {
                return;
            }

            const displaySize = {
                width: video.clientWidth,
                height: video.clientHeight
            };
            if (displaySize.width === 0 || displaySize.height === 0) return;

            faceapi.matchDimensions(canvas, displaySize);

            const detection = await faceapi
                .detectSingleFace(video, options)
                .withFaceLandmarks()
                .withFaceDescriptor();

            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            if (detection) {
                const resized = faceapi.resizeResults(detection, displaySize);
                const box = resized.detection.box;

                // Gambar kotak deteksi wajah berwarna biru-cyan
                ctx.strokeStyle = '#38bdf8';
                ctx.lineWidth = 3;
                ctx.strokeRect(box.x, box.y, box.width, box.height);

                if (faceMatcher) {
                    const bestMatch = faceMatcher.findBestMatch(detection.descriptor);
                    if (bestMatch.label !== 'unknown') {
                        const parts = bestMatch.label.split('|');
                        const uidFace = parts[1] || '';
                        if (uidFace) {
                            submitFaceAttendance(uidFace);
                        }
                    } else {
                        $('#ai-engine-text').text('Wajah terdeteksi — belum terdaftar');
                    }
                }
            }
        }, 700);
    }

    function submitFaceAttendance(uidFace) {
        if (isBusy || currentSystemStatus === 'tutup') return;
        isBusy = true;

        if (voiceActive) scanSound.play().catch(() => {});

        $.ajax({
            url: 'proses_absen_face.php',
            type: 'POST',
            data: {
                uid_face: uidFace,
                override_day: selectedDay
            },
            dataType: 'json',
            success: function(res) {
                updateUIResult(res);
            },
            error: function() {
                isBusy = false;
            }
        });
    }

    // --- UPDATE UI RESULT SETELAH WAJAH DIKENALI ---
    function updateUIResult(res) {
        let isDitolak = (res.bg_type === 'danger');
        let isTerlambat = (res.bg_type === 'warning');
        let isSuccess = !isDitolak;

        let ringColor = 'var(--success)';
        let badgeBg = 'var(--success)';
        let badgeIcon = 'check-circle-2';

        if (isDitolak) {
            ringColor = 'var(--danger)';
            badgeBg = 'var(--danger)';
            badgeIcon = 'x-circle';
        } else if (isTerlambat) {
            ringColor = 'var(--warning)';
            badgeBg = 'var(--warning)';
            badgeIcon = 'alert-triangle';
        }

        $('#profile-ring').css('border-color', ringColor);
        $('#res-photo').attr('src', (res.foto ? res.foto : '../../assets/img/default.jpg') + '?v=' + Date.now());
        $('#res-name').text((res.nama || 'WAJAH TIDAK DIKENAL').toUpperCase());
        $('#res-role-badge')
            .removeClass('offline')
            .text(res.info || ((res.role || 'SISWA').toUpperCase()))
            .css('background', isDitolak ? 'linear-gradient(135deg, #EF4444, #DC2626)' : 'linear-gradient(135deg, #06b6d4, #0284c7)');

        $('#res-badge-icon').attr('data-lucide', badgeIcon);
        $('#res-badge-text').text(res.status_label || 'TEPAT WAKTU');
        $('#res-badge').css('background-color', badgeBg);
        $('#res-time').text(res.waktu || '');

        if (res.jam_in && res.jam_in !== '--:--') $('#res-jam-in').text(res.jam_in);
        if (res.jam_out && res.jam_out !== '--:--') $('#res-jam-out').text(res.jam_out);

        $('#ui-closed').hide();
        $('#ui-result').fadeIn(250);
        renderIcons();

        speakText(res.info || res.nama || 'Wajah dikenali');
        updateLiveLogTable(res, isSuccess, isTerlambat);
        refreshStats();

        if (resetTimer) clearTimeout(resetTimer);
        resetTimer = setTimeout(function() {
            $('#ui-result').fadeOut(300, function() {
                if (currentSystemStatus === 'tutup') {
                    $('#ui-closed').fadeIn(250);
                }
                isBusy = false;
            });
        }, 3800);
    }

    // --- TABEL RIWAYAT SCAN REALTIME ---
    function updateLiveLogTable(res, isSuccess, isTerlambat) {
        let statusColor = isSuccess ? (isTerlambat ? '#d97706' : 'var(--success)') : 'var(--danger)';
        let statusIcon = isSuccess ? (isTerlambat ? 'alert-triangle' : 'check-circle-2') : 'x-circle';
        let roleBg = (res.role || '').toLowerCase() === 'guru' ? '#1D4ED8' : '#0284c7';
        let roleIcon = (res.role || '').toLowerCase() === 'guru' ? 'user-check' : 'graduation-cap';

        let newRow = `
        <tr class="animate__animated animate__fadeInDown">
          <td style="color: var(--grey); padding: 7px 10px;">
            <div style="display: flex; align-items: center; gap: 4px;">
              <i data-lucide="clock" style="width: 11px; height: 11px;"></i>
              ${res.waktu}
            </div>
          </td>
          <td style="font-weight: 700; color: var(--navy); padding: 7px 10px;">${res.nama || 'Peserta'}</td>
          <td style="text-align: center; padding: 7px 10px;">
            <span style="color: ${statusColor}; font-weight: 700; font-size: 0.7rem; display: inline-flex; align-items: center; gap: 3px;">
              <i data-lucide="${statusIcon}" style="width: 11px; height: 11px;"></i>
              ${res.status_label || 'SCAN'}
            </span>
          </td>
          <td style="text-align: center; padding: 7px 10px;">
            <span class="badge-role-tag" style="background-color: ${roleBg};">
              <i data-lucide="${roleIcon}" style="width: 10px; height: 10px;"></i>
              ${res.role || 'Siswa'}
            </span>
          </td>
        </tr>`;

        recentLogs.unshift(newRow);
        if (recentLogs.length > 4) recentLogs.pop();

        $('#log-list-tbody').html(recentLogs.join(''));
        renderIcons();
    }

    // --- UPDATE CIRCULAR PROGRESS ---
    function setCircularProgress(circleId, textId, percent, color) {
        let circle = document.getElementById(circleId);
        let text = document.getElementById(textId);
        if (!circle || !text) return;

        let radius = 30;
        let circumference = 2 * Math.PI * radius;
        let strokeDashoffset = circumference - (percent / 100) * circumference;

        circle.style.strokeDashoffset = strokeDashoffset;
        if (color) circle.setAttribute('stroke', color);
        text.innerText = percent + '%';
    }

    // --- LOGIKA AUTO-SLIDER 3 KELAS ---
    function renderClassSlider() {
        let container = $('#class-list-container');
        if (!classListData || classListData.length === 0) {
            container.html('<p style="font-size: 0.78rem; color: #94a3b8; text-align: center; padding: 20px 0;">Belum ada data kelas.</p>');
            $('#slide-page-indicator').text('0 / 0');
            return;
        }

        let itemsPerPage = 3;
        let totalPages = Math.ceil(classListData.length / itemsPerPage);

        if (currentSlideGroupIndex >= totalPages) {
            currentSlideGroupIndex = 0;
        }

        let start = currentSlideGroupIndex * itemsPerPage;
        let pageItems = classListData.slice(start, start + itemsPerPage);

        let html = `<div class="class-slide-group animate__animated animate__fadeIn">`;
        pageItems.forEach(function(k) {
            let color = (k.hadir > 0) ? 'linear-gradient(90deg, #06b6d4 0%, #0284c7 100%)' : '#E2E8F0';
            html += `
            <div class="kelas-item-box">
                <div class="kelas-item-header">
                    <b style="font-size: 0.8rem; color: #1B2559;">Kelas ${k.nama_kelas}</b>
                    <span style="font-size: 0.75rem; font-weight: 800; color: #0284c7;">${k.hadir} / ${k.total}</span>
                </div>
                <div class="progress-bar-bg">
                    <div class="progress-bar-fill" style="width: ${k.percent}%; background: ${color};"></div>
                </div>
            </div>`;
        });
        html += `</div>`;

        container.html(html);
        $('#slide-page-indicator').text((currentSlideGroupIndex + 1) + ' / ' + totalPages);
    }

    function startClassAutoSlider() {
        if (slideIntervalTimer) clearInterval(slideIntervalTimer);
        slideIntervalTimer = setInterval(function() {
            if (classListData && classListData.length > 3) {
                let totalPages = Math.ceil(classListData.length / 3);
                currentSlideGroupIndex = (currentSlideGroupIndex + 1) % totalPages;
                renderClassSlider();
            }
        }, 5000);
    }

    // --- REFRESH STATISTIK DARI BACKEND ---
    function refreshStats() {
        $.getJSON('get_stats.php', function(d) {
            let sHadir = parseInt(d.siswa || 0);
            let gHadir = parseInt(d.guru || 0);
            let sTotal = parseInt(d.siswa_total || 100);
            let gTotal = parseInt(d.guru_total || 20);

            let lateCountSiswa = parseInt(d.terlambat_siswa || d.terlambat || 0);
            let tepatCountSiswa = parseInt(d.tepat_siswa || (sHadir - lateCountSiswa));
            let alpaCountSiswa = parseInt(d.alpa_siswa || (sTotal - sHadir));

            $('#count-siswa').text(sHadir);
            $('#count-guru').text(gHadir);
            $('#count-tepat').text(tepatCountSiswa < 0 ? 0 : tepatCountSiswa);
            $('#count-late').text(lateCountSiswa);
            $('#count-alpa').text(alpaCountSiswa < 0 ? 0 : alpaCountSiswa);

            let gPercent = gTotal ? Math.round((gHadir / gTotal) * 100) : 0;
            setCircularProgress('guru-progress-circle', 'guru-percent-text', gPercent, 'var(--success)');
            $('#guru-hadir-text').text(gHadir + ' Hadir');
            $('#guru-belum-text').text(Math.max(0, gTotal - gHadir) + ' Belum Absen');
            $('#guru-total-text').text(gTotal + ' Total Guru');

            let sPercent = sTotal ? Math.round((sHadir / sTotal) * 100) : 0;
            setCircularProgress('siswa-progress-circle', 'siswa-percent-text', sPercent, 'var(--warning)');
            $('#siswa-hadir-text').text(sHadir + ' Hadir');
            $('#siswa-belum-text').text(Math.max(0, sTotal - sHadir) + ' Belum Absen');
            $('#siswa-total-text').text(sTotal + ' Total Siswa (Aktif)');
        });

        $.getJSON('get_class_stats.php', function(res) {
            classListData = Array.isArray(res) ? res : [];
            renderClassSlider();
        });

        $.getJSON('get_class_pulang_stats.php', function(data) {
            let pContainer = $('#pulang-list-container');
            pContainer.empty();

            const icons = ['award', 'bookmark', 'sparkles', 'shield-check', 'star', 'compass'];

            if (data && data.length > 0) {
                data.forEach(function(item, index) {
                    let themeIndex = index % 6;
                    let chosenIcon = icons[index % icons.length];

                    pContainer.append(`
                        <div class="pulang-card-mini pulang-card-theme-${themeIndex}">
                            <div class="pulang-card-header">
                                <span class="pulang-card-title">Kelas ${item.nama_kelas}</span>
                                <i data-lucide="${chosenIcon}" style="width: 11px; height: 11px; opacity: 0.85;"></i>
                            </div>
                            <div style="display: flex; align-items: baseline; justify-content: space-between; margin-top: 3px;">
                                <span class="pulang-card-number">${item.pulang}</span>
                                <span class="pulang-card-sub">/ ${item.total} Siswa</span>
                            </div>
                        </div>
                    `);
                });
            } else {
                pContainer.html('<p style="font-size: 0.72rem; color: var(--grey); text-align: center; grid-column: span 2; padding: 10px 0;">Belum ada data kelas.</p>');
            }
            renderIcons();
        });

        $.getJSON('get_siswa_belum_absen.php', function(data) {
            let container = $('#list-belum-absen');
            container.empty();
            let totalBelum = 0;

            if (data && typeof data === 'object') {
                let isGrouped = !Array.isArray(data);

                if (isGrouped) {
                    let classKeys = Object.keys(data);
                    classKeys.forEach(function(kelas) {
                        let siswaList = data[kelas];
                        totalBelum += siswaList.length;

                        let groupHtml = `
                        <div class="kelas-group-box">
                            <div class="kelas-group-title">
                                <i data-lucide="school" style="width: 12px; height: 12px;"></i>
                                <span>KELAS ${kelas} (${siswaList.length})</span>
                            </div>`;

                        siswaList.forEach(function(item) {
                            let nama = item.nama || item;
                            let initial = nama.charAt(0).toUpperCase();
                            groupHtml += `
                            <div class="item-belum-absen">
                                <div class="avatar-initial">${initial}</div>
                                <div style="flex-grow: 1;">
                                    <div class="item-nama">${nama}</div>
                                </div>
                            </div>`;
                        });

                        groupHtml += `</div>`;
                        container.append(groupHtml);
                    });
                } else if (data.length > 0) {
                    totalBelum = data.length;
                    data.forEach(function(item) {
                        let nama = item.nama || item;
                        let kelas = item.kelas || '-';
                        let initial = nama.charAt(0).toUpperCase();
                        let html = `
                        <div class="item-belum-absen">
                            <div class="avatar-initial">${initial}</div>
                            <div style="flex-grow: 1;">
                                <div class="item-nama">${nama}</div>
                                <span style="font-size: 9px; color: var(--grey);">Kelas: ${kelas}</span>
                            </div>
                        </div>`;
                        container.append(html);
                    });
                }

                $('#badge-count-belum').text(totalBelum);
            }

            if (totalBelum === 0) {
                $('#badge-count-belum').text('0');
                container.html(`
                    <div style="display: flex; justify-content: center; padding: 12px 0;">
                        <div style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 50px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.25); color: var(--success); font-size: 0.72rem; font-weight: 700;">
                            <i data-lucide="check-circle-2" style="width: 14px; height: 14px;"></i>
                            <span>Semua siswa aktif sudah absen</span>
                        </div>
                    </div>
                `);
            }
            renderIcons();
        });
    }

    // --- FULLSCREEN TOGGLE SYSTEM MUTLAK ---
    function toggleFullscreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().then(() => {
                $('body').addClass('is-fullscreen');
                $('#mainSidebar, .sidebar, .main-sidebar, #sidebar').css('display', 'none');
            }).catch(err => {
                console.log("Fullscreen Error: ", err);
            });
        } else {
            document.exitFullscreen().then(() => {
                $('body').removeClass('is-fullscreen');
                $('#mainSidebar, .sidebar, .main-sidebar, #sidebar').css('display', '');
            });
        }
    }

    document.addEventListener('fullscreenchange', () => {
        if (!document.fullscreenElement) {
            $('body').removeClass('is-fullscreen');
            $('#mainSidebar, .sidebar, .main-sidebar, #sidebar').css('display', '');
        } else {
            $('body').addClass('is-fullscreen');
            $('#mainSidebar, .sidebar, .main-sidebar, #sidebar').css('display', 'none');
        }
    });

    // --- INITIALIZATION ---
    $(document).ready(function() {
        renderIcons();
        refreshStats();
        loadVoices();
        updateJadwalUI();
        startClassAutoSlider();
        initFaceEngine();

        setInterval(() => {
            let now = new Date();
            let jam = now.getHours().toString().padStart(2, '0');
            let menit = now.getMinutes().toString().padStart(2, '0');
            let detik = now.getSeconds().toString().padStart(2, '0');
            $('#clock-time').text(`${jam}:${menit}:${detik}`);
            if (!isBusy) $('#res-time').text(`${jam}:${menit}:${detik}`);

            if ($('#clock-date').text() === '-- --- ----') {
                $('#clock-date').text(now.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                }));
            }
        }, 1000);
    });
</script>

<?php include '../../includes/footer.php'; ?>