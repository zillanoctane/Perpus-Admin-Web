<?php /* includes/footer.php — penutup kerangka + komponen global. */ ?>
        </main>
    </div><!-- /.main -->
</div><!-- /.app -->

<!-- Notifikasi -->
<div class="toaster" id="toaster">
    <?php foreach (take_flashes() as $f):
        $tIcon = $f['type'] === 'success' ? 'check' : ($f['type'] === 'error' ? 'alert' : 'clock'); ?>
        <div class="toast toast-<?= e($f['type']) ?>"><?= icon($tIcon) ?> <span><?= e($f['message']) ?></span></div>
    <?php endforeach; ?>
</div>

<!-- Konfirmasi aksi -->
<div class="modal-backdrop" id="confirmModal">
    <div class="modal modal-sm">
        <div class="modal-head">
            <div class="modal-ic danger"><?= icon('alert', 20) ?></div>
            <div>
                <h3>Konfirmasi</h3>
                <p class="modal-sub" id="confirmText">Yakin ingin melanjutkan?</p>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-ghost" data-close>Batal</button>
            <button type="button" class="btn btn-danger-ghost" id="confirmOk"><?= icon('trash', 16) ?> Ya, Hapus</button>
        </div>
    </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
