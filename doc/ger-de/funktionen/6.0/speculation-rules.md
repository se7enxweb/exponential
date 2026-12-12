# Vorladen beim Überfahren: Speculation Rules

Diese Seite ist für alle, bei denen Klicks zwischen den Seiten einer Website sofort wirken sollen, auch für Besucher
weit weg vom Server. Sie erklärt, was Exponential 6.0.15 dafür mitbringt, wie ein Siteaccess es einschaltet, jede
Einstellung, welche Links nie vorab geladen werden und wie Zähler und der Request Shield eine vorab geladene Seite
behandeln. Die vollständige Referenz steht auf Englisch: [Hover preloading: speculation rules](../../../eng-us/features/6.0/speculation-rules.md).

## Kurz

- Das Seitenlayout schreibt einen Block `<script type="speculationrules">` in den `<head>`. Er sagt dem Browser,
  welche Links der Seite er vor dem Klick laden darf: die eigenen Links der Website (gleiche Herkunft), außer denen,
  die die Einstellungen ausschließen.
- Mit der Eagerness **moderate** (Standard) lädt der Browser einen Link, wenn der Zeiger etwa 200 ms darauf ruht oder
  ein Finger ihn berührt. Der Klick zeigt dann eine Seite, die schon da ist.
- **prefetch** (Standard) holt nur das HTML der Seite; bis zum Klick läuft nichts davon. **prerender** baut die Seite
  zusätzlich unsichtbar auf (ihre Skripte laufen): nur für Websites, deren Seiten beim Laden nichts auslösen, was ohne
  Besuch nicht passieren darf.
- **Nur anonyme Besucher** bekommen den Block, **nur** bei GET-Anfragen, **nie** im Admin- oder Redaktions-Siteaccess
  und nie in einem Siteaccess, der eine Anmeldung verlangt.
- **Standardmäßig aus.** Browser ohne die Schnittstelle ignorieren den Block.

## Einschalten

```ini
# settings/siteaccess/<siteaccess>/site.ini.append.php
[SpeculationSettings]
Enabled=true
```

Das Standard-Seitenlayout bindet den Block ein. Ein Design mit eigenem Seitenlayout ergänzt im `<head>`
`{include uri='design:page_head_speculation_rules.tpl'}` (oder `{speculation_rules()}`), außerhalb jedes
`{cache-block}`, den angemeldete und anonyme Besucher teilen.

## Einstellungen

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `Enabled` | `false` | `true` schreibt den Block. |
| `Mode` | `prefetch` | `prefetch` oder `prerender`. |
| `Eagerness` | `moderate` | `conservative`, `moderate`, `eager`, `immediate`. |
| `AnonymousOnly` | `true` | `true`: nie für angemeldete Benutzer. |
| `ExcludeSiteAccesses[]` | `admin`, `edit` | Siteaccesses ohne Block. |
| `ExcludePaths[]` | Anmelden, Abmelden, Benutzerseiten, Bearbeiten, Aktionen, Abstimmungen, Downloads, `/layout/*`, Admin | URL-Muster; ein Muster mit `/` am Anfang gilt auch hinter jedem Präfix (`/user/*` schließt `/ger/user/login` aus). |
| `ExcludeSelectors[]` | `[rel~=nofollow]`, `[data-no-prefetch]`, `[download]`, `[href*="?"]`, `form *`, `[onclick]` | CSS-Selektoren von Links, die nie vorab geladen werden. |

## Zähler und Request Shield

Eine Anfrage, die der Browser vor dem Klick stellt, trägt den Header `Sec-Purpose: prefetch`
(`expSpeculationRules::isSpeculative()`).

- **Der Aufrufzähler** liest Zugriffsprotokolle. Ein Protokoll mit diesem Header (Apache: `"%{Sec-Purpose}i"` am Ende
  des `LogFormat`, nginx: `"$http_sec_purpose"`, eigenes Format: Gruppe `purpose` in `LineRegexp`) zählt solche
  Zeilen nicht (Grund `speculative`).
- **Der Request Shield** (exp_request_shield nach 0.0.1.17) zeigt einer solchen Anfrage nie die Browserprüfung und nie
  ein 429: Er lehnt sie mit einem kurzen 503 ab, den der Browser verwirft; der Klick selbst trifft den Shield wie
  immer. Sie zählt weiter in den Budgets, und seine Statistik zählt sie nicht als Seitenaufruf.
