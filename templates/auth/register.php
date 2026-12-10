<section class="card mx-auto max-w-md">
  <div class="icon-badge"><i class="bx bx-user-plus"></i></div>
  <h1 class="text-center text-2xl font-bold"><?= $e($t('Konto erstellen')) ?></h1>
  <div class="mt-4"><?php require __DIR__ . '/../partials/errors.php'; ?></div>
  <form method="post" action="/register" class="space-y-4">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <label class="label"><?= $e($t('Name')) ?>
      <input class="input mt-1 w-full" name="name" value="<?= $e($old['name']) ?>" autocomplete="name" required>
    </label>
    <label class="label"><?= $e($t('E-Mail')) ?>
      <input class="input mt-1 w-full" type="email" name="email" value="<?= $e($old['email']) ?>" autocomplete="email" required>
    </label>
    <label class="label"><?= $e($t('Passwort')) ?>
      <input class="input mt-1 w-full" type="password" name="password" autocomplete="new-password" data-strength minlength="12" required>
      <span class="mt-1 block text-xs text-slate-500"><?= $e($t('Mindestens 12 Zeichen. Eine Passphrase ist ideal.')) ?></span>
    </label>
    <label class="flex items-start gap-2 text-sm">
      <input type="checkbox" name="accept_privacy" value="1" class="mt-1" required>
      <span>Ich habe die <a class="link" href="/privacy" target="_blank" rel="noopener">Datenschutzerklärung</a> zur Kenntnis genommen<?php if (!empty($brand['termsUrl'])): ?> und akzeptiere die <a class="link" href="<?= $e($brand['termsUrl']) ?>" target="_blank" rel="noopener">Nutzungsbedingungen</a><?php endif; ?>.</span>
    </label>
    <button class="btn btn-primary w-full" type="submit"><?= $e($t('Registrieren')) ?></button>
  </form>
  <p class="mt-6 text-sm"><a class="link" href="/login"><?= $e($t('Bereits ein Konto? Anmelden')) ?></a></p>
</section>
