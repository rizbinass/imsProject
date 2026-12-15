<?php
declare(strict_types=1);
$withShell = $withShell ?? true;
$flashMessage = take_flash();
?>
<?php if ($withShell): ?>
    </section>
  </main>
</div>
<?php endif; ?>
<div id="toast" class="toast"></div>
<script src="<?= e(url('src/js/ui.js')) ?>"></script>
<?php if ($flashMessage): ?>
<script>
  toast(<?= json_encode($flashMessage['msg'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>, <?= $flashMessage['err'] ? 'true' : 'false' ?>);
</script>
<?php endif; ?>
</body>
</html>
