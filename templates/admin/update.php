<?php
$cur = '/admin/update'; require __DIR__ . '/_nav.php';
use Vylaris\Update\Markdown;
$ts = static fn (?int $t): string => $t ? $time(gmdate('Y-m-d H:i:s', $t)) : '–';
$checkErr = !empty($latest['error']) ? (string) $latest['error'] : '';
$broken = $pending || $locked;
$ready = $configured && $zip;
if (!$configured) { $state = ['bx-error-circle', 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300', 'Nicht eingerichtet', 'badge-err']; }
elseif (!$zip) { $state = ['bx-error-circle', 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300', 'ZIP-Erweiterung fehlt', 'badge-err']; }
elseif ($broken) { $state = ['bx-error', 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-200', 'Update unvollständig', 'badge-warn']; }
elseif ($available) { $state = ['bx-up-arrow-circle', 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300', 'Update verfügbar', 'badge-warn']; }
elseif ($checkErr !== '') { $state = ['bx-wifi-off', 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-200', 'Prüfung fehlgeschlagen', 'badge-warn']; }
else { $state = ['bx-check-circle', 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300', $latest ? 'Auf dem neuesten Stand' : 'Noch nicht geprüft', $latest ? 'badge-ok' : '']; }
$kindLabel = ['new' => 'Neu', 'changed' => 'Geändert', 'fixed' => 'Behoben', 'security' => 'Sicherheit', 'breaking' => 'Achtung', 'other' => 'Hinweis'];
?>
<div class="page-head">
  <div>
    <h1>Update</h1>
    <p>Neue Versionen aus GitHub-Releases prüfen, installieren und bei Bedarf zurückstellen.</p>
  </div>
</div>

<section class="card" aria-labelledby="upd-state">
  <div class="flex flex-wrap items-center gap-4">
    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl text-2xl <?= $e($state[1]) ?>"><i class="bx <?= $e($state[0]) ?>"></i></span>
    <div class="min-w-0 flex-1">
      <h2 id="upd-state" class="text-lg font-semibold">Version <span class="font-mono"><?= $e($current) ?></span></h2>
      <p class="mt-0.5"><span class="badge <?= $e($state[3]) ?>"><?= $e($state[2]) ?></span><?php if ($available): ?> <span class="ml-1 text-sm text-slate-500">Neu: <span class="font-mono"><?= $e($available['version']) ?></span></span><?php endif; ?></p>
    </div>
    <?php if ($ready): ?>
    <form method="post" action="/admin/update/check">
      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      <button class="btn btn-secondary" type="submit"><i class="bx bx-refresh"></i> Jetzt prüfen</button>
    </form>
    <?php endif; ?>
  </div>

  <dl class="mt-5 grid gap-3 border-t border-slate-200 pt-4 text-sm dark:border-slate-800 sm:grid-cols-3">
    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Quelle</dt>
      <dd class="mt-0.5 break-all"><?= $configured ? '<i class="bx bxl-github"></i> <span class="font-mono">' . $e($repo) . '</span>' : '<span class="text-red-500">nicht eingerichtet</span>' ?></dd>
      <?php if ($configured): ?><dd class="text-xs text-slate-500"><?= $private ? 'privat, Token hinterlegt' : 'öffentlich' ?></dd><?php endif; ?></div>
    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Zuletzt geprüft</dt>
      <dd class="mt-0.5"><?= $latest ? $ts((int) $latest['checked_at']) : 'noch nie' ?></dd>
      <?php if ($checkErr !== ''): ?><dd class="text-xs text-red-500"><?= $e($checkErr) ?></dd><?php endif; ?></div>
    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Letzte Installation</dt>
      <dd class="mt-0.5"><?= $last ? $ts((int) $last['at']) : 'noch keine' ?></dd></div>
  </dl>

  <?php if (!$configured): ?>
    <p class="alert alert-err mt-4"><i class="bx bx-info-circle mt-0.5"></i><span>Die Aktualisierung ist nicht eingerichtet. Die Quelle ist bewusst nicht über die Oberfläche änderbar. Sie wird ausschliesslich serverseitig in <code>config/config.php</code> im Block <code>update</code> festgelegt (<code>repo</code> = <code>besitzer/name</code>, bei privaten Repositories zusätzlich <code>token</code>). Siehe docs/UPDATE.md.</span></p>
  <?php elseif (!$zip): ?>
    <p class="alert alert-err mt-4"><i class="bx bx-info-circle mt-0.5"></i><span>Die PHP-Erweiterung <code>zip</code> fehlt – Updates sind auf diesem Server nicht möglich.</span></p>
  <?php elseif ($broken): ?>
    <p class="alert alert-warn mt-4" role="alert"><i class="bx bx-error mt-0.5"></i><span>Ein Update ist unvollständig (Wartungsmodus aktiv). <a class="link" href="/admin/update/finish">Update abschließen</a> oder unten zurückstellen.</span></p>
  <?php endif; ?>
</section>

<?php if ($available && $ready && !$broken): ?>
<section class="card mt-6" aria-labelledby="upd-new">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <h2 id="upd-new" class="text-lg font-semibold"><i class="bx bx-gift"></i> Version <?= $e($available['version']) ?> verfügbar</h2>
      <p class="mt-1 text-sm text-slate-500"><span class="font-mono"><?= $e($current) ?></span> <i class="bx bx-right-arrow-alt align-middle"></i> <span class="font-mono"><?= $e($available['version']) ?></span><?php if (!empty($available['published_at'])): ?> · veröffentlicht <?= $time((string) $available['published_at']) ?><?php endif; ?></p>
      <?php if (!empty($available['name']) && $available['name'] !== $available['tag']): ?><p class="mt-1 text-sm font-medium"><?= $e($available['name']) ?></p><?php endif; ?>
    </div>
    <?php if (!empty($available['html_url'])): ?><a class="btn btn-secondary btn-sm" href="<?= $e($available['html_url']) ?>" target="_blank" rel="noopener noreferrer"><i class="bx bxl-github"></i> Auf GitHub ansehen</a><?php endif; ?>
  </div>

  <?php if (!empty($available['notes'])): ?>
  <h3 class="mt-5 text-sm font-semibold">Was ist neu</h3>
  <div class="notes mt-2 max-h-96 overflow-auto rounded-lg border border-slate-200 px-4 py-3 dark:border-slate-800"><?= Markdown::block((string) $available['notes']) ?></div>
  <?php else: ?>
  <p class="mt-4 text-sm text-slate-500">Zu diesem Release gibt es keine Beschreibung.</p>
  <?php endif; ?>

  <h3 class="mt-5 text-sm font-semibold">So läuft die Installation ab</h3>
  <ol class="mt-2 space-y-2 text-sm text-slate-600 dark:text-slate-300">
    <li class="flex gap-2"><i class="bx bx-data mt-0.5 text-brand-600 dark:text-brand-300"></i><span><strong>Vorher:</strong> Datenbanksicherung anlegen – Migrationen werden nicht rückgängig gemacht.</span></li>
    <li class="flex gap-2"><i class="bx bx-archive-in mt-0.5 text-brand-600 dark:text-brand-300"></i><span>Betroffene Dateien werden gesichert, Archiv und PHP-Syntax geprüft.</span></li>
    <li class="flex gap-2"><i class="bx bx-wrench mt-0.5 text-brand-600 dark:text-brand-300"></i><span>Kurzer Wartungsmodus, Dateien werden ersetzt und Migrationen laufen.</span></li>
    <li class="flex gap-2"><i class="bx bx-undo mt-0.5 text-brand-600 dark:text-brand-300"></i><span>Scheitert etwas, werden die Dateien automatisch zurückgestellt.</span></li>
  </ol>
  <p class="alert alert-warn mt-4"><i class="bx bx-shield-quarter mt-0.5"></i><span>Die Änderungen stammen aus Ihrem Repository: prüfen Sie das Release, bevor Sie installieren.</span></p>
  <form method="post" action="/admin/update/install" class="mt-4" data-confirm="Update auf Version <?= $e($available['version']) ?> jetzt installieren? Das System ist währenddessen kurz nicht erreichbar.">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="version" value="<?= $e($available['version']) ?>">
    <button class="btn btn-primary" type="submit"><i class="bx bx-cloud-download"></i> Auf Version <?= $e($available['version']) ?> aktualisieren</button>
  </form>
</section>
<?php endif; ?>

<?php if ($history): ?>
<section class="card mt-6" aria-labelledby="upd-hist">
  <h2 id="upd-hist" class="text-lg font-semibold"><i class="bx bx-history"></i> Versionsverlauf</h2>
  <p class="mt-1 text-sm text-slate-500">Änderungen der installierten und früherer Versionen aus <code>CHANGELOG.md</code>.</p>
  <ol class="vtl mt-5">
    <?php foreach ($history as $i => $h): $isNow = version_compare($h['version'], $current, '=='); $open = $i === 0; ?>
    <li class="relative">
      <span class="vtl-dot <?= $isNow ? 'vtl-dot-now' : '' ?>"></span>
      <details <?= $open ? 'open' : '' ?>>
        <summary class="flex cursor-pointer flex-wrap items-center gap-2 text-sm">
          <span class="font-mono font-semibold">Version <?= $e($h['version']) ?></span>
          <?php if ($isNow): ?><span class="badge badge-ok">installiert</span><?php endif; ?>
          <?php if ($h['date'] !== ''): ?><span class="text-slate-500"><?= $e($h['date']) ?></span><?php endif; ?>
          <span class="text-xs text-slate-400"><?= count($h['items']) ?> Änderung<?= count($h['items']) === 1 ? '' : 'en' ?></span>
        </summary>
        <ul class="mt-2 space-y-1.5 text-sm">
          <?php foreach ($h['items'] as $it): [$k, $txt] = Markdown::classify($it); ?>
          <li class="flex gap-1"><span class="kind kind-<?= $e($k) ?> self-start"><?= $e($kindLabel[$k]) ?></span><span class="min-w-0"><?= Markdown::inline($txt) ?></span></li>
          <?php endforeach; ?>
        </ul>
      </details>
    </li>
    <?php endforeach; ?>
  </ol>
</section>
<?php endif; ?>

<?php if ($last): ?>
<?php $ls = match ($last['status']) { 'done' => ['Erfolgreich', 'badge-ok'], 'rolled_back' => ['Zurückgestellt', 'badge-warn'], default => ['Fehlgeschlagen', 'badge-err'] }; ?>
<section class="card mt-6">
  <h2 class="text-lg font-semibold"><i class="bx bx-time-five"></i> Letztes Update</h2>
  <p class="mt-2 flex flex-wrap items-center gap-2 text-sm"><span class="badge <?= $e($ls[1]) ?>"><?= $e($ls[0]) ?></span> <span class="font-mono"><?= $e($last['from']) ?> <i class="bx bx-right-arrow-alt align-middle"></i> <?= $e($last['to']) ?></span> <span class="text-slate-500">· <?= $ts((int) $last['at']) ?></span></p>
  <?php if (!empty($last['message'])): ?><p class="mt-2 text-sm text-slate-500"><?= $e($last['message']) ?></p><?php endif; ?>
  <?php if (!empty($last['migrations'])): ?><p class="mt-2 text-xs text-slate-500">Migrationen: <?= $e(implode(', ', $last['migrations'])) ?></p><?php endif; ?>
</section>
<?php endif; ?>

<?php if ($backups): ?>
<section class="card mt-6">
  <h2 class="text-lg font-semibold"><i class="bx bx-archive"></i> Sicherungen</h2>
  <p class="mt-1 text-sm text-slate-500">Die letzten Sicherungen der ersetzten Dateien (ohne Datenbank, Konfiguration und Schlüssel). Zurückstellen ändert die Datenbank nicht; Migrationen sind additiv, ältere Programmstände laufen damit in der Regel weiter.</p>
  <ul class="mt-3 divide-y divide-slate-200 text-sm dark:divide-slate-800">
    <?php foreach ($backups as $b): ?>
    <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
      <span class="min-w-0"><span class="block break-all font-mono"><?= $e($b['file']) ?></span><span class="text-xs text-slate-500"><?= $ts((int) $b['time']) ?> · <?= $e(number_format($b['size'] / 1024, 0, ',', "'")) ?> KB</span></span>
      <form method="post" action="/admin/update/rollback" data-confirm="Dateien aus dieser Sicherung wiederherstellen?">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="backup" value="<?= $e($b['file']) ?>">
        <button class="btn btn-secondary btn-sm" type="submit"><i class="bx bx-undo"></i> Zurückstellen</button>
      </form>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
