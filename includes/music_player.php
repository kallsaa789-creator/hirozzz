<?php
/** Pemutar musik latar mengambang. Tampil hanya bila ada sumber musik (lihat music_config()). */
$mc = music_config();
if (!$mc) return;
?>
<div class="mp" id="musicPlayer"
     data-type="<?= e($mc['type']) ?>"
     data-src="<?= e($mc['src'] ?? '') ?>"
     data-vid="<?= e($mc['vid'] ?? '') ?>">
  <button class="mp-toggle" type="button" id="mpToggle" aria-label="Putar atau jeda musik">
    <span class="mp-disc"><i></i></span>
    <span class="mp-icon mp-i-play"><?= icon('play', 16) ?></span>
    <span class="mp-icon mp-i-pause"><?= icon('pause', 16) ?></span>
  </button>
  <div class="mp-meta">
    <b><?= e($mc['title']) ?></b>
    <span id="mpState">Ketuk untuk memutar</span>
  </div>
  <span class="mp-eq" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
  <button class="mp-mute" type="button" id="mpMute" aria-label="Bisukan"><span class="v-on"><?= icon('volume', 18) ?></span><span class="v-off"><?= icon('volume-x', 18) ?></span></button>
  <input class="mp-vol" id="mpVol" type="range" min="0" max="100" value="55" aria-label="Volume">
</div>
<?php if ($mc['type'] === 'youtube'): ?><div id="ytHolder" class="yt-holder" aria-hidden="true"></div><?php endif; ?>
<script src="<?= url('assets/js/music.js') ?>"></script>
