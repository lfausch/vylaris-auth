<?php
/* Fehlerseite mit passender Handlungsmöglichkeit je Statuscode. $code kommt aus App::page(). */
$code = (int) ($code ?? 500);
[$icon, $hint, $reload] = match (true) {
    $code === 401 => ['bx-log-in-circle', 'Ihre Sitzung ist abgelaufen oder Sie sind nicht angemeldet.', false],
    $code === 403 => ['bx-lock-alt', 'Dafür fehlt Ihnen die Berechtigung. Wenn das ein Irrtum ist, wenden Sie sich an eine Administratorin oder einen Administrator.', false],
    $code === 404 => ['bx-search-alt', 'Prüfen Sie die Adresse oder gehen Sie zurück zur Startseite.', false],
    $code === 419 => ['bx-time-five', 'Das Formular ist abgelaufen. Laden Sie die Seite neu und senden Sie es erneut.', true],
    $code === 429 => ['bx-timer', 'Es wurden zu viele Anfragen gesendet. Bitte warten Sie einen Moment.', true],
    $code === 503 => ['bx-wrench', 'Der Dienst ist vorübergehend nicht verfügbar (Wartung). Versuchen Sie es in Kürze erneut.', true],
    $code >= 500 => ['bx-error-circle', 'Das liegt nicht an Ihnen. Versuchen Sie es erneut; besteht der Fehler weiter, informieren Sie die Administration.', true],
    default => ['bx-error-circle', '', false],
};
// Abgelaufene Formulare (Sicherheitsprüfung) werden als 403 gesendet, brauchen aber „Neu laden“.
if ($code === 403 && str_contains(strtolower((string) $title), 'sicherheitsprüfung')) { $reload = true; $icon = 'bx-time-five'; $hint = ''; }
?>
<section class="card mx-auto max-w-md border-red-200 text-center dark:border-red-900" role="alert">
  <div class="icon-badge icon-badge-err"><i class="bx <?= $e($icon) ?>" aria-hidden="true"></i></div>
  <p class="mt-3 text-xs font-medium uppercase tracking-wide text-slate-500">Fehler <?= $e($code) ?></p>
  <h1 class="mt-1 text-xl font-semibold"><?= $e($title) ?></h1>
  <p class="mt-2 text-slate-600 dark:text-slate-300"><?= $e($message) ?></p>
  <?php if ($hint !== '' && $hint !== $message): ?><p class="mt-2 text-sm text-slate-500"><?= $e($hint) ?></p><?php endif; ?>
  <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
    <?php if ($reload): ?><button type="button" class="btn btn-primary" data-reload><i class="bx bx-refresh" aria-hidden="true"></i> Seite neu laden</button><?php endif; ?>
    <?php if ($code === 401): ?><a href="/login" class="btn btn-primary"><i class="bx bx-log-in" aria-hidden="true"></i> Anmelden</a><?php endif; ?>
    <button type="button" class="btn btn-secondary" data-back hidden><i class="bx bx-arrow-back" aria-hidden="true"></i> Zurück</button>
    <a href="/" class="btn btn-secondary"><i class="bx bx-home" aria-hidden="true"></i> Zur Startseite</a>
  </div>
</section>
