<?php
declare(strict_types=1);

namespace Vylaris\Tests;

use Vylaris\Core\View;
use Vylaris\Social\{HttpClient, HttpResponse};
use Vylaris\Tests\Support\{Factory, TestBrowser, TestCase};

/** Komfortfunktionen 3.1: Ortszeit, Sammelaktionen, Audit-Filter, Systemstatus, Webhook, Neues-Gerät-Hinweis, Sprache. */
final class QolTest extends TestCase
{
    private const PW = 'Correct-Horse-Battery-9';

    private function ctx(array $cfg = [], ?HttpClient $http = null): object
    {
        $ctx = Factory::app($cfg, $http);
        $a = $ctx->app;
        foreach ([['admin@example.org', 'admin'], ['a1@example.org', 'user'], ['a2@example.org', 'user']] as [$m, $r]) {
            $id = $a->users->create($m, $a->passwords->hash(self::PW), 'P ' . $m, $m !== 'a2@example.org');
            $a->users->assignRole($id, $r);
        }
        return $ctx;
    }

    private function admin(object $ctx): TestBrowser
    {
        $b = new TestBrowser($ctx->app);
        $b->post('/login', ['email' => 'admin@example.org', 'password' => self::PW]);
        return $b;
    }

    public function testTimeHelperRendersMachineReadableUtc(): void
    {
        $h = View::time('2027-01-15 08:05:09');
        $this->assertStringContains('datetime="2027-01-15T08:05:09Z"', $h);
        $this->assertStringContains('2027-01-15 08:05 UTC', $h);
        $this->assertSame('–', View::time(null));
        $this->assertSame('&lt;x&gt;', View::time('<x>'));
    }

    public function testAuditFiltersTextRangeAndPrefix(): void
    {
        $ctx = $this->ctx();
        $a = $ctx->app->audit;
        $a->log('admin.user_locked', 2, ['reason' => 'Spam']);
        $a->log('auth.login_failed', 2, ['x' => 1]);
        $this->assertSame(1, count($a->recent(50, 'admin.*')));
        $this->assertSame(1, count($a->recent(50, null, null, null, null, 'Spam')));
        $this->assertSame(0, count($a->recent(50, null, null, null, null, '100%')), 'Wildcards werden maskiert');
        $this->assertSame(0, count($a->recent(50, null, null, '2999-01-01')));
        $this->assertTrue(count($a->recent(50, null, null, '2000-01-01', '2999-12-31')) >= 2);
        $page = $this->admin($ctx)->get('/admin/audit', ['text' => 'Spam', 'event' => 'admin.*'])->body;
        $this->assertStringContains('admin.user_locked', $page);
        $this->assertStringContains('Filter entfernen', $page);
    }

    public function testBulkLockSkipsSelfAndWritesFlash(): void
    {
        $ctx = $this->ctx();
        $b = $this->admin($ctx);
        $res = $b->post('/admin/users/bulk', ['ids' => [1, 2, 3], 'bulk_action' => 'lock', 'reason' => 'Test']);
        $this->assertSame(302, $res->status);
        $this->assertSame('locked', $ctx->app->users->findById(2)['status']);
        $this->assertSame('active', $ctx->app->users->findById(1)['status'], 'eigenes Konto bleibt');
        $this->assertStringContains('übersprungen', $b->get('/admin/users')->body);
    }

    public function testBulkRequiresSelectionAndKnownAction(): void
    {
        $b = $this->admin($this->ctx());
        $b->post('/admin/users/bulk', ['bulk_action' => 'lock']);
        $this->assertStringContains('mindestens einen Benutzer', $b->get('/admin/users')->body);
        $b->post('/admin/users/bulk', ['ids' => [2], 'bulk_action' => 'drop']);
        $this->assertStringContains('Unbekannte Aktion', $b->get('/admin/users')->body);
    }

    public function testBulkExportReturnsCsvOfSelection(): void
    {
        $r = $this->admin($this->ctx())->post('/admin/users/bulk', ['ids' => [2, 3], 'bulk_action' => 'export']);
        $this->assertSame(200, $r->status);
        $this->assertStringContains('a1@example.org', $r->body);
        $this->assertStringContains('a2@example.org', $r->body);
        $this->assertTrue(!str_contains($r->body, 'admin@example.org'));
    }

    public function testBulkIsAdminOnly(): void
    {
        $ctx = $this->ctx();
        $b = new TestBrowser($ctx->app);
        $b->post('/login', ['email' => 'a1@example.org', 'password' => self::PW]);
        $this->assertTrue($b->post('/admin/users/bulk', ['ids' => [3], 'bulk_action' => 'lock'])->status >= 400 || $ctx->app->users->findById(3)['status'] === 'active');
        $this->assertSame('active', $ctx->app->users->findById(3)['status']);
    }

