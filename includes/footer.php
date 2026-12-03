<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- SweetAlert2 & Canvas Confetti Plugin -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
    function confirmLogout() {
        Swal.fire({
            html: `
                <style>
                    .swal2-popup {
                        font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important;
                        border-radius: 24px !important;
                        padding: 24px 20px !important;
                        width: 340px !important;
                    }
                    .logout-icon-box {
                        width: 62px;
                        height: 62px;
                        background: #FEF2F2;
                        border: 2px solid #EF4444;
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        margin: 2px auto 14px;
                        box-shadow: 0 8px 20px rgba(239, 68, 68, 0.18);
                    }
                    .logout-icon-box i {
                        font-size: 32px;
                        color: #EF4444 !important;
                    }
                    .logout-title {
                        font-size: 17px;
                        font-weight: 700;
                        color: #1E293B;
                        margin-bottom: 6px;
                    }
                    .logout-text {
                        font-size: 12.5px;
                        color: #64748B;
                        line-height: 1.5;
                        margin-bottom: 16px;
                    }

                    .swal2-actions {
                        display: flex !important;
                        justify-content: center !important;
                        gap: 14px !important;
                        width: 100% !important;
                        margin-top: 10px !important;
                    }

                    .btn-logout-confirm {
                        background: linear-gradient(135deg, #EF4444, #DC2626) !important;
                        color: #FFFFFF !important;
                        border-radius: 12px !important;
                        padding: 10.5px 22px !important;
                        font-weight: 600 !important;
                        font-size: 13px !important;
                        border: none !important;
                        box-shadow: 0 6px 18px rgba(239, 68, 68, 0.35) !important;
                        cursor: pointer !important;
                        margin: 0 !important;
                        transition: all 0.2s ease !important;
                    }

                    .btn-logout-confirm:hover {
                        transform: translateY(-2px);
                        box-shadow: 0 8px 22px rgba(239, 68, 68, 0.45) !important;
                    }

                    .btn-logout-cancel {
                        background: #F1F5F9 !important;
                        color: #64748B !important;
                        border-radius: 12px !important;
                        padding: 10.5px 22px !important;
                        font-weight: 600 !important;
                        font-size: 13px !important;
                        border: none !important;
                        cursor: pointer !important;
                        margin: 0 !important;
                        transition: all 0.2s ease !important;
                    }

                    .btn-logout-cancel:hover {
                        background: #E2E8F0 !important;
                        color: #334155 !important;
                    }
                </style>
                <div class="logout-icon-box">
                    <i class="mdi mdi-logout-variant"></i>
                </div>
                <div class="logout-title">Konfirmasi Keluar</div>
                <p class="logout-text">Apakah Anda yakin ingin mengakhiri sesi dan keluar dari sistem?</p>
            `,
            showCancelButton: true,
            confirmButtonText: 'Ya, Keluar',
            cancelButtonText: 'Batal',
            customClass: {
                confirmButton: 'btn-logout-confirm',
                cancelButton: 'btn-logout-cancel'
            },
            buttonsStyling: false,
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                // Stage 1: Dual-Ring Spinner (Merah ke Hijau)
                Swal.fire({
                    title: '',
                    html: `
                        <style>
                            .swal2-popup {
                                font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important;
                                border-radius: 24px !important;
                                padding: 22px 18px !important;
                                width: 310px !important;
                            }
                            .dual-ring-wrapper {
                                position: relative;
                                width: 60px;
                                height: 60px;
                                margin: 6px auto 14px;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                            }
                            .ring-outer {
                                position: absolute;
                                width: 100%;
                                height: 100%;
                                border: 4px solid rgba(239, 68, 68, 0.15);
                                border-top-color: #EF4444;
                                border-right-color: #F59E0B;
                                border-bottom-color: #10B981;
                                border-radius: 50%;
                                animation: ringRotate 0.9s linear infinite;
                            }
                            .ring-inner {
                                position: absolute;
                                width: 68%;
                                height: 68%;
                                border: 3.5px solid rgba(16, 185, 129, 0.15);
                                border-top-color: #10B981;
                                border-left-color: #EF4444;
                                border-radius: 50%;
                                animation: ringRotateReverse 0.7s linear infinite;
                            }
                            .ring-icon {
                                font-size: 22px;
                                color: #EF4444;
                                animation: colorMorph 1.2s infinite alternate;
                            }
                            @keyframes ringRotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                            @keyframes ringRotateReverse { 0% { transform: rotate(0deg); } 100% { transform: rotate(-360deg); } }
                            @keyframes colorMorph { 0% { color: #EF4444; } 50% { color: #F59E0B; } 100% { color: #10B981; } }
                            .spin-title { font-size: 15px; font-weight: 700; color: #1E293B; margin-bottom: 2px; }
                            .spin-sub { font-size: 12px; color: #64748B; font-weight: 400; }
                        </style>
                        <div class="dual-ring-wrapper">
                            <div class="ring-outer"></div>
                            <div class="ring-inner"></div>
                            <i class="mdi mdi-logout ring-icon"></i>
                        </div>
                        <div class="spin-title">Menutup Sesi</div>
                        <div class="spin-sub">Membersihkan data login...</div>
                    `,
                    showConfirmButton: false,
                    allowOutsideClick: false,
                    timer: 1100
                }).then(() => {
                    // Confetti Burst
                    if (typeof confetti === 'function') {
                        confetti({
                            particleCount: 75,
                            spread: 65,
                            origin: {
                                y: 0.65
                            },
                            colors: ['#10B981', '#EF4444', '#F59E0B', '#536DFE']
                        });
                    }

                    // Stage 2: Checkmark Hijau Neon & Lempar ke index.php via logout.php
                    Swal.fire({
                        html: `
                            <style>
                                .swal2-popup {
                                    font-family: 'Plus Jakarta Sans', 'Poppins', sans-serif !important;
                                    border-radius: 24px !important;
                                    padding: 22px 18px !important;
                                    width: 310px !important;
                                }
                                .green-check-box {
                                    width: 62px;
                                    height: 62px;
                                    background: #ECFDF5;
                                    border: 2px solid #10B981;
                                    border-radius: 50%;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    margin: 4px auto 14px;
                                    animation: popCheck 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                                }
                                .green-check-box i {
                                    font-size: 36px;
                                    color: #10B981 !important;
                                    filter: drop-shadow(0 2px 4px rgba(16, 185, 129, 0.3));
                                }
                                @keyframes popCheck { 0% { transform: scale(0.4); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
                                .alert-green-title { font-size: 17px; font-weight: 700; color: #1E293B; margin-bottom: 4px; }
                                .succ-text { font-size: 12.5px; color: #64748B; line-height: 1.5; }
                            </style>
                            <div class="green-check-box">
                                <i class="mdi mdi-check-circle"></i>
                            </div>
                            <div class="alert-green-title">Berhasil Keluar!</div>
                            <p class="succ-text">Sampai jumpa kembali!</p>
                        `,
                        showConfirmButton: false,
                        timer: 1200,
                        allowOutsideClick: false
                    }).then(() => {
                        localStorage.removeItem('sidebarScrollPosition');
                        // LEMPAR KE INDEX.PHP VIA LOGOUT.PHP
                        window.location.href = '<?= $base_url ?>logout.php?redirect=index.php';
                    });
                });
            }
        });
    }
</script>

</body>

</html>