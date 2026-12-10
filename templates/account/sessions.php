<section class="card mx-auto max-w-3xl">
  <div class="flex items-center justify-between">
    <h1 class="text-xl font-semibold"><i class="bx bx-devices"></i> Angemeldete Geräte</h1>
    <form method="post" action="/account/sessions/revoke-all">
      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      <button class="btn btn-outline-danger btn-sm py-1.5" type="submit" data-confirm="Auf allen anderen Geräten abmelden?">Alle anderen abmelden</button>
    </form>
  </div>
  <?php if (!empty($flash)): ?><p class="alert alert-ok mt-3" role="status"><?= $e($flash) ?></p><?php endif; ?>
  <ul class="list-rows mt-4 divide-y divide-slate-200 dark:divide-slate-800">
    <?php foreach ($sessions as $s): ?>
    <li class="flex items-center justify-between py-3">
      <div>
        <p class="font-medium"><?= $e($s['device']) ?><?= $s['current'] ? ' (dieses Gerät)' : '' ?></p>
        <p class="text-xs text-slate-500">IP <?= $e($s['ip']) ?> · zuletzt aktiv <?= $time($s['last_seen_at']) ?></p>
      </div>
      <?php if (!$s['current']): ?>
      <form method="post" action="/account/sessions/revoke">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="session" value="<?= $e($s['id']) ?>">
        <button class="link-danger" type="submit" data-confirm="Diese Sitzung beenden?">Beenden</button>
      </form>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<section class="card mx-auto mt-5 max-w-3xl">
  <h2 class="section-title"><i class="bx bx-history"></i> Letzte Anmeldungen</h2>
  <?php if (!empty($logins)): ?>
  <ul class="list-rows mt-3 divide-y divide-slate-200 text-sm dark:divide-slate-800">
    <?php foreach ($logins as $l): ?>
    <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
      <span><span class="font-medium"><?= $e($l['device']) ?></span><?php if (!empty($l['new'])): ?> <span class="badge badge-warn">neues Gerät</span><?php endif; ?><span class="block text-xs text-slate-500">IP <?= $e($l['ip'] ?? '–') ?></span></span>
      <span class="text-xs text-slate-500"><?= $time($l['created_at']) ?></span>
    </li>
    <?php endforeach; ?>
  </ul>
  <p class="mt-3 text-xs text-slate-500">Erkennen Sie eine Anmeldung nicht? Beenden Sie die Sitzung und ändern Sie Ihr Passwort. Bei einem neuen Gerät erhalten Sie zusätzlich eine Hinweis-Mail.</p>
  <?php else: ?><p class="empty mt-3"><i class="bx bx-history"></i>Noch keine Anmeldungen protokolliert.</p><?php endif; ?>
</section>
