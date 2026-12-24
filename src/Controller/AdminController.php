<?php
declare(strict_types=1);

namespace Vylaris\Controller;

use Vylaris\Core\{Request, Response, Router};
use Vylaris\Service\AuthorizationException;

/** Admin-Panel. Jede Route prüft serverseitig Admin-Rechte (und MFA-Anmeldung), Aktionen laufen über AdminService. */
final class AdminController extends BaseController
{
    public function routes(Router $r): void
    {
        $r->get('/admin', fn (Request $q) => $this->guard($q, fn ($u) => $this->dashboard($u)));
        $r->post('/admin/changelog/seen', fn (Request $q) => $this->guard($q, fn ($u) => $this->changelogSeen($u)));
        $r->get('/admin/users/new', fn (Request $q) => $this->guard($q, fn ($u) => $this->render('admin/wizard_user')));
        $r->get('/admin/apps/new', fn (Request $q) => $this->guard($q, fn ($u) => $this->render('admin/wizard_app')));
        $r->get('/admin/users/export.csv', fn (Request $q) => $this->guard($q, fn ($u) => $this->exportUsers($q, $u)));
        $r->get('/admin/audit/export.csv', fn (Request $q) => $this->guard($q, fn ($u) => $this->exportAudit($q, $u)));
        $r->get('/admin/users', fn (Request $q) => $this->guard($q, fn ($u) => $this->users($q, $u)));
        $r->post('/admin/users', fn (Request $q) => $this->guard($q, fn ($u) => $this->createUser($q, $u)));
        $r->get('/admin/users/{id}', fn (Request $q, array $p) => $this->guard($q, fn ($u) => $this->userDetail((int) $p['id'], $u)));
        $r->post('/admin/users/{id}/action', fn (Request $q, array $p) => $this->guard($q, fn ($u) => $this->userAction($q, (int) $p['id'], $u)));
        $r->post('/admin/users/{id}/app-role', fn (Request $q, array $p) => $this->guard($q, fn ($u) => $this->appRole($q, (int) $p['id'], $u)));
        $r->get('/admin/apps', fn (Request $q) => $this->guard($q, fn ($u) => $this->apps()));
        $r->post('/admin/apps', fn (Request $q) => $this->guard($q, fn ($u) => $this->createApp($q, $u)));
        $r->get('/admin/apps/{id}', fn (Request $q, array $p) => $this->guard($q, fn ($u) => $this->appDetail((int) $p['id'])));
        $r->post('/admin/apps/{id}/action', fn (Request $q, array $p) => $this->guard($q, fn ($u) => $this->appAction($q, (int) $p['id'], $u)));
        $r->get('/admin/audit', fn (Request $q) => $this->guard($q, fn ($u) => $this->audit($q, $u)));
        $r->post('/admin/users/bulk', fn (Request $q) => $this->guard($q, fn ($u) => $this->bulk($q, $u)));
        $r->get('/admin/health', fn (Request $q) => $this->guard($q, fn ($u) => $this->health($u)));
        $r->post('/admin/health/testmail', fn (Request $q) => $this->guard($q, fn ($u) => $this->testMail($u)));
        $r->post('/admin/health/testwebhook', fn (Request $q) => $this->guard($q, fn ($u) => $this->testWebhook($u)));
        $r->get('/admin/keys', fn (Request $q) => $this->guard($q, fn ($u) => $this->keys($u)));
        $r->post('/admin/keys/rotate', fn (Request $q) => $this->guard($q, fn ($u) => $this->rotateKeys($u)));
    }

