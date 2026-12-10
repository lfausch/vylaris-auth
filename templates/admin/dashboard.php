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
<section class="card mt-5">
  <h2 class="section-title"><i class="bx bx-list-check"></i> Letzte Ereignisse</h2>
  <?php $events = $events; require __DIR__ . '/_events.php'; ?>
  <a class="link mt-3 inline-block" href="/admin/audit">Alle Ereignisse</a>
</section>
