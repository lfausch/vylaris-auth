<?php
$cur = '/admin/health'; require __DIR__ . '/_nav.php';
$icons = ['ok' => ['bxs-check-circle', 'done'], 'warn' => ['bxs-error', 'text-amber-500'], 'err' => ['bxs-x-circle', 'text-red-500'], 'info' => ['bx-info-circle', 'text-slate-400']];
$groups = [];
foreach ($checks as $c) { $groups[$c['group']][] = $c; }
?>
<div class="page-head">
  <div><h1>Systemstatus</h1><p>Prüft Umgebung, Dateirechte, Schlüssel, Mailversand und Wartung.</p></div>
  <span class="badge <?= $bad ? 'badge-err' : ($warn ? 'badge-warn' : 'badge-ok') ?>"><?= $bad ? $bad . ' Fehler' : ($warn ? $warn . ' Hinweise' : 'Alles in Ordnung') ?></span>
</div>
<div class="grid gap-5 md:grid-cols-2">
<?php foreach ($groups as $name => $items): ?>
  <section class="card">
    <h2 class="section-title"><?= $e($name) ?></h2>
    <ul class="checklist mt-2">
      <?php foreach ($items as $c): [$ico, $cls] = $icons[$c['state']] ?? $icons['info']; ?>
      <li><i class="bx <?= $e($ico) ?> text-xl <?= $e($cls) ?>"></i><span class="flex-1"><?= $e($c['label']) ?></span><span class="text-right text-xs text-slate-500"><?= $e($c['detail']) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endforeach; ?>
</div>
<section class="card mt-5">
  <h2 class="section-title"><i class="bx bx-send"></i> Tests</h2>
  <p class="mt-1 text-sm text-slate-500">Sendet eine Testmail an Ihre Adresse bzw. ein Test-Ereignis an den konfigurierten Webhook (<code>webhooks.url</code>, optional <code>webhooks.secret</code> für die Signatur im Header <code>X-Vylaris-Signature</code>).</p>
  <div class="mt-3 flex flex-wrap gap-2">
    <form method="post" action="/admin/health/testmail"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><button class="btn btn-secondary" type="submit"><i class="bx bx-envelope"></i> Testmail senden</button></form>
    <form method="post" action="/admin/health/testwebhook"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><button class="btn btn-secondary" type="submit"<?= $webhookEnabled ? '' : ' disabled' ?>><i class="bx bx-link-external"></i> Test-Webhook senden</button></form>
  </div>
</section>