    /** Zentrale Zugangsprüfung + einheitliche Fehlerbehandlung der Admin-Aktionen. */
    private function guard(Request $q, callable $fn): Response
    {
        $user = $this->requireAdmin($q);
        if ($user instanceof Response) {
            return $user;
        }
        try {
            return $fn($user);
        } catch (AuthorizationException $e) {
            return $this->render('error', ['title' => 'Aktion nicht erlaubt', 'message' => $e->getMessage()], 403);
        } catch (\InvalidArgumentException $e) {
            // Fehlermeldung anzeigen und zur Ursprungsseite zurück (nur lokaler Pfad, kein Open Redirect).
            $this->app->session()->flash('err', $e->getMessage());
            $path = (string) parse_url($q->path, PHP_URL_PATH);
            $back = preg_match('#^/admin/(users|apps)/\d+#', $path, $m) ? $m[0] : (str_starts_with($path, '/admin/users') ? '/admin/users' : (str_starts_with($path, '/admin/health') ? '/admin/health' : (str_starts_with($path, '/admin/apps') ? '/admin/apps' : '/admin')));
            return $this->redirect($back);
        }
    }

    private function dashboard(array $user): Response
    {
        $upd = $this->app->policy->isSuperAdmin((int) $user['id']) ? $this->app->updater->updateAvailable() : null;
        return $this->render('admin/dashboard', ['updateAvailable' => $upd, 'version' => $this->app->updater->currentVersion(), 'changelog' => $this->app->changelog->unseen((int) $user['id'], $this->app->updater->currentVersion()), 'stats' => $this->app->admin->stats(), 'activity' => $this->app->admin->activity(14), 'events' => $this->app->audit->recent(10), 'flash' => $this->app->session()->flash('ok')]);
    }

    private function changelogSeen(array $user): Response
    {
        $this->app->changelog->markSeen((int) $user['id'], $this->app->updater->currentVersion());
        return $this->redirect('/admin');
    }

    private function users(Request $q, array $user): Response
    {
        $term = mb_substr($q->str('q'), 0, 100);
        $page = max(1, (int) $q->str('page', '1'));
        [$filter, $sort] = $this->userListOptions($q);
        return $this->render('admin/users', [
            'users' => $this->app->users->search($term, 50, ($page - 1) * 50, $filter, $sort),
            'term' => $term, 'page' => $page, 'filter' => $filter, 'sort' => $sort,
            'flash' => $this->app->session()->flash('ok'), 'err' => $this->app->session()->flash('err'),
        ]);
    }

    /** @return array{0:string,1:string} Statusfilter und Sortierung aus der Abfrage (nur erlaubte Werte). */
    private function userListOptions(Request $q): array
    {
        $filter = in_array($q->str('filter'), \Vylaris\Repository\UserRepository::FILTERS, true) ? $q->str('filter') : '';
        $sort = array_key_exists($q->str('sort'), \Vylaris\Repository\UserRepository::SORTS) ? $q->str('sort') : 'id';
        return [$filter, $sort];
    }

    private function exportUsers(Request $q, array $actor): Response
    {
        [$filter, $sort] = $this->userListOptions($q);
        $rows = [];
        foreach ($this->app->users->search(mb_substr($q->str('q'), 0, 100), 5000, 0, $filter, $sort) as $u) {
            $rows[] = [$u['id'], $u['display_name'], $u['email'], $u['status'], $u['email_verified_at'] ? 'ja' : 'nein', $u['last_login_at'] ?? '', $u['created_at']];
        }
        $this->app->audit->log('admin.export_users', (int) $actor['id'], ['rows' => count($rows)]);
        return \Vylaris\Core\Csv::response('benutzer-' . date('Ymd') . '.csv', \Vylaris\Core\Csv::build(['ID', 'Name', 'E-Mail', 'Status', 'E-Mail verifiziert', 'Letzte Anmeldung (UTC)', 'Erstellt (UTC)'], $rows));
    }

    /** @return array{0:string,1:?int,2:string,3:string,4:string} Ereignis, Benutzer-ID, von, bis, Text (nur gültige Werte) */
    private function auditFilters(Request $q): array
    {
        $event = preg_match('/^[a-z0-9_.]{1,80}\*?$/', $q->str('event')) ? $q->str('event') : '';
        $uid = ctype_digit($q->str('user')) && $q->str('user') !== '' ? (int) $q->str('user') : null;
        $date = static fn (string $v): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        return [$event, $uid, $date($q->str('from')), $date($q->str('to')), mb_substr(trim($q->str('text')), 0, 100)];
    }

