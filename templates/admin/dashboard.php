<?php $cur = '/admin'; require __DIR__ . '/_nav.php'; ?>
<?php $md = static fn (string $t): string => (string) preg_replace(['/\*\*(.+?)\*\*/', '/`(.+?)`/'], ['<strong>$1</strong>', '<code>$1</code>'], $e($t)); ?>
<div class="page-head">
  <div><h1>Übersicht</h1><p>Zustand Ihres Anmeldedienstes auf einen Blick.</p></div>
  <span class="badge">Version <?= $e($version) ?></span>
</div>
<?php if (!empty($changelog)): ?>
<section class="card mb-5 border-brand-300 dark:border-brand-700" aria-labelledby="changelog-h">
  <h2 id="changelog-h" class="font-semibold"><i class="bx bx-gift"></i> Neu in Version <?= $e($version) ?></h2>
  <?php foreach ($changelog as $c): ?>
  <h3 class="mt-3 text-sm font-semibold">Version <?= $e($c['version']) ?><?php if ($c['date'] !== ''): ?> <span class="font-normal text-slate-500">· <?= $e($c['date']) ?></span><?php endif; ?></h3>
  <ul class="mt-1 list-disc space-y-1 pl-5 text-sm">
    <?php foreach ($c['items'] as $it): ?><li><?= $md($it) ?></li><?php endforeach; ?>
  </ul>
  <?php endforeach; ?>
  <form method="post" action="/admin/changelog/seen" class="mt-4">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <button class="btn btn-primary" type="submit"><i class="bx bx-check"></i> Verstanden</button>
  </form>
</section>
<?php endif; ?>
<?php if (!empty($updateAvailable)): ?>
<p class="alert alert-ok mb-5" role="status" data-keep><i class="bx bx-cloud-download mt-0.5"></i> Version <?= $e($updateAvailable['version']) ?> ist verfügbar. <a class="link" href="/admin/update">Details und Installation</a></p>
<?php endif; ?>
<?php if ((int) $stats['clients'] === 0): ?>
<section class="card mb-5">
  <h2 class="section-title"><i class="bx bx-rocket"></i> Erste Schritte</h2>
  <ul class="checklist mt-2">
    <li><i class="bx bx-circle todo text-xl"></i><span class="flex-1">Erste Anwendung anbinden</span><a class="btn btn-primary btn-sm" href="/admin/apps/new">Assistent starten</a></li>
    <li><i class="bx bx-circle todo text-xl"></i><span class="flex-1">Aussehen und Texte anpassen</span><a class="btn btn-secondary btn-sm" href="/admin/branding">Branding</a></li>
    <li><i class="bx bx-circle todo text-xl"></i><span class="flex-1">Social Login einrichten (optional)</span><a class="btn btn-secondary btn-sm" href="/admin/social/new">Assistent starten</a></li>
  </ul>
</section>
<?php endif; ?>
<div class="grid grid-cols-2 gap-3 md:grid-cols-3">
  <?php foreach ([['Benutzer', 'users', 'bx-group', '/admin/users'], ['Gesperrt', 'locked', 'bx-lock-alt', '/admin/users?filter=locked'], ['Unverifiziert', 'unverified', 'bx-envelope', '/admin/users?filter=unverified'], ['Anwendungen', 'clients', 'bx-grid-alt', '/admin/apps'], ['Aktive Sitzungen', 'sessions', 'bx-devices', '/admin/audit?event=auth.login'], ['Fehlanmeldungen 24 h', 'failed24h', 'bx-error', '/admin/audit?event=auth.login_failed']] as [$l, $k, $i, $href]): ?>
  <a class="stat" href="<?= $e($href) ?>"><span class="stat-label"><i class="bx <?= $e($i) ?>"></i> <?= $e($l) ?></span><span class="stat-value block"><?= (int) $stats[$k] ?></span></a>
  <?php endforeach; ?>
