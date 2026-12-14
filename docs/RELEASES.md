# Release-System

Releases entstehen ausschliesslich über drei manuell gestartete GitHub-Actions-Workflows. Ein normaler Push erzeugt nie einen Release.

## Branch-Struktur

| Branch | Inhalt |
|---|---|
| `canary` | Aktive Entwicklung: neue Funktionen und Bugfixes. Hier wird gearbeitet und gepusht. |
| `beta` | Nur bewusst veröffentlichte Beta-Stände (jeder Stand hat einen Beta-Tag). |
| `main` | Nur freigegebene Stable-Stände. Standard-Branch; von hier lesen der Updater und die Workflow-Definitionen. |

Wege: **`canary` → `beta` → `main`** (regulär) oder **`canary` → `main`** (Beta-Bypass, Sonderfall).

Die Übernahme erfolgt immer als **Fast-Forward** auf genau den geprüften Quellcommit: kein Merge-Commit, kein Force-Push. Dadurch ist der Zielbranch nach dem Release bit-identisch mit dem Quellcommit, und der Tag zeigt auf diesen Commit. Ist ein Fast-Forward nicht möglich (Zielbranch enthält Commits, die in der Quelle fehlen), bricht der Workflow ab und listet die abweichenden Commits. Lösung: den Zielbranch in die Quelle einarbeiten und neu starten.

## Workflows

Alle drei: Trigger **nur** `workflow_dispatch`; gemeinsame Concurrency-Gruppe `release-pipeline` (Läufe warten aufeinander, nichts wird abgebrochen); Rechte standardmässig leer, `contents: read` für die Prüfphase, `contents: write` nur für das Veröffentlichen. Die Logik liegt in `.github/scripts/release.sh` und stammt immer vom Stand, mit dem der Workflow gestartet wurde (nicht vom Quellbranch).

Ablauf je Workflow: **verify** (Quellcommit festhalten, Version/Tag berechnen, Konsistenz prüfen, Lint und Tests auf genau diesem Commit) → **publish** (Zielbranch per Fast-Forward, annotierter Tag, GitHub-Release, Bestätigung von GitHub abwarten und prüfen).

| Workflow | Datei | Quelle → Ziel | Ergebnis |
|---|---|---|---|
| Beta-Release | `beta-release.yml` | `canary` → `beta` | Tag `vX.Y.Z-beta.N`, **Pre-Release**, Name „VylarisAuth vX.Y.Z Beta N“ |
| Stable-Release | `stable-release.yml` | `beta` → `main` | Tag `vX.Y.Z`, regulärer Release (Latest), Name „VylarisAuth vX.Y.Z“ |
| Beta-Bypass | `beta-bypass.yml` | `canary` → `main` | Tag `vX.Y.Z`, regulärer Release (Latest), Notizen mit Bypass-Hinweis |

Der Projektname im Release-Titel kommt aus der ersten Überschrift der `README.md` (Variable `PROJECT_NAME` überschreibt ihn).

### Eingaben

| Eingabe | Workflows | Bedeutung |
|---|---|---|
| `version` | alle (optional) | Erwartete Version `x.y.z`. Muss mit `VERSION` im Quellbranch übereinstimmen, sonst Abbruch (Sicherheitsnetz gegen Vertipper). |
| `dry_run` | alle (optional) | Probelauf: alles prüfen, Tests laufen, Release-Notizen erzeugen und im Lauf-Protokoll zeigen, aber **nichts** verändern. |
| `confirm` | nur Beta-Bypass (Pflicht) | Exakt `BETA-UEBERSPRINGEN`. Ohne diesen Wert bricht der Lauf sofort ab. |

### Starten

Oberfläche: Repository → **Actions** → Workflow wählen → **Run workflow** (Branch `main`).

CLI (Beispiele):

```bash
gh workflow run beta-release.yml --ref main                      # Beta aus canary
gh workflow run beta-release.yml --ref main -f dry_run=true      # Probelauf
gh workflow run stable-release.yml --ref main                    # Stable aus beta
gh workflow run beta-bypass.yml --ref main -f confirm=BETA-UEBERSPRINGEN
gh run list --workflow beta-release.yml --limit 3                # Lauf finden
gh run watch <run-id> --exit-status                              # Abschluss abwarten
gh release view <tag>                                            # Ergebnis prüfen
```

## Versionierung

