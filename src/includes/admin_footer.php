    </div><!-- Menutup div admin-content -->
</div><!-- Menutup div admin-main -->

</div><!-- Menutup wrapper utama admin (adminWrapper) -->

<!-- Memanggil Bootstrap JavaScript Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Menambahkan event klik pada tombol sidebarToggle jika elemen ditemukan
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    // Menambah atau menghapus class collapsed pada sidebar
    document.getElementById('adminSidebar').classList.toggle('collapsed');
});
</script>

<!-- Menutup tag body -->
</body>

<!-- Menutup dokumen HTML -->
</html>
<?php
// Mengirim seluruh output buffer ke browser dan mengakhiri buffering
ob_end_flush();
?>