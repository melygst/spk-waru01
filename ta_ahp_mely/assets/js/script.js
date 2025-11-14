document.addEventListener('DOMContentLoaded', function() {
    /**
     * Fungsi untuk menyembunyikan alert secara otomatis setelah beberapa detik.
     */
    function autoHideAlerts() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            // Jangan sembunyikan alert error agar pengguna bisa membacanya
            if (!alert.classList.contains('alert-danger')) {
                setTimeout(() => {
                    fadeOutAndRemove(alert);
                }, 5000);
            }
        });
    }

    /**
     * Fungsi untuk efek fade out lalu menghapus elemen.
     * @param {HTMLElement} el - Elemen yang akan dianimasikan.
     */
    function fadeOutAndRemove(el) {
        if (!el) return;
        el.style.transition = 'opacity 0.5s ease';
        el.style.opacity = '0';
        setTimeout(() => {
            el.remove();
        }, 500);
    }

    // Panggil fungsi auto-hide saat halaman dimuat
    autoHideAlerts();

    // --- Event Delegation untuk Aksi Umum ---
    document.body.addEventListener('click', function(e) {
        // Konfirmasi untuk link/tombol dengan class .confirm-action
        const confirmTrigger = e.target.closest('.confirm-action');
        if (confirmTrigger) {
            e.preventDefault();
            const message = confirmTrigger.dataset.confirmMessage || 'Apakah Anda yakin ingin melanjutkan aksi ini?';
            if (confirm(message)) {
                window.location.href = confirmTrigger.href;
            }
        }

        // Tombol untuk menutup alert
        const alertCloseButton = e.target.closest('.alert-close');
        if (alertCloseButton) {
            fadeOutAndRemove(alertCloseButton.parentElement);
        }

        // Toggle sidebar untuk mobile
        const sidebarToggler = e.target.closest('.sidebar-toggle');
        if (sidebarToggler) {
            document.querySelector('.sidebar').classList.toggle('active');
        }
    });

    // --- Validasi Form ---
    document.body.addEventListener('submit', function(e) {
        if (e.target.tagName === 'FORM') {
            const form = e.target;
            if (form.checkValidity() === false) {
                e.preventDefault();
                e.stopPropagation();
                alert('Mohon lengkapi semua field yang wajib diisi dengan benar!');
            }
            form.classList.add('was-validated');
        }
    });
});

/**
 * Fungsi untuk mencetak area tertentu dari halaman.
 * @param {string} areaId - ID dari elemen yang akan dicetak.
 */
function printReport(areaId = 'printArea') {
    const printArea = document.getElementById(areaId);
    if (!printArea) {
        console.error('Elemen dengan ID ' + areaId + ' tidak ditemukan.');
        return;
    }
    window.print();
}

/**
 * Fungsi untuk mengekspor tabel HTML ke file Excel.
 * @param {string} tableId - ID dari tabel yang akan diekspor.
 * @param {string} filename - Nama file Excel yang akan dihasilkan.
 */
function exportExcel(tableId, filename = 'data.xls') {
    const table = document.getElementById(tableId);
    if (!table) {
        console.error('Tabel dengan ID ' + tableId + ' tidak ditemukan.');
        return;
    }
    const html = table.outerHTML;
    const blob = new Blob(['\ufeff', html], {
        type: 'application/vnd.ms-excel'
    });

    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
}