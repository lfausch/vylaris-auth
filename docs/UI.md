# Oberfläche: Muster und Entscheidungen

Die Oberfläche ist serverseitig gerendert (PHP-Templates, Tailwind, Boxicons) mit einem kleinen, abhängigkeitsfreien Skript `public/assets/ui.js`. Ohne JavaScript bleibt alles bedienbar; das Skript ergänzt nur Komfort.

## Bausteine (CSS: `assets-src/input.css`, Ebene `components`)

| Baustein | Klassen / Einstieg |
|---|---|
| Karten, Kennzahlen, Leerzustand | `.card`, `.stat`, `.empty` |
| Buttons | `.btn` + `-primary` / `-secondary` / `-danger` / `-outline-danger`, `-sm`; Ladezustand `.is-loading` (automatisch beim Absenden) |
| Hinweise | `.alert` + `-ok` / `-err` / `-warn`; Erfolgsmeldungen werden zu Toasts |
| Toasts per Skript | `VylarisUI.toast('Text', 'ok' \| 'err' \| 'info', ms)` – 0 = bleibt stehen |
| Fortschritt | `.progress`; Seitenwechsel: `.navbar` (unbestimmt) |
| Skeleton | `.skeleton` (Bausteine für künftig asynchron nachgeladene Bereiche) |
| Fehlerseite | `templates/error.php`, Aktionen je Statuscode |
| Zeitleiste / Release-Notizen | `.vtl`, `.notes`, `.kind-*` |

## Bewegung

Zentral über `--dur-fast` (120 ms), `--dur` (180 ms), `--dur-slow` (300 ms) und `--ease`. Es gibt bewusst **keine Klick-/Press-Animationen** auf Buttons; Hover darf animieren. `prefers-reduced-motion` schaltet Animationen ab (die Toast-Zeit läuft per Timer, nicht per Animation).

## Verhalten (ui.js)

- **Seitenwechsel:** unbestimmte Leiste oben, erst nach 200 ms Wartezeit (kein erfundener Prozentwert); Inhalt wird leicht abgedunkelt. Sicherheits-Stopp nach 15 s (Downloads verlassen die Seite nicht).
- **Offline:** Hinweisleiste anhand `navigator.onLine`; Formulare werden dann nicht abgesendet, Eingaben bleiben erhalten.
- **Toasts:** Restzeit-Balken, Pause bei Maus/Fokus, höchstens 4 gleichzeitig.
- **Zeiten:** `<time class="ts">` zeigt Ortszeit; außerhalb von Datentabellen relativ bis 7 Tage („vor 5 Minuten“). Tooltip: absolute Ortszeit und UTC. Tabellen bleiben absolut (Genauigkeit im Audit-Log).
- **Formulare:** Zeichenzähler ab `maxlength` 20, selbstwachsende Textfelder, Fehlerhinweis wird in den Blick geholt und (wenn nichts anderes den Fokus hat) fokussiert, Doppelabsenden-Schutz, Warnung bei ungespeicherten Änderungen (`data-dirty-guard`).
- **Tabellen:** Dichte „Kompakt“ ab 6 Zeilen (merkt sich die Wahl), Sammelauswahl, Karten auf dem Handy.
- **Navigation:** Schnellsuche (Strg/Cmd+K oder `/`) mit „Zuletzt besucht“ (nur Konsolenbereich, lokal im Browser), Kürzel (`?`), Nach-oben-Knopf ab 700 px Scroll.

## Barrierefreiheit

Sichtbarer Fokus, Skip-Link, `aria-live` für Toasts und Verbindungshinweis, Statusabzeichen mit Text (nicht nur Farbe), Touch-Ziele ≥ 44 px bei `pointer: coarse`, Konturen im Kontrastmodus (`forced-colors`), Diagramme mit Textalternative und Tabelle, `prefers-reduced-motion`.

## Daten statt Dekoration

Das Dashboard zeigt „Anmeldungen, letzte 14 Tage“ aus dem Audit-Log (`AdminService::activity()`): lückenlose Tage in UTC, Skala ab 0, Maximum beschriftet. Es gibt keine simulierten Statuswerte; Fortschrittsanzeigen ohne bekannten Fortschritt sind unbestimmt.

## Bewusst nicht umgesetzt

Weil die Anwendung serverseitig rendert und keine Daten asynchron nachlädt, entfallen: Skeleton-Seiten, Infinite Scroll, virtuelle Listen, Kanban, Drag & Drop, Spalten-Größenänderung, Echtzeit-Benachrichtigungscenter, WebSocket-Status, Onboarding-Tour (die „Erste Schritte“-Liste und „Neu in Version“ erfüllen den Zweck). Tabellen- und Listenfilter laufen serverseitig und sind als Link teilbar.
