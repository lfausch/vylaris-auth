<?php
$secure = $mfa['totp'] || (int) $mfa['passkeys'] > 0;
$checks = [
    [(bool) $user['email_verified_at'], 'E-Mail-Adresse bestätigt', null, null],
    [$secure, 'Zwei-Faktor-Schutz aktiv', '/account/mfa/totp', 'Einrichten'],
    [(int) $mfa['recovery'] > 0, 'Wiederherstellungscodes vorhanden', '/account/mfa/recovery', 'Erzeugen'],
];
$done = count(array_filter(array_column($checks, 0)));
$pct = (int) round($done / count($checks) * 100);
?>
<div class="page-head">
  <div><h1>Hallo, <?= $e($user['display_name']) ?></h1><p><?= $e($user['email']) ?> · <?= $e(implode(', ', $roles)) ?></p></div>
</div>
<?php if (!empty($flash)): ?><p class="alert alert-ok mb-5" role="status"><?= $e($flash) ?></p><?php endif; ?>
<div class="grid gap-5 md:grid-cols-2">
  <section class="card">
    <h2 class="section-title"><i class="bx bx-shield-quarter"></i> Kontosicherheit</h2>
    <div class="mt-3 flex items-center gap-3 text-sm"><div class="progress flex-1" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Sicherheitsstatus"><span class="<?= ['w-0', 'w-1/3', 'w-2/3', 'w-full'][$done] ?>"></span></div><span class="tabular-nums text-slate-500"><?= $done ?>/<?= count($checks) ?></span></div>
    <ul class="checklist mt-2">
      <?php foreach ($checks as [$ok, $label, $href, $cta]): ?>
      <li><i class="bx <?= $ok ? 'bxs-check-circle done' : 'bx-circle todo' ?> text-xl"></i><span class="flex-1"><?= $e($label) ?></span><?php if (!$ok && $href): ?><a class="btn btn-secondary btn-sm" href="<?= $e($href) ?>"><?= $e($cta) ?></a><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
    <p class="mt-3 text-sm text-slate-500">Passkeys: <?= (int) $mfa['passkeys'] ?> · Codes übrig: <?= (int) $mfa['recovery'] ?> · <a class="link" href="/account/mfa/passkeys">Passkeys verwalten</a></p>
  </section>

  <section class="card">
    <h2 class="section-title"><i class="bx bx-user"></i> Profil</h2>
    <div class="mt-3"><?php require __DIR__ . '/../partials/errors.php'; ?></div>
    <form method="post" action="/account/profile" class="space-y-3">
      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      <label class="label">Anzeigename
        <input class="input mt-1 w-full" name="name" value="<?= $e($user['display_name']) ?>" required>
      </label>
      <button class="btn btn-primary" type="submit">Speichern</button>
    </form>
  </section>

  <?php if ((int) $user['password_set'] === 1): ?>
  <section class="card md:col-span-2">
    <h2 class="section-title"><i class="bx bx-key"></i> Passwort ändern</h2>
    <form method="post" action="/account/password" class="mt-3 grid items-start gap-3 md:grid-cols-3">
      <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
      <input class="input" type="password" name="current_password" placeholder="Aktuelles Passwort" autocomplete="current-password" required>
      <input class="input" type="password" name="new_password" data-strength placeholder="Neues Passwort (min. 12 Zeichen)" autocomplete="new-password" minlength="12" required>
      <button class="btn btn-primary" type="submit">Ändern</button>
    </form>
  </section>
  <?php endif; ?>

  <section class="card md:col-span-2">
    <h2 class="section-title"><i class="bx bx-compass"></i> Weitere Bereiche</h2>
    <div class="mt-3 grid gap-2 sm:grid-cols-3">
      <a class="stat" href="/account/social"><span class="stat-label"><i class="bx bx-link"></i> Verknüpfte Anmeldungen</span><span class="mt-1 block text-sm">Google, Microsoft, GitHub &amp; Co.</span></a>
      <a class="stat" href="/account/sessions"><span class="stat-label"><i class="bx bx-devices"></i> Geräte und Sitzungen</span><span class="mt-1 block text-sm">Aktive Anmeldungen ansehen</span></a>
      <a class="stat" href="/account/privacy"><span class="stat-label"><i class="bx bx-lock-alt"></i> Datenschutz</span><span class="mt-1 block text-sm">Export, E-Mail ändern, Konto löschen</span></a>
    </div>
  </section>
</div>