    private function exportAudit(Request $q, array $actor): Response
    {
        [$event, $uid, $from, $to, $text] = $this->auditFilters($q);
        $rows = [];
        foreach ($this->app->audit->recent(5000, $event, $uid, $from, $to, $text) as $ev) {
            $rows[] = [$ev['id'], $ev['created_at'], $ev['event'], $ev['user_id'] ?? '', $ev['actor_id'] ?? '', $ev['client_id'] ?? '', $ev['ip'] ?? '', $ev['details'] ?? ''];
        }
        $this->app->audit->log('admin.export_audit', (int) $actor['id'], ['rows' => count($rows)]);
        return \Vylaris\Core\Csv::response('audit-' . date('Ymd') . '.csv', \Vylaris\Core\Csv::build(['ID', 'Zeit (UTC)', 'Ereignis', 'Benutzer', 'Akteur', 'Client', 'IP', 'Details'], $rows));
    }

    /** Sammelaktionen der Benutzerliste. */
    private function bulk(Request $q, array $actor): Response
    {
        $raw = $q->input('ids', []);
        $ids = array_values(array_unique(array_filter(array_map('intval', is_array($raw) ? $raw : []), static fn (int $i): bool => $i > 0)));
        if ($ids === []) {
            throw new \InvalidArgumentException('Bitte mindestens einen Benutzer auswählen.');
        }
        $ids = array_slice($ids, 0, 200);
        $a = (int) $actor['id'];
        $action = $q->str('bulk_action');
        if ($action === 'export') {
            $rows = [];
            foreach ($ids as $id) {
                if ($u = $this->app->users->findById($id)) {
                    $rows[] = [$u['id'], $u['display_name'], $u['email'], $u['status'], $u['email_verified_at'] ? 'ja' : 'nein', $u['last_login_at'] ?? '', $u['created_at']];
                }
            }
            $this->app->audit->log('admin.export_users', $a, ['rows' => count($rows), 'selection' => true]);
            return \Vylaris\Core\Csv::response('benutzer-auswahl-' . date('Ymd') . '.csv', \Vylaris\Core\Csv::build(['ID', 'Name', 'E-Mail', 'Status', 'E-Mail verifiziert', 'Letzte Anmeldung (UTC)', 'Erstellt (UTC)'], $rows));
        }
        if (!in_array($action, ['lock', 'unlock', 'resend'], true)) {
            throw new \InvalidArgumentException('Unbekannte Aktion.');
        }
        $ok = $skipped = 0;
        foreach ($ids as $id) {
            try {
                if ($id === $a && $action !== 'resend') {
                    throw new AuthorizationException('Eigenes Konto.');
                }
                match ($action) {
                    'lock' => $this->app->admin->lock($a, $id, $q->str('reason')),
                    'unlock' => $this->app->admin->unlock($a, $id),
                    'resend' => (function () use ($id): void {
                        $u = $this->app->users->findById($id);
                        if ($u === null || $u['email_verified_at'] !== null || $this->app->users->isLocked($u)) {
                            throw new \InvalidArgumentException('Nicht nötig.');
                        }
                        $this->app->auth->sendVerification($id, (string) $u['email']);
                    })(),
                };
                $ok++;
            } catch (AuthorizationException | \InvalidArgumentException) {
                $skipped++;
            }
        }
        $this->app->session()->flash('ok', $ok . ' Benutzer bearbeitet' . ($skipped ? ', ' . $skipped . ' übersprungen (keine Berechtigung, eigenes Konto oder nicht nötig)' : '') . '.');
        return $this->redirect('/admin/users');
    }