    public function testHealthPageAndTestMail(): void
    {
        $ctx = $this->ctx();
        $b = $this->admin($ctx);
        $page = $b->get('/admin/health')->body;
        $this->assertStringContains('Systemstatus', $page);
        $this->assertStringContains('PHP-Version', $page);
        $this->assertStringContains('Cron-Lauf', $page);
        $b->post('/admin/health/testmail');
        $this->assertTrue((int) $ctx->app->db->one("SELECT COUNT(*) AS c FROM mail_queue WHERE subject LIKE 'Testmail%'")['c'] >= 1);
    }

    public function testHealthIsNotForNormalUsers(): void
    {
        $ctx = $this->ctx();
        $b = new TestBrowser($ctx->app);
        $b->post('/login', ['email' => 'a1@example.org', 'password' => self::PW]);
        $this->assertTrue($b->get('/admin/health')->status >= 400);
    }

    public function testWebhookSendsSignedPayloadForSelectedEventsOnly(): void
    {
        $http = new class implements HttpClient {
            public array $calls = [];
            public function request(string $method, string $url, array $headers = [], ?string $body = null): HttpResponse
            {
                $this->calls[] = [$url, $headers, $body];
                return new HttpResponse(204, '');
            }
        };
        $ctx = $this->ctx(['webhooks' => ['url' => 'https://hooks.example.org/x', 'secret' => 's3cret']], $http);
        $ctx->app->audit->log('auth.login', 2);
        $this->assertSame(0, count($http->calls), 'normale Anmeldung wird nicht gemeldet');
        $ctx->app->audit->log('admin.user_locked', 2, ['reason' => 'x', 'password' => 'geheim']);
        $this->assertSame(1, count($http->calls));
        [$url, $headers, $body] = $http->calls[0];
        $this->assertSame('https://hooks.example.org/x', $url);
        $this->assertTrue(in_array('X-Vylaris-Signature: sha256=' . hash_hmac('sha256', (string) $body, 's3cret'), $headers, true));
        $this->assertTrue(!str_contains((string) $body, 'geheim'), 'Geheimnisse bleiben draußen');
    }

    public function testWebhookNeedsHttpsUrl(): void
    {
        $ctx = $this->ctx(['webhooks' => ['url' => 'http://insecure.example.org/x']]);
        $this->assertTrue(!$ctx->app->webhook->enabled());
    }

    public function testNewDeviceLoginQueuesNoticeButFirstLoginDoesNot(): void
    {
        $ctx = $this->ctx();
        $a = $ctx->app;
        $count = static fn (): int => (int) $a->db->one("SELECT COUNT(*) AS c FROM mail_queue WHERE subject LIKE 'Neue Anmeldung%'")['c'];
        $a->audit->setContext('203.0.113.5', 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0 Safari/537.36');
        $a->audit->log('auth.login', 2);
        $this->assertSame(0, $count(), 'erste Anmeldung');
        $a->audit->log('auth.login', 2);
        $this->assertSame(0, $count(), 'bekanntes Gerät');
        $a->audit->setContext('198.51.100.7', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17) Safari/604.1');
        $a->audit->log('auth.login', 2);
        $this->assertSame(1, $count(), 'neues Gerät');
        $this->assertTrue(count($a->audit->recent(5, 'auth.new_device', 2)) === 1);
    }

    public function testLoginHistoryMarksNewDevice(): void
    {
        $ctx = $this->ctx();
        $b = new TestBrowser($ctx->app);
        $b->post('/login', ['email' => 'a1@example.org', 'password' => self::PW]);
        $page = $b->get('/account/sessions')->body;
        $this->assertStringContains('Letzte Anmeldungen', $page);
        $this->assertStringContains('class="ts"', $page);
    }

    public function testLanguageSwitchSetsCookieAndRejectsOpenRedirect(): void
    {
        $ctx = $this->ctx();
        $b = new TestBrowser($ctx->app);
        $r = $b->get('/lang/en', ['next' => '/login']);
        $this->assertSame(302, $r->status);
        $this->assertSame('/login', $r->headers['Location'] ?? '');
        $this->assertStringContains('vlang=en', (string) ($r->headers['Set-Cookie'] ?? ''));
        $r2 = $b->get('/lang/en', ['next' => '//evil.example']);
        $this->assertSame('/', $r2->headers['Location'] ?? '');
        $this->assertTrue(!isset($b->get('/lang/xx')->headers['Set-Cookie']), 'unbekannte Sprache wird nicht gesetzt');
    }

    public function testEnglishInterfaceTranslatesShell(): void
    {
        $ctx = $this->ctx();
        $b = new TestBrowser($ctx->app);
        $b->cookies['vlang'] = 'en';
        $page = $b->get('/login')->body;
        $this->assertStringContains('lang="en"', $page);
        $this->assertStringContains('Forgot your password?', $page);
        $this->assertStringContains('Skip to content', $page);
    }

    public function testEnglishDictionaryHasNoEmptyValues(): void
    {
        foreach (\Vylaris\Core\I18n::keys() as $k) {
            $this->assertTrue(\Vylaris\Core\I18n::t($k, 'en') !== '', $k);
        }
    }
}
