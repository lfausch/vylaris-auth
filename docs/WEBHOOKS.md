# Webhook für Sicherheitsereignisse

In `config/config.php`:

```php
'webhooks' => [
    'url'    => 'https://hooks.example.org/vylarisauth', // nur https
    'secret' => 'langes-zufälliges-geheimnis',           // optional, für die Signatur
    'events' => ['admin.', 'mfa.totp_disabled', 'auth.new_device'], // optional
],
```

Ein Eintrag mit Punkt am Ende ist ein Präfix (`admin.` = alle Admin-Aktionen). Ohne `events` gilt eine Vorgabe mit sicherheitsrelevanten Ereignissen.

Anfrage: `POST` mit JSON `{event, time, user_id, actor_id, client_id, ip, details}`. Header `X-Vylaris-Event` und, falls ein Secret gesetzt ist, `X-Vylaris-Signature: sha256=<HMAC-SHA256 des Bodys>`. Passwörter, Tokens und Secrets werden wie im Audit-Log entfernt. Zieladressen in privaten Netzen werden abgelehnt. Test: Administration → System → Systemstatus.
