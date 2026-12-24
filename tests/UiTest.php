<?php
declare(strict_types=1);

namespace Vylaris\Tests;

use Vylaris\Tests\Support\{Factory, TestBrowser, TestCase};

/** Seitenleiste mit ausklappbaren Gruppen und Assistenten (die alten Formulare bleiben). */
final class UiTest extends TestCase
{
    private const PW = 'Correct-Horse-Battery-9';

    private function ctx(): object
    {
        $ctx = Factory::app();
        $a = $ctx->app;
        foreach ([['admin@example.org', 'admin'], ['user@example.org', 'user']] as [$mail, $role]) {
            $id = $a->users->create($mail, $a->passwords->hash(self::PW), 'P ' . $role, true);
            $a->users->assignRole($id, $role);
        }
        return $ctx;
    }

    private function login(object $ctx, string $mail): TestBrowser
    {
        $b = new TestBrowser($ctx->app);
        $b->post('/login', ['email' => $mail, 'password' => self::PW]);
        return $b;
    }

    public function testAdminPagesHaveSidebarWithSectionsAndActiveLink(): void
    {
        $b = $this->login($this->ctx(), 'admin@example.org');
        $page = $b->get('/admin/apps')->body;
        $this->assertStringContains('class="sidebar"', $page);
        foreach (['Verwaltung', 'Sicherheit', 'System', 'Assistenten'] as $g) {
            $this->assertStringContains('<p class="side-section">' . $g . '</p>', $page);
        }
        $this->assertStringContains('href="/admin/apps" aria-current="page"', $page);
        $this->assertStringContains('data-palette-open', $page, 'Schnellsuche ist erreichbar');
        $this->assertStringContains('class="skip-link"', $page, 'Sprunglink zum Inhalt');
        $this->assertStringContains('href="/account"', $page, 'Admins können zwischen Konto und Administration wechseln');
    }

    public function testAccountPagesHaveSidebarAndPublicPagesDoNot(): void
    {
        $ctx = $this->ctx();
        $b = $this->login($ctx, 'user@example.org');
        $page = $b->get('/account')->body;
        $this->assertStringContains('class="sidebar"', $page);
        $this->assertStringContains('Mein Konto', $page);
        $this->assertStringNotContains('Administration', $page, 'normale Nutzer sehen keine Admin-Leiste');
        $this->assertStringNotContains('class="sidebar"', (new TestBrowser($ctx->app))->get('/login')->body);
        $this->assertStringNotContains('class="sidebar"', $this->login($ctx, 'user@example.org')->get('/admin')->body, 'Admin-Seite für Nutzer: Fehlerseite ohne Admin-Leiste');
    }

    public function testWizardPagesRenderAndPostToTheExistingEndpoints(): void
    {
        $ctx = $this->ctx();
        $b = $this->login($ctx, 'admin@example.org');
        foreach (['/admin/apps/new' => '/admin/apps', '/admin/users/new' => '/admin/users', '/admin/social/new' => '/admin/social'] as $path => $action) {
            $r = $b->get($path);
            $this->assertSame(200, $r->status, $path);
            $this->assertStringContains('data-wizard', $r->body);
            $this->assertStringContains('action="' . $action . '"', $r->body);
            $this->assertTrue(substr_count($r->body, 'class="wiz-step"') >= 2, $path . ' hat mehrere Schritte');
            $this->assertStringContains('data-wizard-summary', $r->body);
        }
        // Die klassischen Formulare bleiben bestehen und verweisen auf den Assistenten.
        foreach (['/admin/apps' => '/admin/apps/new', '/admin/users' => '/admin/users/new', '/admin/social' => '/admin/social/new'] as $path => $wiz) {
            $body = $b->get($path)->body;
            $this->assertStringContains('href="' . $wiz . '"', $body);
            $this->assertStringContains('<form method="post" action="' . $path . '"', $body);
        }
        // Absenden der Assistenten-Felder legt tatsächlich an (gleiche Endpunkte wie das alte Formular).
        $res = $b->post('/admin/apps', ['name' => 'Wizard-App', 'type' => 'confidential', 'redirect_uris' => "https://app.example.org/cb", 'logout_uris' => '', 'scopes' => 'openid profile email roles', 'access_policy' => 'all']);
        $this->assertSame(201, $res->status);
        $this->assertStringContains('Wizard-App', $b->get('/admin/apps')->body);
        $res = $b->post('/admin/users', ['email' => 'neu@example.org', 'name' => 'Neu Nutzer']);
        $this->assertSame(302, $res->status);
        $this->assertNotNull($ctx->app->users->findByEmail('neu@example.org'));
    }