    private function health(array $actor): Response
    {
        $app = $this->app;
        $root = $app->root();
        $checks = [];
        $add = static function (string $group, string $label, string $state, string $detail = '') use (&$checks): void {
            $checks[] = ['group' => $group, 'label' => $label, 'state' => $state, 'detail' => $detail];
        };
        $add('System', 'PHP-Version', version_compare(PHP_VERSION, '8.2.0', '>=') ? 'ok' : 'err', PHP_VERSION);
        foreach (['pdo', 'openssl', 'mbstring', 'json', 'curl', 'sodium'] as $ext) {
            $add('System', 'Erweiterung ' . $ext, extension_loaded($ext) ? 'ok' : ($ext === 'curl' || $ext === 'sodium' ? 'warn' : 'err'), extension_loaded($ext) ? 'geladen' : 'fehlt');
        }
        try {
            $app->db->one('SELECT 1 AS x');
            $add('System', 'Datenbank', 'ok', 'Verbindung steht');
        } catch (\Throwable) {
            $add('System', 'Datenbank', 'err', 'Keine Verbindung');
        }
        foreach (['var', 'var/log'] as $dir) {
            $path = $root . '/' . $dir;
            $add('Dateien', $dir . '/ beschreibbar', is_dir($path) && is_writable($path) ? 'ok' : 'err', is_dir($path) ? '' : 'Ordner fehlt');
        }
        $cfg = $root . '/config/config.php';
        $add('Dateien', 'config/config.php nicht öffentlich beschreibbar', is_file($cfg) && !is_writable($cfg) ? 'ok' : 'warn', is_file($cfg) ? '' : 'nicht gefunden');
        $add('Sicherheit', 'HTTPS aktiv', str_starts_with($app->config->baseUrl(), 'https://') ? 'ok' : 'warn', $app->config->baseUrl());
        try {
            $key = $app->db->one("SELECT created_at FROM oidc_keys WHERE status = 'active' ORDER BY created_at DESC LIMIT 1");
            if ($key === null) {
                $add('Sicherheit', 'Signaturschlüssel', 'warn', 'kein aktiver Schlüssel');
            } else {
                $days = (int) floor((\Vylaris\Core\Clock::now() - \Vylaris\Core\Clock::fromDb($key['created_at'])) / 86400);
                $add('Sicherheit', 'Signaturschlüssel', $days > 180 ? 'warn' : 'ok', $days . ' Tage alt' . ($days > 180 ? ' – Rotation empfohlen' : ''));
            }
        } catch (\Throwable) {
            $add('Sicherheit', 'Signaturschlüssel', 'warn', 'nicht lesbar');
        }
        $add('Sicherheit', 'Admin-Bereich verlangt MFA', $app->config->get('security.admin_requires_mfa', true) ? 'ok' : 'warn', '');
        $pending = (int) ($app->db->one('SELECT COUNT(*) AS c FROM mail_queue WHERE sent_at IS NULL')['c'] ?? 0);
        $failed = (int) ($app->db->one('SELECT COUNT(*) AS c FROM mail_queue WHERE sent_at IS NULL AND attempts >= 5')['c'] ?? 0);
        $add('E-Mail', 'Versandart', 'ok', trim((string) $app->config->get('mail.host', '')) === '' ? 'PHP mail()' : 'SMTP ' . $app->config->get('mail.host'));
        $add('E-Mail', 'Warteschlange', $failed > 0 ? 'err' : ($pending > 20 ? 'warn' : 'ok'), $pending . ' offen' . ($failed ? ', ' . $failed . ' endgültig fehlgeschlagen' : ''));
        $cron = @file_get_contents($root . '/var/cron.last');
        if ($cron === false || !ctype_digit(trim($cron))) {
            $add('Wartung', 'Cron-Lauf', 'warn', 'noch nie gelaufen (bin/cron.php einrichten)');
        } else {
            $age = time() - (int) $cron;
            $add('Wartung', 'Cron-Lauf', $age > 7200 ? 'warn' : 'ok', 'vor ' . ($age < 120 ? $age . ' s' : ($age < 7200 ? intdiv($age, 60) . ' min' : intdiv($age, 3600) . ' h')));
        }
        $add('Benachrichtigungen', 'Webhook', $app->webhook->enabled() ? 'ok' : 'info', $app->webhook->enabled() ? 'aktiv (' . parse_url($app->webhook->url(), PHP_URL_HOST) . ')' : 'nicht konfiguriert (webhooks.url)');
        $add('Benachrichtigungen', 'Hinweis-Mails', $app->config->get('security.notify_changes', true) ? 'ok' : 'info', $app->config->get('security.notify_changes', true) ? 'aktiv' : 'abgeschaltet');
        $bad = count(array_filter($checks, static fn (array $c): bool => $c['state'] === 'err'));
        $warn = count(array_filter($checks, static fn (array $c): bool => $c['state'] === 'warn'));
        return $this->render('admin/health', ['checks' => $checks, 'bad' => $bad, 'warn' => $warn, 'webhookEnabled' => $app->webhook->enabled(), 'flash' => $app->session()->flash('ok'), 'err' => $app->session()->flash('err')]);
    }

