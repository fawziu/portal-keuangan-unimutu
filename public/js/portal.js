document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile sidebar drawer
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('appSidebar');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
        document.addEventListener('click', (event) => {
            if (window.innerWidth <= 960 && sidebar.classList.contains('open')) {
                if (!sidebar.contains(event.target) && !toggleBtn.contains(event.target)) {
                    sidebar.classList.remove('open');
                }
            }
        });
    }

    // 2. Rupiah preview helper on inputs with [data-rupiah-preview]
    document.querySelectorAll('input[data-rupiah-preview]').forEach((input) => {
        const targetId = input.getAttribute('data-rupiah-preview');
        const targetEl = document.getElementById(targetId);
        const updatePreview = () => {
            if (!targetEl) return;
            const val = parseFloat(input.value || '0');
            if (Number.isNaN(val)) {
                targetEl.textContent = 'Rp 0';
                return;
            }
            const formatted = new Intl.NumberFormat('id-ID', {
                maximumFractionDigits: 0,
            }).format(Math.abs(val));
            targetEl.textContent = (val < 0 ? '-Rp ' : 'Rp ') + formatted;
        };
        input.addEventListener('input', updatePreview);
        updatePreview();
    });

    // 3. Transfer source balance badge preview
    const dariKasSelect = document.getElementById('dari_kas_id');
    const transferBalanceHint = document.getElementById('transferBalanceHint');
    if (dariKasSelect && transferBalanceHint) {
        const updateSaldoHint = () => {
            const opt = dariKasSelect.options[dariKasSelect.selectedIndex];
            const saldo = opt ? opt.getAttribute('data-saldo') : null;
            if (saldo !== null) {
                const formatted = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(parseFloat(saldo));
                transferBalanceHint.textContent = 'Saldo tersedia pada kas asal: Rp ' + formatted;
            } else {
                transferBalanceHint.textContent = '';
            }
        };
        dariKasSelect.addEventListener('change', updateSaldoHint);
        updateSaldoHint();
    }

    // 4. Live Rekonsiliasi Kas: fetch saldo pembukuan + compute selisih
    const rekKasSelect = document.getElementById('rek_kas_account_id');
    const rekTanggal = document.getElementById('rek_tanggal');
    const rekSaldoBukuInput = document.getElementById('rek_saldo_pembukuan_display');
    const rekSaldoAktualInput = document.getElementById('rek_saldo_aktual');
    const rekSelisihDisplay = document.getElementById('rek_selisih_display');
    const rekStatusBadge = document.getElementById('rek_status_badge');

    if (rekKasSelect && rekTanggal && rekSaldoBukuInput && rekSaldoAktualInput) {
        let currentSaldoBuku = 0;

        const updateSelisih = () => {
            const aktual = parseFloat(rekSaldoAktualInput.value || '0');
            const selisih = (Number.isNaN(aktual) ? 0 : aktual) - currentSaldoBuku;
            const fmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.abs(selisih));
            const prefix = selisih < 0 ? '-Rp ' : (selisih > 0 ? '+Rp ' : 'Rp ');
            if (rekSelisihDisplay) {
                rekSelisihDisplay.textContent = prefix + fmt;
            }
            if (rekStatusBadge) {
                if (Math.abs(selisih) < 0.01) {
                    rekStatusBadge.textContent = 'COCOK';
                    rekStatusBadge.className = 'badge badge-cocok';
                } else {
                    rekStatusBadge.textContent = 'SELISIH';
                    rekStatusBadge.className = 'badge badge-selisih';
                }
            }
        };

        const fetchSaldoPembukuan = () => {
            const endpoint = rekKasSelect.getAttribute('data-endpoint');
            const kasId = rekKasSelect.value;
            const tanggal = rekTanggal.value;
            if (!endpoint || !kasId) return;

            const url = `${endpoint}?kas_account_id=${encodeURIComponent(kasId)}&tanggal=${encodeURIComponent(tanggal)}`;
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then((res) => res.json())
                .then((data) => {
                    currentSaldoBuku = parseFloat(data.saldo_pembukuan || 0);
                    rekSaldoBukuInput.value = data.formatted || 'Rp 0';
                    updateSelisih();
                })
                .catch(() => {});
        };

        rekKasSelect.addEventListener('change', fetchSaldoPembukuan);
        rekTanggal.addEventListener('change', fetchSaldoPembukuan);
        rekSaldoAktualInput.addEventListener('input', updateSelisih);
        fetchSaldoPembukuan();
    }

    // 5. Confirm delete forms
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || 'Yakin ingin menghapus data ini?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
});