    public function testThemeToggleIsLabelledAndFramed(): void
    {
        $ctx = $this->ctx();
        $this->assertStringContains('data-theme-toggle aria-label="Hell/Dunkel umschalten"', (new TestBrowser($ctx->app))->get('/login')->body);
        $this->assertStringContains('data-theme-toggle aria-label="Hell/Dunkel umschalten"', $this->login($ctx, 'admin@example.org')->get('/admin')->body);
        $css = (string) file_get_contents(dirname(__DIR__) . '/public/assets/app.css');
        $this->assertTrue((bool) preg_match('/\.theme-toggle\{[^}]*border-width:1px/', $css), 'Umschalter hat einen sichtbaren Rahmen');
    }

    public function testButtonsHaveNoPressAnimation(): void
    {
        $css = (string) file_get_contents(dirname(__DIR__) . '/public/assets/app.css');
        $this->assertTrue(!preg_match('/\.btn[^{]*:active[^{]*\{[^}]*(?:scale|translate)/', $css), 'keine Klick-Animation auf Buttons');
        $this->assertTrue(!str_contains($css, 'active\\:scale'), 'kein active:scale');
    }

    public function testWizardsAreAdminOnly(): void
    {
        $ctx = $this->ctx();
        $u = $this->login($ctx, 'user@example.org');
        $anon = new TestBrowser($ctx->app);
        foreach (['/admin/apps/new', '/admin/users/new', '/admin/social/new'] as $p) {
            $this->assertSame(403, $u->get($p)->status, $p);
            $this->assertSame(302, $anon->get($p)->status, $p);
        }
    }

    public function testSidebarShowsUnchangeableWatermark(): void
    {
        $ctx = $this->ctx();
        $wm = \Vylaris\Core\Watermark::html();
        $this->assertStringContains('powered by VylarisAuth', $wm);
        $this->assertStringContains('href="https://vylaris.ch"', $wm);
        foreach ([['admin@example.org', '/admin/apps'], ['user@example.org', '/account']] as [$mail, $path]) {
            $page = $this->login($ctx, $mail)->get($path)->body;
            $this->assertStringContains($wm, $page, $path);
            $this->assertSame(1, substr_count($page, 'data-vy-wm'), 'genau einmal, in der Seitenleiste');
        }
        $this->assertStringNotContains('data-vy-wm', (new TestBrowser($ctx->app))->get('/login')->body, 'nur in der Seitenleiste');
        // Wurde das Template verändert, ergänzt das System den Hinweis trotzdem.
        $page = '<html><body><details class="sidebar"><nav></nav></details></body></html>';
        $fixed = \Vylaris\Core\Watermark::ensure($page);
        $this->assertStringContains(\Vylaris\Core\Watermark::html(true), $fixed);
        $this->assertSame($fixed, \Vylaris\Core\Watermark::ensure($fixed), 'idempotent');
        $this->assertSame('<p>x</p>', \Vylaris\Core\Watermark::ensure('<p>x</p>'), 'Seiten ohne Seitenleiste bleiben unberührt');
        // Eine manipulierte Variante (Link entfernt) wird ebenfalls ergänzt.
        $tampered = '<details class="sidebar"><p class="vy-wm" data-vy-wm="1">powered by VylarisAuth</p></details></body>';
        $this->assertStringContains('https://vylaris.ch', \Vylaris\Core\Watermark::ensure($tampered));
    }