    private function testMail(array $actor): Response
    {
        $this->app->mailer->queue((string) $actor['email'], 'Testmail von {app}', "Wenn Sie diese Nachricht lesen, funktioniert der Mailversand.\n");
        $sent = $this->app->mailer->flush(5);
        $this->app->session()->flash('ok', $sent > 0 ? 'Testmail an ' . $actor['email'] . ' gesendet.' : 'Testmail eingereiht, der Versand ist fehlgeschlagen oder wartet auf den Cron-Lauf (siehe Warteschlange).');
        return $this->redirect('/admin/health');
    }

    private function testWebhook(array $actor): Response
    {
        if (!$this->app->webhook->enabled()) {
            throw new \InvalidArgumentException('Kein Webhook konfiguriert (webhooks.url in config/config.php).');
        }
        $ok = $this->app->webhook->send(['event' => 'test', 'time' => gmdate('c'), 'user_id' => (int) $actor['id'], 'details' => ['message' => 'Test aus dem Admin-Bereich']]);
        $ok ? $this->app->session()->flash('ok', 'Test-Webhook gesendet.') : $this->app->session()->flash('err', 'Webhook nicht erreichbar: ' . ($this->app->webhook->lastError() ?? 'unbekannter Fehler'));
        return $this->redirect('/admin/health');
    }

    private function createUser(Request $q, array $actor): Response
    {
        $this->app->admin->createUser((int) $actor['id'], $q->str('email'), $q->str('name'));
        $this->app->session()->flash('ok', 'Konto angelegt, Einladung wird per E-Mail versendet.');
        return $this->redirect('/admin/users');
    }

    private function userDetail(int $id, array $actor): Response
    {
        $u = $this->app->users->findById($id);
        if ($u === null) {
            return $this->render('error', ['title' => 'Nicht gefunden', 'message' => 'Benutzer nicht gefunden.'], 404);
        }
        unset($u['password_hash']);
        $apps = [];
        foreach ($this->app->clients->all() as $c) {
            if ($c['revoked_at'] === null) {
                $apps[] = ['client' => $c, 'roles' => $this->app->clients->roles((int) $c['id']), 'assigned' => $this->app->clients->userRoles($id, (int) $c['id'])];
            }
        }
        $actorId = (int) $actor['id'];
        return $this->render('admin/user', [
            'u' => $u,
            'roles' => $this->app->users->roleNames($id),
            'sessions' => $this->app->sessions->listForUser($id),
            'mfa' => ['totp' => $this->app->mfa->hasTotp($id), 'passkeys' => $this->app->passkeys->count($id)],
            'apps' => $apps,
            'audit' => $this->app->audit->recent(30, null, $id),
            'logins' => $this->app->audit->recent(10, 'auth.login', $id),
            'canManage' => $actorId !== $id && $this->app->policy->canManageUser($actorId, $id),
            'isSuper' => $this->app->policy->isSuperAdmin($actorId),
            'self' => $actorId === $id,
            'flash' => $this->app->session()->flash('ok'), 'err' => $this->app->session()->flash('err'),
        ]);
    }