* **Einzige Quelle:** die Datei `VERSION` (`x.y.z`, SemVer, ohne „v“, ohne Zusatz). Der Updater vergleicht `VERSION` mit dem Tag des neuesten Releases (er entfernt ein führendes „v“) und ignoriert Pre-Releases und Entwürfe.
* **Konsistenz (Pflicht, sonst Abbruch):** `CHANGELOG.md` enthält `## x.y.z – Datum`; falls `package.json`/`composer.json` ein Feld `version` haben, stimmt es überein.
* **Vor dem Beta-Release** auf `canary` also `VERSION` erhöhen und den Changelog-Eintrag schreiben. Der Workflow ändert Dateien nie selbst, damit der veröffentlichte Commit exakt der geprüfte ist.
* **Beta-Nummer:** automatisch höchste vorhandene `vX.Y.Z-beta.N` + 1 (beginnt bei 1). Gibt es für den aktuellen Commit bereits eine Beta, passiert nichts (kein Duplikat).
* **Stable-Tag:** `vX.Y.Z`. Für die Prüfung „bereits veröffentlicht“ zählen auch ältere Tags ohne „v“ (z. B. `3.1.0`). Existiert der Tag auf demselben Commit, endet der Lauf erfolgreich ohne Änderung; auf einem anderen Commit bricht er ab. Tags und Releases werden nie überschrieben.
* **Stable nur aus einer Beta:** der aktuelle Stand von `beta` muss genau der mit `vX.Y.Z-beta.N` getaggte Commit sein; Stable erhält dieselbe Version. Beta-Releases für eine bereits als Stable veröffentlichte Version sind gesperrt (zuerst `VERSION` erhöhen).

## Release-Notizen

Automatisch erzeugt aus: Kopftabelle (Version, Typ, Quell- und Zielbranch, Quellcommit, Tag), dem Changelog-Abschnitt der Version, einem separaten Block „Breaking Changes“ (Changelog-Zeilen mit „Breaking“), und den Commits seit dem letzten entsprechenden Release (Beta: letzter Tag; Stable/Bypass: letzter Stable-Tag), gruppiert nach Neu/Fehlerbehebungen/Verbesserungen anhand des Commit-Präfixes (`feat:`/`fix:`/…; `BREAKING`/`!:` als Breaking). Der Beta-Bypass enthält zusätzlich den Hinweis, dass die Beta-Stufe übersprungen wurde.

## Berechtigungen, Authentifizierung, Branch-Schutz

* Standard: das eingebaute `GITHUB_TOKEN` (kein Secret nötig). Repository-Einstellung: **Settings → Actions → General → Workflow permissions → Read and write permissions**.
* **Grenze des `GITHUB_TOKEN`:** Enthält der zu übernehmende Stand Änderungen an `.github/workflows/**`, darf er nicht gepusht werden („refusing to allow a GitHub App to create or update workflow“). Dann ein Secret **`RELEASE_TOKEN`** anlegen (Fine-grained PAT oder GitHub-App-Token mit *Contents: write* und *Workflows: write* nur für dieses Repository). Die Workflows verwenden es automatisch, sobald es existiert. (Die Workflows lösen sich nicht gegenseitig aus, dafür wird kein Token gebraucht.)
* **Branch-Schutz:** `main`/`beta` mit „Require a pull request“ verhindern den Fast-Forward-Push. Entweder `github-actions[bot]` bzw. den Token-Besitzer als Ausnahme („Allow specified actors to bypass required pull requests“) eintragen oder die Regel für Pushes auf diese beiden Branches lockern. Force-Pushes bleiben überall verboten. Empfohlen: `canary` ungeschützt oder mit Statusprüfung, `beta`/`main` nur Release-Pushes erlauben.
* **Freigabe-Schutz (optional):** Die Publish-Jobs von Stable und Bypass laufen in den Environments `release-stable` bzw. `release-bypass`. Unter **Settings → Environments** lassen sich dort *Required reviewers* setzen; dann braucht jeder Lauf eine Bestätigung im Browser.

## Fehlerbehandlung

* Scheitern Prüfung oder Tests, wird nichts veröffentlicht.
* Reihenfolge beim Veröffentlichen: Branch (Fast-Forward) → Tag → Release. Schlägt das Erstellen des Releases fehl, wird der soeben gesetzte Tag wieder entfernt; der bereits nachgezogene Zielbranch bleibt (er steht auf einem geprüften Commit) und ein erneuter Start setzt sauber fort.
* Ein erneuter Start nach Erfolg erzeugt kein Duplikat (siehe Versionierung).
* Alle Meldungen stehen im Lauf-Protokoll und in der Zusammenfassung des Laufs.

## Claude-Integration

Die verbindlichen Regeln für Claude stehen in `CLAUDE.md` (Repository-Wurzel):

* **Beta:** Nach einer abgeschlossenen, zusammengehörenden Aufgabe (vollständig, Tests grün, Änderungen auf `canary` gepusht, `VERSION`/Changelog gesetzt) darf Claude `beta-release.yml` gezielt starten, den Lauf bis zum Abschluss beobachten (`gh run watch --exit-status`), den Release mit `gh release view` prüfen und erst dann Version und Tag melden. Kein Release bei jedem Push oder Fix.
* **Stable:** nur auf ausdrücklichen Auftrag der Person; Claude startet ihn nie von sich aus nach einem Beta-Release.
* **Beta-Bypass:** nur auf ausdrückliche Anweisung oder Freigabe. Vorher weist Claude klar darauf hin, dass `beta` übersprungen wird, der Stand von `canary` direkt produktiv geht und ein regulärer Stable-Release entsteht.
* Authentifizierung: vorhandene GitHub-CLI (`gh auth status`) bzw. GitHub-Integration der Umgebung. Es werden keine Zugangsdaten im Repository abgelegt.
