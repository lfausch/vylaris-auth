<?php
declare(strict_types=1);

namespace Vylaris\Service;

use Vylaris\Core\{Clock, Database};

/** Sicherheits-Audit-Log. Niemals Passwörter, Tokens oder Geheimnisse übergeben. */
final class AuditLogger
{
    private const FORBIDDEN_KEYS = ['password', 'passwort', 'token', 'secret', 'code', 'authorization', 'cookie', 'assertion', 'challenge'];

    private ?string $ip = null;
    private ?string $ua = null;
    private ?WebhookNotifier $webhook = null;
    /** @var ?callable(int,string,?string):void */
    private $newDeviceHook = null;

    public function __construct(private Database $db)
    {
    }

    /** Wird nach einer Anmeldung von einem bisher unbekannten Gerät aufgerufen (nicht bei der allerersten Anmeldung). */
    public function onNewDevice(?callable $hook): void
    {
        $this->newDeviceHook = $hook;
    }

    public function setWebhook(?WebhookNotifier $w): void
    {
        $this->webhook = $w;
    }

    public function setContext(string $ip, string $userAgent): void
    {
        $this->ip = $ip;
        $this->ua = mb_substr($userAgent, 0, 255);
    }

    public function log(string $event, ?int $userId = null, array $details = [], ?int $actorId = null, ?string $clientId = null): void
    {
        $newDevice = $event === 'auth.login' && $userId !== null && $this->ua !== null && $this->newDeviceHook !== null
            && $this->hasLogins($userId) && !$this->seenDevice($userId, $this->ua);
        $this->db->insert('audit_log', [
            'created_at' => Clock::db(),
            'event' => $event,
            'user_id' => $userId,
            'actor_id' => $actorId,
            'client_id' => $clientId,
            'ip' => $this->ip,
            'user_agent' => $this->ua,
            'details' => $details ? json_encode(self::scrub($details), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ]);
        if ($newDevice) {
            ($this->newDeviceHook)($userId, (string) $this->ua, $this->ip);
        }
        if ($this->webhook !== null && $this->webhook->enabled() && $this->webhook->wants($event)) {
            $this->webhook->send(['event' => $event, 'time' => gmdate('c'), 'user_id' => $userId, 'actor_id' => $actorId, 'client_id' => $clientId, 'ip' => $this->ip, 'details' => $details ? self::scrub($details) : new \stdClass()]);
        }
    }

    /** Entfernt vorsorglich sensible Schlüssel aus Detaildaten. */
    public static function scrub(array $details): array
    {
        $out = [];
        foreach ($details as $k => $v) {
            $lk = strtolower((string) $k);
            foreach (self::FORBIDDEN_KEYS as $bad) {
                if (str_contains($lk, $bad)) {
                    $out[$k] = '[entfernt]';
                    continue 2;
                }
            }
            $out[$k] = is_array($v) ? self::scrub($v) : (is_string($v) ? mb_substr($v, 0, 300) : $v);
        }
        return $out;
    }

    /**
     * @param ?string $event  exakter Name; mit Endung "*" als Präfix (z. B. "admin.*")
     * @param ?string $from   Datum YYYY-MM-DD (UTC, inklusive)
     * @param ?string $to     Datum YYYY-MM-DD (UTC, inklusive)
     * @param ?string $text   Volltext in Ereignis, Details, IP, Client
     */
    public function recent(int $limit = 100, ?string $event = null, ?int $userId = null, ?string $from = null, ?string $to = null, ?string $text = null): array
    {
        $sql = 'SELECT * FROM audit_log WHERE 1=1';
        $p = [];
        if ($event !== null && $event !== '') {
            if (str_ends_with($event, '*')) {
                $sql .= " AND event LIKE ? ESCAPE '!'";
                $p[] = self::like(substr($event, 0, -1)) . '%';
            } else {
                $sql .= ' AND event = ?';
                $p[] = $event;
            }
        }
        if ($userId !== null) {
            $sql .= ' AND user_id = ?';
            $p[] = $userId;
        }
        if ($from !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $sql .= ' AND created_at >= ?';
            $p[] = $from . ' 00:00:00';
        }
        if ($to !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $sql .= ' AND created_at <= ?';
            $p[] = $to . ' 23:59:59';
        }
        if ($text !== null && trim($text) !== '') {
            $like = '%' . self::like(mb_substr(trim($text), 0, 100)) . '%';
            $sql .= " AND (event LIKE ? ESCAPE '!' OR details LIKE ? ESCAPE '!' OR ip LIKE ? ESCAPE '!' OR client_id LIKE ? ESCAPE '!')";
            array_push($p, $like, $like, $like, $like);
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . max(1, min(5000, $limit));
        return $this->db->all($sql, $p);
    }

    private static function like(string $s): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s);
    }

    /** Wurde dieses Gerät (User-Agent) für den Benutzer schon bei einer früheren Anmeldung gesehen? */
    public function seenDevice(int $userId, string $userAgent): bool
    {
        return $this->db->one("SELECT 1 AS x FROM audit_log WHERE event = 'auth.login' AND user_id = ? AND user_agent = ? LIMIT 1", [$userId, mb_substr($userAgent, 0, 255)]) !== null;
    }

    public function hasLogins(int $userId): bool
    {
        return $this->db->one("SELECT 1 AS x FROM audit_log WHERE event = 'auth.login' AND user_id = ? LIMIT 1", [$userId]) !== null;
    }

    /** Entfernt Einträge, die älter als die Aufbewahrungsfrist sind. */
    public function purge(int $days): int
    {
        return $this->db->run('DELETE FROM audit_log WHERE created_at < ?', [\Vylaris\Core\Clock::db(\Vylaris\Core\Clock::now() - max(30, $days) * 86400)])->rowCount();
    }
}
