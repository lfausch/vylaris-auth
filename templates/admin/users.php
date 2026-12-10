<?php $cur = '/admin/users'; require __DIR__ . '/_nav.php'; ?>
<section class="card">
  <div class="page-head !mb-0"><div><h1>Benutzer</h1><p>Konten suchen, filtern und verwalten.</p></div><a class="btn btn-primary" href="/admin/users/new"><i class="bx bx-user-plus"></i> Neuer Benutzer</a></div>
  <?php
    $link = function (array $over) use ($term, $filter, $sort) {
        $p = array_filter(array_merge(['q' => $term, 'filter' => $filter, 'sort' => $sort === 'id' ? '' : $sort], $over), fn ($v) => $v !== '' && $v !== null);
        return '/admin/users' . ($p ? '?' . http_build_query($p, '', '&amp;') : '');
    };
    $filters = ['' => 'Alle', 'active' => 'Aktiv', 'locked' => 'Gesperrt', 'unverified' => 'Unverifiziert', 'inactive' => 'Inaktiv (90 Tage)'];
    $sorts = ['id' => 'Neueste zuerst', 'login' => 'Letzte Anmeldung', 'name' => 'Name', 'email' => 'E-Mail', 'created' => 'Erstellt'];
    $exportParams = array_filter(['q' => $term, 'filter' => $filter, 'sort' => $sort === 'id' ? '' : $sort], fn ($v) => $v !== '');
  ?>
  <form method="get" action="/admin/users" class="mt-4 flex flex-wrap gap-2">
    <input class="input w-full sm:w-72" name="q" value="<?= $e($term) ?>" placeholder="E-Mail oder Name suchen" maxlength="100">
    <select class="input sm:w-auto" name="filter" aria-label="Status">
      <?php foreach ($filters as $k => $l): ?><option value="<?= $e($k) ?>"<?= $filter === $k ? ' selected' : '' ?>><?= $e($l) ?></option><?php endforeach; ?>
    </select>
    <select class="input sm:w-auto" name="sort" aria-label="Sortierung">
      <?php foreach ($sorts as $k => $l): ?><option value="<?= $e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= $e($l) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit"><i class="bx bx-search"></i> Suchen</button>
    <a class="btn btn-secondary" href="/admin/users/export.csv<?= $exportParams ? '?' . http_build_query($exportParams, '', '&amp;') : '' ?>"><i class="bx bx-download"></i> CSV-Export</a>
  </form>
  <form method="post" action="/admin/users/bulk" data-bulk>
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <div class="mt-4 flex flex-wrap items-center gap-2 rounded-lg bg-slate-50 p-2 text-sm dark:bg-slate-800/60" data-bulk-bar>
      <span class="px-1 text-slate-500"><span data-bulk-count>0</span> ausgewählt</span>
      <select class="input input-sm w-auto" name="bulk_action" aria-label="Sammelaktion">
        <option value="lock">Sperren</option><option value="unlock">Entsperren</option><option value="resend">Bestätigungs-Mail erneut senden</option><option value="export">Auswahl als CSV exportieren</option>
      </select>
      <input class="input input-sm w-48" name="reason" placeholder="Grund (nur Sperren)" maxlength="200" aria-label="Sperrgrund">
      <button class="btn btn-secondary btn-sm" type="submit" data-confirm="Aktion auf alle ausgewählten Benutzer anwenden?" data-bulk-submit disabled>Anwenden</button>
    </div>
    <div class="table-wrap mt-3"><table class="w-full text-left text-sm">
    <thead><tr><th class="w-8 py-1 pr-2"><input type="checkbox" data-select-all aria-label="Alle auswählen"></th><th class="pr-3">ID</th><th class="pr-3">Name</th><th class="pr-3">E-Mail</th><th class="pr-3">Status</th><th class="pr-3">Verifiziert</th><th>Letzte Anmeldung</th></tr></thead>
    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
    <?php foreach ($users as $u): ?>
      <tr><td class="py-2 pr-2"><input type="checkbox" name="ids[]" value="<?= (int) $u['id'] ?>" data-select-row aria-label="<?= $e($u['email']) ?> auswählen"></td><td class="pr-3"><?= (int) $u['id'] ?></td><td class="pr-3"><a class="link" href="/admin/users/<?= (int) $u['id'] ?>"><?= $e($u['display_name']) ?></a></td><td class="pr-3"><?= $e($u['email']) ?></td><td class="pr-3"><span class="badge <?= $u['status'] === 'active' ? 'badge-ok' : 'badge-err' ?>"><?= $e($u['status']) ?></span></td><td class="pr-3"><?= $u['email_verified_at'] ? '<span class="badge badge-ok"><i class="bx bx-check"></i> ja</span>' : '<span class="badge badge-warn">nein</span>' ?></td><td class="whitespace-nowrap"><?= $time($u['last_login_at']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="7" class="py-6 text-center text-slate-500"><i class="bx bx-search-alt block text-3xl text-slate-300"></i>Keine Treffer. Suche oder Filter anpassen.</td></tr><?php endif; ?>
    </tbody></table></div>
  </form>
  <div class="mt-3 flex gap-4 text-sm">
    <?php if ($page > 1): ?><a class="link" href="<?= $link(['page' => $page - 1]) ?>">← Zurück</a><?php endif; ?>
    <?php if (count($users) === 50): ?><a class="link" href="<?= $link(['page' => $page + 1]) ?>">Weiter →</a><?php endif; ?>
  </div>
</section>
<section class="card mt-6">
  <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="font-semibold">Konto anlegen</h2><a class="btn btn-secondary btn-sm" href="/admin/users/new"><i class="bx bx-rocket"></i> Assistent starten</a></div>
  <p class="text-sm text-slate-500">Der Benutzer erhält eine E-Mail, um sein Passwort zu setzen.</p>
  <form method="post" action="/admin/users" class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <input class="input w-full" type="email" name="email" placeholder="E-Mail" required maxlength="255">
    <input class="input w-full" name="name" placeholder="Anzeigename" required maxlength="120">
    <button class="btn btn-primary" type="submit">Anlegen</button>
  </form>
</section>
