<?php
// lms/siswa/footer.php

// Pengecekan Aman: Ambil nama_sekolah jika belum terdefinisi dari header.php
if (!isset($nama_sekolah)) {
    if (isset($conn)) {
        $q_sec = mysqli_query($conn, "SELECT nama_sekolah FROM setting_sekolah LIMIT 1");
        $d_sec = $q_sec ? mysqli_fetch_array($q_sec) : null;
        $nama_sekolah = !empty($d_sec['nama_sekolah']) ? $d_sec['nama_sekolah'] : "SMA Garuda Nusantara";
    } else {
        $nama_sekolah = "SMA Garuda Nusantara";
    }
}
?>
</main>

<!-- FOOTER LMS -->
<footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500 mt-auto">
    <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
        <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($nama_sekolah); ?>. All rights reserved.</p>
        <div class="flex items-center gap-3 text-[11px] font-semibold text-slate-400">
            <span class="flex items-center gap-1 bg-slate-100 text-emerald-700 px-2.5 py-0.5 rounded-full border border-slate-200">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> LMS Mobile v2.4.0
            </span>
            <span>&bull;</span>
            <span class="text-slate-500 hover:text-emerald-600 transition">Integrated Presensi System</span>
        </div>
    </div>
</footer>

</body>

</html>