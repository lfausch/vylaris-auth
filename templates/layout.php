<!doctype html>
<html lang="<?= $e($lang ?? 'de') ?>" class="h-full" data-theme="<?= $e($theme === 'light' ? 'light' : 'dark') ?>" data-theme-pref="<?= $e($theme) ?>" data-toggle="<?= $brand['allowToggle'] ? '1' : '0' ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="color-scheme" content="light dark">
  <meta name="csrf" content="<?= $e($csrf) ?>">
  <title><?= $e($title ?? $appName) ?> · <?= $e($appName) ?></title>
  <meta name="theme-color" content="<?= $e($brand['primaryHex']) ?>">
  <link rel="icon" href="<?= $e($brand['faviconUrl']) ?>">
  <link rel="stylesheet" href="/assets/app.css?v=<?= $e($assetVer ?? "") ?>">
  <?php if ($iconsCdn ?? true): ?>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@2.1.4/css/boxicons.min.css" integrity="sha384-42kyIPf7HDYLkGffmxDhSx/3Z/53wGBs3nD6wEFxsbeDc7rMO6mkYbkAcpRsnMU2" crossorigin="anonymous" referrerpolicy="no-referrer">
  <?php else: ?>
  <link rel="stylesheet" href="/assets/boxicons/css/boxicons.min.css?v=<?= $e($assetVer ?? "") ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= $e($brand['themeCssUrl']) ?>">
  <script src="/assets/ui.js?v=<?= $e($assetVer ?? "") ?>"></script>
</head>
<body class="flex min-h-full flex-col">
<?php
$navPath = $navPath ?? '';
$section = '';
if (!empty($currentUser)) {
    if (str_starts_with($navPath, '/admin') && !empty($isAdmin)) { $section = 'admin'; }
    elseif (str_starts_with($navPath, '/account')) { $section = 'account'; }
}
$brandHtml = static function () use ($brand, $appName, $e): string {
    ob_start(); ?>
      <a href="/" class="brand">
        <?php if ($brand['hasLogo']): ?>
          <?php if ($brand['hasSeparateDarkLogo']): ?>
          <img class="brand-logo logo-light" src="<?= $e($brand['logoUrl']) ?>" alt="<?= $brand['showName'] ? '' : $e($appName) ?>">
          <img class="brand-logo logo-dark" src="<?= $e($brand['logoDarkUrl']) ?>" alt="" aria-hidden="true">
          <?php else: ?>
          <img class="brand-logo" src="<?= $e($brand['logoUrl']) ?>" alt="<?= $brand['showName'] ? '' : $e($appName) ?>">
          <?php endif; ?>
        <?php else: ?>
          <span class="brand-mark"><i class="bx bxs-shield-alt-2"></i></span>
        <?php endif; ?>
        <?php if ($brand['showName']): ?><span><?= $e($appName) ?></span><?php endif; ?>
      </a>
    <?php return (string) ob_get_clean();
};
$langSwitch = static function () use ($e, $lang, $navPath): string {
    $out = '';
    foreach (\Vylaris\Core\I18n::LANGS as $code => $name) {
        $out .= $code === $lang ? '<span class="font-medium" aria-current="true">' . $e($name) . '</span>' : '<a href="/lang/' . $code . '?next=' . rawurlencode($navPath) . '" hreflang="' . $code . '" lang="' . $code . '">' . $e($name) . '</a>';
    }
    return '<span class="ml-auto flex gap-3">' . $out . '</span>';
};
$footer = static function () use ($brand, $e, $t, $langSwitch): string {
    ob_start(); ?>
  <footer class="site-footer">
    <?php if ($brand['footer'] !== ''): ?><span><?= $e($brand['footer']) ?></span><?php endif; ?>
    <a href="/privacy"><?= $e($t('Datenschutz')) ?></a>
    <?php foreach ($brand['legal'] as [$label, $url]): ?><a href="<?= $e($url) ?>"<?= str_starts_with($url, 'http') ? ' rel="noopener noreferrer" target="_blank"' : '' ?>><?= $e($label) ?></a><?php endforeach; ?>
    <?php if ($brand['supportEmail'] !== ''): ?><a href="mailto:<?= $e($brand['supportEmail']) ?>">Support</a><?php endif; ?>
    <?= $langSwitch() ?>
  </footer>
    <?php return (string) ob_get_clean();
};
?>
  <a class="skip-link" href="#main"><?= $e($t('Zum Inhalt springen')) ?></a>
<?php if ($section !== ''): ?>
  <div class="console flex-1">
    <header class="topbar">
      <button type="button" class="icon-btn" data-nav-open aria-label="<?= $e($t('Menü öffnen')) ?>" aria-controls="sidebar" aria-expanded="false"><i class="bx bx-menu"></i></button>
      <?= $brandHtml() ?>
    </header>
    <?php require __DIR__ . '/partials/sidebar.php'; ?>
    <div class="console-main">
      <main id="main" class="page" tabindex="-1"><?= $content ?></main>
      <?= $footer() ?>
    </div>
  </div>
  <div class="scrim" data-nav-close hidden></div>
<?php else: ?>
  <header class="public-head">
    <?= $brandHtml() ?>
    <?php if ($brand['allowToggle']): ?>
    <button type="button" class="theme-toggle" data-theme-toggle aria-label="Hell/Dunkel umschalten" title="Hell/Dunkel umschalten"><i class="bx bx-moon ico-moon"></i><i class="bx bx-sun ico-sun"></i></button>
    <?php endif; ?>
  </header>
  <main id="main" class="public-main" tabindex="-1"><?= $content ?></main>
  <?= $footer() ?>
<?php endif; ?>
</body>
</html>
