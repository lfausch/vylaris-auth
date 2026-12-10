<?php
/** Seitenleiste mit ausklappbaren Gruppen. Erwartet: $section ('admin'|'account'), $navPath, $e. */
if ($section === 'admin') {
    $title = 'Administration';
    $tree = [
        ['/admin', 'bx-home', 'Übersicht'],
        ['Verwaltung', 'bx-group', [['/admin/users', 'bx-user', 'Benutzer'], ['/admin/apps', 'bx-grid-alt', 'Anwendungen'], ['/admin/social', 'bx-log-in-circle', 'Social Login']]],
        ['Sicherheit', 'bx-shield-quarter', [['/admin/audit', 'bx-list-check', 'Audit-Log'], ['/admin/keys', 'bx-key', 'Schlüssel']]],
        ['System', 'bx-cog', [['/admin/branding', 'bx-palette', 'Branding'], ['/admin/update', 'bx-cloud-download', 'Update'], ['/admin/health', 'bx-pulse', 'Systemstatus']]],
        ['Assistenten', 'bx-rocket', [['/admin/apps/new', 'bx-plus-circle', 'Neue Anwendung'], ['/admin/users/new', 'bx-user-plus', 'Neuer Benutzer'], ['/admin/social/new', 'bx-link', 'Neuer Social-Anbieter']]],
    ];
} else {
    $title = 'Mein Konto';
    $tree = [
        ['/account', 'bx-home', 'Übersicht'],
        ['Sicherheit', 'bx-shield-quarter', [['/account/sessions', 'bx-devices', 'Geräte und Sitzungen'], ['/account/mfa/totp', 'bx-mobile-alt', 'Authenticator-App'], ['/account/mfa/passkeys', 'bx-fingerprint', 'Passkeys'], ['/account/mfa/recovery', 'bx-lock-open-alt', 'Wiederherstellungscodes']]],
        ['Verknüpfungen', 'bx-link', [['/account/social', 'bx-log-in-circle', 'Verknüpfte Konten'], ['/account/apps', 'bx-grid-alt', 'Anwendungen']]],
        ['/account/privacy', 'bx-lock-alt', 'Datenschutz'],
    ];
}
// Aktiv ist der Eintrag mit dem längsten passenden Pfad ('/admin' und '/account' nur exakt).
$hrefs = [];
foreach ($tree as $n) {
    if (is_array($n[2] ?? null)) {
        foreach ($n[2] as $i) { $hrefs[] = $i[0]; }
    } else {
        $hrefs[] = $n[0];
    }
}
$active = '';
foreach ($hrefs as $h) {
    $match = $navPath === $h || ($h !== '/admin' && $h !== '/account' && str_starts_with($navPath, $h . '/'));
    if ($match && strlen($h) > strlen($active)) { $active = $h; }
}
$other = $section === 'admin' ? ['/account', 'Konto'] : (!empty($isAdmin) ? ['/admin', 'Administration'] : null);
$name = (string) ($currentUser['display_name'] ?? $currentUser['email'] ?? '');
$initial = mb_strtoupper(mb_substr($name !== '' ? $name : '?', 0, 1));
?>
<aside class="sidebar" id="sidebar" data-sidebar aria-label="<?= $e($t($title)) ?>">
  <div class="sidebar-head">
    <span class="hidden lg:block"><?php /* Marke */ ?><a href="/" class="brand">
      <?php if ($brand['hasLogo']): ?>
        <?php if ($brand['hasSeparateDarkLogo']): ?>
        <img class="brand-logo logo-light" src="<?= $e($brand['logoUrl']) ?>" alt="<?= $brand['showName'] ? '' : $e($appName) ?>"><img class="brand-logo logo-dark" src="<?= $e($brand['logoDarkUrl']) ?>" alt="" aria-hidden="true">
        <?php else: ?><img class="brand-logo" src="<?= $e($brand['logoUrl']) ?>" alt="<?= $brand['showName'] ? '' : $e($appName) ?>"><?php endif; ?>
      <?php else: ?><span class="brand-mark"><i class="bx bxs-shield-alt-2"></i></span><?php endif; ?>
      <?php if ($brand['showName']): ?><span><?= $e($appName) ?></span><?php endif; ?>
    </a></span>
    <span class="text-sm font-semibold lg:hidden"><?= $e($t($title)) ?></span>
    <button type="button" class="icon-btn lg:hidden" data-nav-close aria-label="<?= $e($t('Menü schließen')) ?>"><i class="bx bx-x"></i></button>
  </div>
  <?php if ($other !== null): ?>
  <div class="side-switch" role="group" aria-label="Bereich">
    <a href="/account" class="<?= $section === 'account' ? 'active' : '' ?>"<?= $section === 'account' ? ' aria-current="true"' : '' ?>><?= $e($t('Konto')) ?></a>
    <a href="/admin" class="<?= $section === 'admin' ? 'active' : '' ?>"<?= $section === 'admin' ? ' aria-current="true"' : '' ?>><?= $e($t('Administration')) ?></a>
  </div>
  <?php endif; ?>
  <button type="button" class="side-search" data-palette-open><i class="bx bx-search"></i> <?= $e($t('Suchen …')) ?> <kbd>Strg K</kbd></button>
  <nav class="sidebar-scroll" aria-label="<?= $e($t($title)) ?>">
  <?php foreach ($tree as $n): ?>
    <?php if (!is_array($n[2] ?? null)): ?>
      <a class="side-link <?= $active === $n[0] ? 'active' : '' ?>" href="<?= $e($n[0]) ?>"<?= $active === $n[0] ? ' aria-current="page"' : '' ?>><i class="bx <?= $e($n[1]) ?>"></i> <?= $e($t($n[2])) ?></a>
    <?php else: ?>
      <p class="side-section"><?= $e($t($n[0])) ?></p>
      <?php foreach ($n[2] as [$href, $icon, $label]): ?>
      <a class="side-link <?= $active === $href ? 'active' : '' ?>" href="<?= $e($href) ?>"<?= $active === $href ? ' aria-current="page"' : '' ?>><i class="bx <?= $e($icon) ?>"></i> <?= $e($t($label)) ?></a>
      <?php endforeach; ?>
    <?php endif; ?>
  <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <div class="user-chip">
      <span class="avatar" aria-hidden="true"><?= $e($initial) ?></span>
      <span class="min-w-0 leading-tight"><span class="block truncate text-sm font-medium"><?= $e($name) ?></span><span class="block truncate text-xs text-slate-500 dark:text-slate-400"><?= $e((string) ($currentUser['email'] ?? '')) ?></span></span>
    </div>
    <div class="side-actions">
      <form method="post" action="/logout" class="contents"><input type="hidden" name="_csrf" value="<?= $e($csrf) ?>"><button class="side-logout" type="submit"><i class="bx bx-log-out text-lg"></i> <?= $e($t('Abmelden')) ?></button></form>
      <?php if ($brand['allowToggle']): ?>
      <button type="button" class="icon-btn" data-theme-toggle aria-label="Hell/Dunkel umschalten" title="Hell/Dunkel umschalten"><i class="bx bx-moon ico-moon"></i><i class="bx bx-sun ico-sun"></i></button>
      <?php endif; ?>
    </div>
    <?= \Vylaris\Core\Watermark::html() ?>
  </div>
</aside>
