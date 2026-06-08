/* =====================================================================
   Perpus Admin — perilaku antarmuka
   Vanilla JavaScript: toggle sidebar, modal tambah/ubah, konfirmasi
   hapus, dan notifikasi (toast).
   ===================================================================== */
(function () {
    'use strict';

    var app = document.getElementById('app');

    /* ---------- Sidebar ---------- */
    var toggle  = document.getElementById('sidebarToggle');
    var overlay = document.getElementById('sidebarOverlay');
    var wide    = window.matchMedia('(min-width: 1025px)');

    if (toggle) {
        toggle.addEventListener('click', function () {
            if (wide.matches) {
                app.classList.toggle('nav-collapsed');
            } else {
                app.classList.toggle('nav-open');
            }
        });
    }
    if (overlay) {
        overlay.addEventListener('click', function () { app.classList.remove('nav-open'); });
    }

    /* ---------- Modal ---------- */
    function openModal(sel) {
        var m = document.querySelector(sel);
        if (m) {
            m.classList.add('open');
            var first = m.querySelector('input:not([type=hidden]), select, textarea');
            if (first) { setTimeout(function () { first.focus(); }, 60); }
        }
    }
    function closeModal(m) { if (m) { m.classList.remove('open'); } }

    // Tombol pembuka modal (Tambah / Ubah)
    document.querySelectorAll('[data-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var modal = document.querySelector(btn.dataset.open);
            if (!modal) { return; }
            var form = modal.querySelector('form');
            var mode = btn.dataset.mode || 'create';

            if (form) {
                form.reset();
                var actionInput = form.querySelector('[name="_action"]');
                if (actionInput) { actionInput.value = mode; }

                // Judul modal mengikuti mode
                var titleEl = modal.querySelector('[data-title]');
                if (titleEl) {
                    titleEl.textContent = (mode === 'edit')
                        ? (modal.dataset.titleEdit || 'Ubah Data')
                        : (modal.dataset.titleCreate || 'Tambah Data');
                }

                // Isi nilai untuk mode ubah
                if (btn.dataset.values) {
                    try {
                        var vals = JSON.parse(btn.dataset.values);
                        Object.keys(vals).forEach(function (k) {
                            var input = form.querySelector('[name="' + k + '"]');
                            if (input) { input.value = vals[k] === null ? '' : vals[k]; }
                        });
                    } catch (e) { /* abaikan */ }
                }
            }
            openModal(btn.dataset.open);
        });
    });

    // Penutup modal: tombol [data-close], klik latar, tombol Esc
    document.querySelectorAll('[data-close]').forEach(function (b) {
        b.addEventListener('click', function () { closeModal(b.closest('.modal-backdrop')); });
    });
    document.querySelectorAll('.modal-backdrop').forEach(function (bd) {
        bd.addEventListener('mousedown', function (ev) { if (ev.target === bd) { closeModal(bd); } });
    });
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.open').forEach(closeModal);
        }
    });

    /* ---------- Konfirmasi (hapus / aksi sensitif) ---------- */
    var confirmModal = document.getElementById('confirmModal');
    var confirmText  = document.getElementById('confirmText');
    var confirmOk    = document.getElementById('confirmOk');
    var pendingForm  = null;

    document.querySelectorAll('form.js-confirm').forEach(function (f) {
        f.addEventListener('submit', function (ev) {
            if (f.dataset.confirmed === '1') { return; }
            ev.preventDefault();
            pendingForm = f;
            if (confirmText) { confirmText.textContent = f.dataset.confirm || 'Yakin ingin melanjutkan?'; }
            openModal('#confirmModal');
        });
    });
    if (confirmOk) {
        confirmOk.addEventListener('click', function () {
            if (pendingForm) {
                pendingForm.dataset.confirmed = '1';
                closeModal(confirmModal);
                pendingForm.submit();
            }
        });
    }
    if (confirmModal) {
        confirmModal.addEventListener('mousedown', function (ev) {
            if (ev.target === confirmModal) { pendingForm = null; }
        });
    }

    /* ---------- Toast otomatis hilang ---------- */
    document.querySelectorAll('.toast').forEach(function (t) {
        var kill = function () {
            t.classList.add('hide');
            setTimeout(function () { t.remove(); }, 240);
        };
        t.addEventListener('click', kill);
        setTimeout(kill, 4200);
    });
})();
