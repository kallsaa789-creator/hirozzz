    </main>
  </div>
</div>

<dialog class="confirm" id="confirmDialog">
  <div class="confirm-body">
    <div class="confirm-ico"><?= icon('trash', 22) ?></div>
    <h3>Konfirmasi penghapusan</h3>
    <p id="confirmText">Yakin ingin menghapus data ini?</p>
  </div>
  <div class="confirm-actions">
    <button type="button" class="btn btn-ghost" id="confirmNo">Batal</button>
    <button type="button" class="btn btn-danger" id="confirmYes">Ya, hapus</button>
  </div>
</dialog>

<div class="lightbox" id="lightbox" hidden>
  <button class="lightbox-x" aria-label="Tutup"><?= icon('x', 26) ?></button>
  <img src="" alt="">
</div>

<dialog class="vdlg" id="videoDialog" aria-label="Pemutar video">
  <div class="vdlg-head">
    <div><b id="vdTitle">Video</b><span id="vdPlat"></span></div>
    <a class="btn btn-ghost btn-sm" id="vdOpen" href="#" target="_blank" rel="noopener noreferrer"><?= icon('link', 16) ?> Buka di aplikasi asli</a>
    <button type="button" class="icon-btn" id="vdClose" aria-label="Tutup"><?= icon('x', 20) ?></button>
  </div>
  <div class="vdlg-stage" id="vdStage"></div>
</dialog>

<?php require __DIR__ . '/music_player.php'; ?>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