    private function userAction(Request $q, int $id, array $actor): Response
    {
        $a = (int) $actor['id'];
        $svc = $this->app->admin;
        $msg = match ($q->str('action')) {
            'lock' => (function () use ($svc, $a, $id, $q) { $svc->lock($a, $id, $q->str('reason')); return 'Konto gesperrt, Sitzungen und Tokens widerrufen.'; })(),
            'unlock' => (function () use ($svc, $a, $id) { $svc->unlock($a, $id); return 'Konto entsperrt.'; })(),
            'grant_role' => (function () use ($svc, $a, $id, $q) { $svc->grantRole($a, $id, $q->str('role')); return 'Rolle vergeben.'; })(),
            'revoke_role' => (function () use ($svc, $a, $id, $q) { $svc->revokeRole($a, $id, $q->str('role')); return 'Rolle entzogen.'; })(),
            'revoke_sessions' => (function () use ($svc, $a, $id) { $n = $svc->revokeSessions($a, $id); return "$n Sitzung(en) beendet."; })(),
            'reset_mfa' => (function () use ($svc, $a, $id) { $svc->resetMfa($a, $id); return 'MFA zurückgesetzt, Sitzungen beendet.'; })(),
            default => throw new \InvalidArgumentException('Unbekannte Aktion.'),
        };
        $this->app->session()->flash('ok', $msg);
        return $this->redirect('/admin/users/' . $id);
    }

    private function appRole(Request $q, int $userId, array $actor): Response
    {
        $clientPk = (int) $q->str('client');
        $roleId = (int) $q->str('role');
        if ($this->app->users->findById($userId) === null || $this->app->clients->findByPk($clientPk) === null) {
            throw new \InvalidArgumentException('Unbekannter Benutzer oder Anwendung.');
        }
        if ($q->str('op') === 'unassign') {
            $this->app->clients->unassignRole($userId, $clientPk, $roleId);
        } elseif (!$this->app->clients->assignRole($userId, $clientPk, $roleId)) {
            throw new \InvalidArgumentException('Die Rolle gehört nicht zu dieser Anwendung.');
        }
        $this->app->audit->log('admin.app_role_changed', $userId, ['client_pk' => $clientPk, 'role_id' => $roleId, 'op' => $q->str('op') === 'unassign' ? 'unassign' : 'assign'], (int) $actor['id']);
        $this->app->session()->flash('ok', 'Anwendungsrolle aktualisiert.');
        return $this->redirect('/admin/users/' . $userId);
    }

    private function apps(): Response
    {
        return $this->render('admin/apps', ['apps' => $this->app->clients->all(), 'secret' => null, 'flash' => $this->app->session()->flash('ok'), 'err' => $this->app->session()->flash('err')]);
    }