</div>
<?php
$act = $activity ?? [];
$sumOk = array_sum(array_column($act, 'ok'));
$sumFail = array_sum(array_column($act, 'failed'));
$maxDay = max(1, ...array_map(static fn (array $d): int => $d['ok'] + $d['failed'], $act ?: [['ok' => 0, 'failed' => 0]]));
$n = max(1, count($act));
?>
<section class="card mt-5" aria-labelledby="act-h">
  <div class="flex flex-wrap items-baseline justify-between gap-2">
    <h2 id="act-h" class="section-title"><i class="bx bx-bar-chart-alt-2"></i> Anmeldungen, letzte <?= $n ?> Tage</h2>
    <p class="flex flex-wrap gap-3 text-xs text-slate-500"><span class="inline-flex items-center gap-1"><span class="inline-block h-2.5 w-2.5 rounded-sm bg-emerald-500"></span> Erfolgreich: <strong><?= (int) $sumOk ?></strong></span><span class="inline-flex items-center gap-1"><span class="inline-block h-2.5 w-2.5 rounded-sm bg-red-500"></span> Fehlgeschlagen: <strong><?= (int) $sumFail ?></strong></span></p>
  </div>
  <?php if ($sumOk + $sumFail === 0): ?>
  <div class="empty mt-3"><i class="bx bx-line-chart block text-3xl text-slate-300"></i><p>Noch keine Anmeldungen in diesem Zeitraum.</p></div>
  <?php else: ?>
  <svg class="mt-3 h-32 w-full" viewBox="0 0 <?= $n * 20 ?> 100" preserveAspectRatio="none" role="img" aria-label="Balkendiagramm: <?= (int) $sumOk ?> erfolgreiche und <?= (int) $sumFail ?> fehlgeschlagene Anmeldungen in <?= $n ?> Tagen. Die Zahlen stehen in der Tabelle darunter.">
    <line x1="0" y1="99.5" x2="<?= $n * 20 ?>" y2="99.5" class="stroke-slate-300 dark:stroke-slate-700" stroke-width="1" vector-effect="non-scaling-stroke"/>
    <?php foreach ($act as $i => $d):
        $hOk = $d['ok'] / $maxDay * 96; $hFail = $d['failed'] / $maxDay * 96; ?>
    <g>
      <title><?= $e($d['day']) ?>: <?= (int) $d['ok'] ?> erfolgreich, <?= (int) $d['failed'] ?> fehlgeschlagen</title>
      <?php if ($d['ok'] > 0): ?><rect x="<?= $i * 20 + 3 ?>" y="<?= round(99 - $hOk, 2) ?>" width="14" height="<?= round($hOk, 2) ?>" rx="1" class="fill-emerald-500"/><?php endif; ?>
      <?php if ($d['failed'] > 0): ?><rect x="<?= $i * 20 + 3 ?>" y="<?= round(99 - $hOk - $hFail, 2) ?>" width="14" height="<?= round($hFail, 2) ?>" rx="1" class="fill-red-500"/><?php endif; ?>
    </g>
    <?php endforeach; ?>
  </svg>
  <div class="mt-1 flex justify-between text-[11px] text-slate-400" aria-hidden="true"><span><?= $e(substr($act[0]['day'], 5)) ?></span><span>Maximum pro Tag: <?= (int) $maxDay ?></span><span><?= $e(substr($act[$n - 1]['day'], 5)) ?></span></div>
  <details class="mt-2 text-xs">
    <summary class="cursor-pointer text-slate-500">Zahlen als Tabelle (Datum in UTC)</summary>
    <div class="table-wrap mt-2"><table class="w-full text-left"><thead><tr><th class="py-1 pr-3">Tag</th><th class="pr-3">Erfolgreich</th><th>Fehlgeschlagen</th></tr></thead><tbody class="divide-y divide-slate-200 dark:divide-slate-800">
      <?php foreach (array_reverse($act) as $d): ?><tr><td class="py-1 pr-3 font-mono"><?= $e($d['day']) ?></td><td class="pr-3"><?= (int) $d['ok'] ?></td><td><?= (int) $d['failed'] ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </details>
  <?php endif; ?>
</section>
<section class="card mt-5">
  <h2 class="section-title"><i class="bx bx-list-check"></i> Letzte Ereignisse</h2>
  <?php $events = $events; require __DIR__ . '/_events.php'; ?>
  <a class="link mt-3 inline-block" href="/admin/audit">Alle Ereignisse</a>
</section>
