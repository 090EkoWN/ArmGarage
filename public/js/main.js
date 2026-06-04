// public/js/main.js — Bengkel Ardians

document.addEventListener('DOMContentLoaded', () => {

    // ---- Auto-dismiss flash alerts ----
    setTimeout(() => {
        document.querySelectorAll('.alert.alert-dismissible').forEach(el => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
            bsAlert?.close();
        });
    }, 4500);

    // ---- Booking: live total price ----
    const serviceBoxes = document.querySelectorAll('.service-checkbox');
    const totalEl      = document.getElementById('bookingTotal');
    if (serviceBoxes.length && totalEl) {
        const fmt = n => 'Rp ' + Number(n).toLocaleString('id-ID');
        const recalc = () => {
            let total = 0;
            serviceBoxes.forEach(cb => {
                if (cb.checked) total += parseFloat(cb.dataset.price || 0);
            });
            totalEl.textContent = fmt(total);
            const wrapEl = document.getElementById('bookingTotalWrap');
            if (wrapEl) wrapEl.classList.toggle('d-none', total === 0);
        };
        serviceBoxes.forEach(cb => cb.addEventListener('change', recalc));
        recalc();
    }

    // ---- Image preview on file input ----
    document.querySelectorAll('input[type="file"][data-preview]').forEach(inp => {
        const previewId = inp.dataset.preview;
        inp.addEventListener('change', () => {
            const file = inp.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = e => {
                const img = document.getElementById(previewId);
                if (img) { img.src = e.target.result; img.classList.remove('d-none'); }
            };
            reader.readAsDataURL(file);
        });
    });

    // ---- Confirm delete ----
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', e => {
            if (!confirm(el.dataset.confirm || 'Yakin ingin menghapus?')) e.preventDefault();
        });
    });

    // ---- Status auto-refresh (user status page) ----
    if (document.getElementById('statusAutoRefresh')) {
        let countdown = 30;
        const countEl = document.getElementById('refreshCountdown');
        const interval = setInterval(() => {
            countdown--;
            if (countEl) countEl.textContent = countdown;
            if (countdown <= 0) { clearInterval(interval); location.reload(); }
        }, 1000);
    }

    // ---- Sidebar toggle persist ----
    const sidebar = document.getElementById('adminSidebar');
    const toggle  = document.getElementById('sidebarToggle');
    if (sidebar && toggle) {
        const saved = localStorage.getItem('sidebarCollapsed');
        if (saved === '1') sidebar.classList.add('collapsed');
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed') ? '1' : '0');
        });
    }

    // ---- QR Code copy string ----
    document.querySelectorAll('[data-copy]').forEach(btn => {
        btn.addEventListener('click', () => {
            navigator.clipboard.writeText(btn.dataset.copy).then(() => {
                const orig = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2"></i> Tersalin!';
                btn.classList.add('btn-success');
                setTimeout(() => { btn.innerHTML = orig; btn.classList.remove('btn-success'); }, 2000);
            });
        });
    });

    // ---- Booking date: disable past dates ----
    const dateInput = document.getElementById('tanggal_servis');
    if (dateInput) {
        const today = new Date();
        today.setDate(today.getDate() + 1); // min besok
        dateInput.min = today.toISOString().split('T')[0];
    }

});