    private function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text) ?: [])));
    }

    private function createApp(Request $q, array $actor): Response
    {
        $res = $this->app->clients->create(
            $q->str('name'), $this->lines($q->str('redirect_uris')), $this->lines($q->str('logout_uris')),
            $q->str('type') !== 'public', $q->str('scopes', 'openid profile email'), $q->str('skip_consent') === '1', $q->str('access_policy', 'all'), (int) $actor['id']
        );
        // Secret wird genau einmal angezeigt (nicht in der Session abgelegt).
        return $this->render('admin/apps', ['apps' => $this->app->clients->all(), 'secret' => $res, 'flash' => null, 'err' => null], 201);
    }

    private function appDetail(int $id, ?string $newSecret = null): Response
    {
        $c = $this->app->clients->findByPk($id);
        if ($c === null) {
            return $this->render('error', ['title' => 'Nicht gefunden', 'message' => 'Anwendung nicht gefunden.'], 404);
        }
        unset($c['secret_hash']);
        return $this->render('admin/app', [
            'c' => $c,
            'redirects' => $this->app->clients->uris($id, 'redirect'),
            'logouts' => $this->app->clients->uris($id, 'post_logout'),
            'roles' => $this->app->clients->roles($id),
            'newSecret' => $newSecret,
            'flash' => $this->app->session()->flash('ok'), 'err' => $this->app->session()->flash('err'),
            'issuer' => $this->app->config->baseUrl(),
        ]);
    }

    private function appAction(Request $q, int $id, array $actor): Response
    {
        $a = (int) $actor['id'];
        $svc = $this->app->clients;
        if ($svc->findByPk($id) === null) {
            return $this->render('error', ['title' => 'Nicht gefunden', 'message' => 'Anwendung nicht gefunden.'], 404);
        }
        $flash = null;
                switch ($q->str('action')) {
            case 'settings':
                $svc->updateSettings($id, $q->str('name'), $q->str('scopes'), $q->str('skip_consent') === '1', $q->str('access_policy', 'all'), $a);
                $flash = 'Einstellungen gespeichert.';
                break;
            case 'uris':
                $svc->updateUris($id, $this->lines($q->str('redirect_uris')), $this->lines($q->str('logout_uris')), $a);
                $flash = 'Redirect-URIs gespeichert.';
                break;
            case 'rotate_secret':
                return $this->appDetail($id, $svc->rotateSecret($id, $a));
            case 'deactivate':
                $svc->setActive($id, false, $a);
                $flash = 'Anwendung deaktiviert, Tokens widerrufen.';
                break;
            case 'activate':
                if ($svc->findByPk($id)['revoked_at'] !== null) {
                    throw new \InvalidArgumentException('Widerrufene Anwendungen können nicht reaktiviert werden.');
                }
                $svc->setActive($id, true, $a);
                $flash = 'Anwendung aktiviert.';
                break;
            case 'revoke':
                $svc->revoke($id, $a);
                $flash = 'Anwendung endgültig widerrufen.';
                break;
            case 'role_create':
                $svc->createRole($id, $q->str('role_name'), mb_substr($q->str('role_description'), 0, 255) ?: null);
                $flash = 'Rolle angelegt.';
                break;
            case 'role_delete':
                $svc->deleteRole($id, (int) $q->str('role_id'));
                $flash = 'Rolle gelöscht.';
                break;
            default:
                throw new \InvalidArgumentException('Unbekannte Aktion.');
        }
        $this->app->session()->flash('ok', $flash);
        return $this->redirect('/admin/apps/' . $id);
    }

    private function audit(Request $q, array $actor): Response
    {
        [$event, $uid, $from, $to, $text] = $this->auditFilters($q);
        return $this->render('admin/audit', ['events' => $this->app->audit->recent(200, $event, $uid, $from, $to, $text), 'event' => $event, 'uid' => $uid, 'from' => $from, 'to' => $to, 'text' => $text]);
    }

    private function keys(array $actor): Response
    {
        if (!$this->app->policy->isSuperAdmin((int) $actor['id'])) {
            throw new AuthorizationException('Nur Superadmins verwalten Signaturschlüssel.');
        }
        $this->app->keys->ensureActiveKey();
        return $this->render('admin/keys', ['keys' => $this->app->db->all('SELECT kid, status, created_at, retired_at FROM oidc_keys ORDER BY created_at DESC'), 'flash' => $this->app->session()->flash('ok')]);
    }

    private function rotateKeys(array $actor): Response
    {
        if (!$this->app->policy->isSuperAdmin((int) $actor['id'])) {
            throw new AuthorizationException('Nur Superadmins verwalten Signaturschlüssel.');
        }
        $k = $this->app->keys->rotate();
        $this->app->audit->log('admin.key_rotated', null, ['kid' => $k['kid']], (int) $actor['id']);
        $this->app->session()->flash('ok', 'Neuer Signaturschlüssel aktiv: ' . $k['kid']);
        return $this->redirect('/admin/keys');
    }
}
