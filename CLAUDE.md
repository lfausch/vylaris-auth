# Hinweise für Claude (Repository-Regeln)

## Entwicklung und Releases

* Entwickelt wird auf dem Branch **`canary`**. `beta` und `main` werden nie direkt gepusht, sondern nur von den Release-Workflows per Fast-Forward fortgeschrieben. Aufbau und Details: `docs/RELEASES.md`.
* Releases entstehen **ausschliesslich** über die manuellen Workflows `beta-release.yml`, `stable-release.yml`, `beta-bypass.yml`. Tags und Releases nie von Hand anlegen, nie überschreiben.
* Versionen: `VERSION` (`x.y.z`, ohne „v“) und der Eintrag `## x.y.z – Datum` in `CHANGELOG.md` gehören zum Commit auf `canary`; ohne sie bricht der Workflow ab.

## Beta-Release (Claude darf gezielt starten)

Nur nach einer abgeschlossenen, zusammengehörenden Entwicklungsaufgabe, und erst wenn:

1. die Änderungen vollständig sind (keine halbfertigen Stände),
2. alle Tests erfolgreich sind (`php tests/run.php`),
3. die Änderungen auf `canary` gepusht sind und `VERSION` sowie `CHANGELOG.md` stimmen.

Dann:

```bash
gh workflow run beta-release.yml --ref main            # optional -f dry_run=true für einen Probelauf
gh run list --workflow beta-release.yml --limit 1      # Lauf finden
gh run watch <run-id> --exit-status                    # auf den Abschluss warten
gh release view <tag>                                  # Ergebnis prüfen (Pre-Release, richtiger Tag)
```

Erst nach bestätigtem Erfolg melden: veröffentlichte Version und Tag. Fehlgeschlagene Läufe als fehlgeschlagen melden, nie als Erfolg.

**Nicht erlaubt:** Release bei jedem Push oder nach jedem kleinen Fix, Veröffentlichen unvollständiger Stände, Erfolg melden bevor GitHub ihn bestätigt hat.

## Stable-Release

Bleibt eine manuelle Freigabe der Person. Claude startet `stable-release.yml` nur, wenn die Person ausdrücklich einen Stable-Release verlangt, und **nie** von sich aus nach einem Beta-Release.

## Beta-Bypass (canary direkt nach main)

Nur auf ausdrückliche Anweisung oder eindeutige Freigabe der Person, nie als Ersatz für den normalen Beta-Release. Vor dem Start klar sagen, dass

* `beta` übersprungen wird,
* der aktuelle Stand von `canary` direkt produktiv veröffentlicht wird,
* ein regulärer Stable-Release entsteht.

Start: `gh workflow run beta-bypass.yml --ref main -f confirm=BETA-UEBERSPRINGEN`.

## Sonstiges

* Keine Zugangsdaten oder Tokens ins Repository. Ist der Zugriff auf GitHub Actions nicht möglich, das offen sagen und der Person die manuellen Schritte nennen, statt Releases anders zu erzeugen.
