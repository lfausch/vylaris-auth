<?php
$cur = '/admin/audit'; require __DIR__ . '/_nav.php';
$params = array_filter(['event' => $event, 'user' => $uid, 'from' => $from, 'to' => $to, 'text' => $text], static fn ($v) => $v !== '' && $v !== null);
$url = static fn (array $over): string => '/admin/audit' . (($p = array_filter(array_merge($params, $over), static fn ($v) => $v !== '' && $v !== null)) ? '?' . http_build_query($p, '', '&amp;') : '');
$quick = ['auth.login_failed' => 'Fehlanmeldungen', 'auth.login' => 'Anmeldungen', 'admin.*' => 'Admin-Aktionen', 'mfa.*' => 'Zwei-Faktor', 'oidc.*' => 'OIDC', 'authz.denied' => 'Verweigert'];
$chips = [];
if ($event !== '') { $chips['event'] = 'Ereignis: ' . $event; }
if ($uid !== null) { $chips['user'] = 'Benutzer: ' . $uid; }
if ($from !== '') { $chips['from'] = 'Ab ' . $from; }
if ($to !== '') { $chips['to'] = 'Bis ' . $to; }
if ($text !== '') { $chips['text'] = 'Text: ' . $text; }
?>
<section class="card">
  <div class="page-head !mb-0">
    <div><h1>Audit-Log</h1><p>Sicherheitsrelevante Ereignisse, neueste zuerst (max. 200 Treffer).</p></div>
    <a class="btn btn-secondary" href="/admin/audit/export.csv<?= $params ? '?' . http_build_query($params, '', '&amp;') : '' ?>"><i class="bx bx-download"></i> CSV-Export</a>
  </div>
  <div class="mt-4 flex flex-wrap gap-2" aria-label="Schnellfilter">
    <?php foreach ($quick as $ev => $label): ?>
    <a class="badge <?= $event === $ev ? 'badge-ok' : '' ?> hover:underline" href="<?= $url(['event' => $ev]) ?>"><?= $e($label) ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" action="/admin/audit" class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-6">
    <input class="input lg:col-span-2" type="search" name="text" value="<?= $e($text) ?>" placeholder="Volltext (Ereignis, IP, Details …)" maxlength="100" aria-label="Volltext">
    <input class="input" name="event" value="<?= $e($event) ?>" placeholder="Ereignis oder admin.*" maxlength="81" aria-label="Ereignis">
    <input class="input" name="user" value="<?= $e($uid ?? '') ?>" placeholder="Benutzer-ID" inputmode="numeric" aria-label="Benutzer-ID">
    <input class="input" type="date" name="from" value="<?= $e($from) ?>" aria-label="Von Datum (UTC)" title="Von (UTC)">
    <input class="input" type="date" name="to" value="<?= $e($to) ?>" aria-label="Bis Datum (UTC)" title="Bis (UTC)">
    <button class="btn btn-primary sm:col-span-2 lg:col-span-6 lg:w-fit" type="submit"><i class="bx bx-filter-alt"></i> Filtern</button>
  </form>
  <?php if ($chips): ?>
  <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
    <?php foreach ($chips as $k => $label): ?>
    <a class="badge hover:bg-slate-200 dark:hover:bg-slate-700" href="<?= $url([$k => '']) ?>" title="Filter entfernen"><?= $e($label) ?> <i class="bx bx-x" aria-hidden="true"></i></a>
    <?php endforeach; ?>
    <a class="link text-xs" href="/admin/audit">Alle zurücksetzen</a>
  </div>
  <?php endif; ?>
  <?php require __DIR__ . '/_events.php'; ?>
  <p class="mt-3 text-xs text-slate-500">Das Log enthält keine Passwörter, Tokens oder Secrets. Zeiten werden in Ihrer Ortszeit angezeigt, der Tooltip nennt UTC.</p>
</section>
