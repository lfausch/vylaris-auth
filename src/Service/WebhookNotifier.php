<?php
declare(strict_types=1);

namespace Vylaris\Service;

use Vylaris\Core\Config;
use Vylaris\Social\HttpClient;

/**
 * Meldet ausgewählte Sicherheitsereignisse an eine Webhook-URL (z. B. Slack-Brücke, SIEM).
 * Konfiguration: webhooks.url (https), webhooks.secret (HMAC-SHA256), webhooks.events (Präfixe).
 * Der Versand ist fehlertolerant (kurze Zeit, Fehler werden nur gemerkt) und nutzt den SSRF-geschützten HTTP-Client.
 */
final class WebhookNotifier
{
    public const DEFAULT_EVENTS = ['admin.', 'mfa.totp_disabled', 'mfa.passkey_removed', 'auth.password_changed', 'auth.password_reset', 'auth.login_blocked_locked', 'auth.new_device', 'client.secret_rotated', 'client.revoked', 'oidc.refresh_reuse_detected', 'oidc.code_replay', 'update.installed'];

    private ?string $lastError = null;
    private bool $busy = false;

    public function __construct(private Config $config, private HttpClient $http)
    {
    }

    public function url(): string
    {
        $u = trim((string) $this->config->get('webhooks.url', ''));
        return str_starts_with($u, 'https://') ? $u : '';
    }

    public function enabled(): bool
    {
        return $this->url() !== '';
    }

    /** @return string[] */
    public function events(): array
    {
        $e = $this->config->get('webhooks.events', self::DEFAULT_EVENTS);
        return is_array($e) ? array_values(array_filter(array_map('strval', $e))) : self::DEFAULT_EVENTS;
    }

    public function wants(string $event): bool
    {
        foreach ($this->events() as $p) {
            if ($event === $p || (str_ends_with($p, '.') && str_starts_with($event, $p))) {
                return true;
            }
        }
        return false;
    }

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    /** @return bool true bei HTTP 2xx */
    public function send(array $payload): bool
    {
        if (!$this->enabled() || $this->busy) {
            return false;
        }
        $this->busy = true;
        try {
            $body = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $headers = ['Content-Type: application/json', 'X-Vylaris-Event: ' . ($payload['event'] ?? 'test')];
            $secret = (string) $this->config->get('webhooks.secret', '');
            if ($secret !== '') {
                $headers[] = 'X-Vylaris-Signature: sha256=' . hash_hmac('sha256', $body, $secret);
            }
            $res = $this->http->request('POST', $this->url(), $headers, $body);
            $ok = $res->status >= 200 && $res->status < 300;
            $this->lastError = $ok ? null : 'HTTP ' . $res->status;
            return $ok;
        } catch (\Throwable $e) {
            $this->lastError = mb_substr($e->getMessage(), 0, 200);
            return false;
        } finally {
            $this->busy = false;
        }
    }
}