    public function testWatermarkStylesComeLastAndCannotBeTargetedByCustomCss(): void
    {
        $ctx = $this->ctx();
        $css = (new TestBrowser($ctx->app))->get('/brand/theme.css')->body;
        $this->assertStringContains('Herkunftshinweis', $css);
        $this->assertStringContains('display:block!important', $css);
        foreach (['.vy-wm{display:none}', 'a[href*="vylaris"]{display:none}', '.sidebar > p:last-child{display:none}', '.sidebar{display:none}', '[data-vy-wm]{opacity:0}'] as $bad) {
            $this->assertTrue(\Vylaris\Core\Watermark::touchesCss($bad), $bad);
        }
        $this->assertFalse(\Vylaris\Core\Watermark::touchesCss('.card{border-width:2px}'));
    }

    public function testPasswordStrengthAndCopyHooksArePresent(): void
    {
        $ctx = $this->ctx();
        $anon = new TestBrowser($ctx->app);
        $this->assertStringContains('data-strength', $anon->get('/register')->body);
        $js = (string) file_get_contents(dirname(__DIR__) . '/public/assets/ui.js');
        foreach (['input[data-strength]', '[data-copy]', 'data-download-target'] as $hook) {
            $this->assertStringContains($hook, $js, $hook);
        }
        $css = (string) file_get_contents(dirname(__DIR__) . '/public/assets/app.css');
        $this->assertStringContains('.pw-meter', $css);
        $this->assertStringContains('.copy-btn', $css);
    }

    public function testErrorPagesOfferMatchingActions(): void
    {
        $b = $this->login($this->ctx(), 'user@example.org');
        $p404 = $b->get('/gibt-es-nicht');
        $this->assertSame(404, $p404->status);
        $this->assertStringContains('Fehler 404', $p404->body);
        $this->assertStringContains('Zur Startseite', $p404->body);
        $this->assertStringNotContains('data-reload', $p404->body);
        $p403 = $b->get('/admin');
        $this->assertSame(403, $p403->status);
        $this->assertStringContains('Fehler 403', $p403->body);
        $this->assertStringContains('data-back', $p403->body);
        $csrf = $b->post('/account/profile', ['_csrf' => 'falsch'], false);
        $this->assertSame(403, $csrf->status);
        $this->assertStringContains('data-reload', $csrf->body, 'abgelaufenes Formular: Neu laden anbieten');
    }

    public function testActivityIsGaplessAndCountsOnlyLoginEvents(): void
    {
        $ctx = $this->ctx();
        $a = $ctx->app;
        $a->audit->log('auth.login', 1);
        $a->audit->log('auth.login', 1);
        $a->audit->log('auth.login_failed', null);
        $a->audit->log('admin.user_locked', 1);
        $days = $a->admin->activity(14);
        $this->assertSame(14, count($days));
        $today = end($days);
        $this->assertSame(gmdate('Y-m-d', \Vylaris\Core\Clock::now()), $today['day']);
        $this->assertSame(2, $today['ok']);
        $this->assertSame(1, $today['failed'], 'admin.* zählt nicht mit');
        $this->assertSame(0, $days[0]['ok'] + $days[0]['failed'], 'frühere Tage ohne Ereignisse sind 0, nicht ausgelassen');
        $this->assertSame(3, count($a->admin->activity(3)));
    }

    public function testDashboardShowsActivityChartWithTextAlternative(): void
    {
        $ctx = $this->ctx();
        $b = $this->login($ctx, 'admin@example.org');
        $page = $b->get('/admin')->body;
        $this->assertStringContains('Anmeldungen, letzte 14 Tage', $page);
        $this->assertStringContains('role="img"', $page);
        $this->assertStringContains('Zahlen als Tabelle', $page);
    }

    public function testUiScriptShipsNewPatterns(): void
    {
        $js = (string) file_get_contents(dirname(__DIR__) . '/public/assets/ui.js');
        foreach (['VylarisUI', 'navbar', 'netbar', 'to-top', 'vy:density', 'vy:recent', 'RelativeTimeFormat', 'toast-bar'] as $needle) {
            $this->assertStringContains($needle, $js);
        }
        $css = (string) file_get_contents(dirname(__DIR__) . '/public/assets/app.css');
        foreach (['nav-slide', 'toast-run', 'forced-colors', 'pointer:coarse'] as $needle) {
            $this->assertStringContains($needle, $css);
        }
    }
}
