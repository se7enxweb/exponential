# Der Gliederungsbrowser: /layout/set/outline/

Lesen Sie diese Seite, wenn Sie eine Seite Ihrer Site und alles darunter als Gliederung zeigen möchten, die ein Leser
Punkt für Punkt auf- und zuklappt: die Überschriften, Absätze, Listen, Links, Bilder und Daten der Seite, und darunter
die Seiten unter ihr, von denen sich jede wiederum in ihre eigene Gliederung öffnet. Die Seite erklärt, wie man den
Gliederungsbrowser benutzt, einstellt, neu gestaltet, seine Teile einzeln verwendet und erweitert.

Siehe auch: [Layout-Sets](../../anleitungen/layout-sets.md) (alle `/layout/set/`-Layouts, wie sie arbeiten),
[Eine Seite drucken und ihre Gliederung](../../hilfe/drucken-und-gliederungen.md) (Druck und OPML, für Redakteure),
[Eine Seite als Gliederung lesen](../../hilfe/gliederungsbrowser.md) (die Hilfeseite für Leser und Redakteure),
[OPML 2.0](http://opml.org/spec2.opml) (das Gliederungsformat, mit dem der Browser seine Daten teilt).

## Kurz gesagt

- Setzen Sie `/layout/set/outline` vor eine beliebige Adresse der Site: `https://example.com/layout/set/outline/about`.
- Die Seite lädt als Baum, **jeder Punkt geschlossen**. Ein Keil (▸) vor einem Punkt öffnet ihn; Text, Link und Datum
  des Punkts stehen in einer Zeile.
- Die ersten Punkte sind der **eigene Inhalt** der Seite, gelesen aus der Seite, wie sie ausgegeben wird (dieselben
  Daten wie die OPML-Fassung unter `/layout/set/opml/`): Überschriften werden zu Punkten, die enthalten, was ihnen folgt,
  Absätze und Listeneinträge sind Punkte, Links führen zu ihren Seiten, Bilder heißen nach ihrer Beschreibung oder
  ihrem Dateinamen, Daten stehen neben dem Punkt.
- Der letzte Punkt, **Unterelemente**, listet die Seiten unterhalb der Seite. Jede davon öffnet sich in
  **ihre eigene Inhaltsgliederung** und ihre eigenen *Unterelemente*, geladen beim Öffnen, so tief der
  Inhalt reicht, begrenzt durch eine Einstellung.
- Funktioniert mit der Tastatur (ein WAI-ARIA-Baum), mit einem Screenreader, auf dem Telefon, bei 200 % Zoom, hell und
  dunkel, und ohne JavaScript (jeder Punkt ist dann ein `<details>`-Element, das der Browser selbst öffnet).
- Alles wird wie die normale Seite zwischengespeichert und beim Veröffentlichen von Inhalt erneuert.
- Einstellungen in `settings/layout.ini` `[outline]`; Templates `outline_pagelayout.tpl` und `outline/children.tpl`;
  Stylesheet `exp-outline.css`; Skript `exp-outline.js`; PHP-Klasse `expPageOutlineTree`; Template-Operator
  `page_outline_tree`.

## 1. Benutzung

### Adressen

| Adresse | Was sie liefert |
|---|---|
| `/layout/set/outline/<Pfad>` | Den Gliederungsbrowser der Seite unter `<Pfad>` (jeder URL-Alias oder jede Systemadresse wie `content/view/full/42`). `/layout/set/outline/` ist die Startseite. |
| `/layout/set/outline/<Pfad>/(fragment)/children` | Nur das, worin sich ein Punkt öffnet: die Inhaltsgliederung der Seite und *Unterelemente*, als HTML-Listeneinträge. Das Skript lädt es; es ist eine normale Seitenadresse und wird von jedem Cache vor der Site zwischengespeichert. |
| `/layout/set/outline/<Pfad>/(fragment)/children/(depth)/<n>` | Dasselbe auf Seitenebene `n` (1 = die Seiten direkt unter der Ausgangsseite). Bei `MaxSubtreeDepth` werden die Seiten als Links ohne Keil gelistet. |
| `/layout/set/opml/<Pfad>` | Dieselbe Gliederung als OPML 2.0 (XML), `/(download)/1` speichert sie als Datei. |

View-Parameter der Seite (`/(offset)/20`, `/(tag)/music` ...) bleiben erhalten: Die Gliederung zeigt die Seite so, wie
diese Parameter sie ausgeben. Ein umleitender URL-Alias leitet innerhalb des Layouts um (`/layout/set/outline/alter-name`
führt zu `/layout/set/outline/neuer-name`).

### Was in die Gliederung kommt

Der **ausgegebene Inhalt** der Seite, `$module_result.content`: was die Inhaltsansicht der Seite schreibt, ohne das
Seitenlayout darum (kein Kopf, keine Menüs, keine Fußzeile). Daraus wird:

| In der Seite | In der Gliederung |
|---|---|
| `h1` bis `h6` | Ein Punkt; was bis zur nächsten Überschrift gleicher oder höherer Ebene folgt, steht darin. |
| Eine Überschrift in `section`, `article`, `aside` oder `header` | Rückt zuerst an den Anfang ihres Abschnitts, damit eine Dachzeile, ein Sendungsname oder ein Datum, das im Markup davor steht, als Teil von ihr gelesen wird. |
| `p`, `li`, `dt`, `dd`, `figcaption`, `blockquote`, Tabellenzeilen | Je ein Punkt; eine verschachtelte Liste steht in ihrem Listeneintrag. |
| Eine Karte oder ein Teaser (eine Überschrift, die irgendwohin verlinkt: ein Artikel in einer Liste, ein Element eines Rasters) | **Ein** Punkt: die Überschrift als Link auf die Adresse der Karte, ein kleiner Bild-Link (`exp-outline__image`), wenn sie ein Bild hat, ihr Datum und der Rest der Karte in wenigen Worten (Autor, Dauer, Kalorien, eine kurze Zusammenfassung) als Notiz daneben (`exp-outline__note`). Ein Blocktitel allein in seinem Block („Most popular this week“) enthält die Karten danach. `layout.ini [LayoutSetSettings] OutlineCards=disabled` liest Karten wie anderen Inhalt; `OutlineCardImages=attribute\|child\|none` (siehe [das OPML-Layout](../../anleitungen/layout-sets.md#das-opml-layout)). |
| Ein Link (`a href`) | Ein Link-Punkt; ein Absatz mit Links enthält einen Punkt je Link. Ein Link, der nur die Adresse des umgebenden Punkts oder eines benannten Links daneben wiederholt, entfällt. |
| Ein Bild | Ein Punkt mit seinem `alt`-Text, sonst mit seinem Dateinamen („Image: Blue sky 2“). Ein **dekoratives Bild** (`alt=""`, `role="presentation"` oder `"none"`, `aria-hidden="true"`) entfällt. |
| `<time datetime="...">` | Das Datum des Punkts, in dem es steht, neben dem Punkt angezeigt (und `created="..."` in OPML). |
| `iframe`, `video`, `audio`, `embed`, `object` | Ein Link-Punkt zu dem, was es zeigt. |
| `script`, `style`, `form`, `nav`, `svg` ... und die Klassen in `StripClasses[]` | Nichts. |
| Ein Element mit der Klasse `exp-no-outline` | Nichts (OPML- und Gliederungslayout lassen es weg; die normale Seite ignoriert die Klasse). |

Danach, wenn die Seite Seiten unter sich hat und `Subtree=enabled` gilt: der Punkt **Unterelemente** mit
einem Punkt je Seite, sortiert wie die Seite ihre Kinder sortiert (`sort_array`), höchstens `ChildLimit`, dann ein
Link „Alle zeigen (N)“. Jeder Seitenpunkt zeigt den Namen der Seite (ein Link zu ihr) und ihr
Veröffentlichungsdatum.

Die Beschriftungen nutzen Meldungen, die jede vollständige Übersetzung schon hat, damit keine Sprache an
Vollständigkeit verliert: Der Link zur normalen Seite heißt **Zurück**, der Seitenpunkt **Unterelemente**, der Link
ohne JavaScript **Inhaltsstruktur**, der Keil sagt **Zeigen** und **Verstecken**, und ein Seitenpunkt, der sich in nichts
öffnet, sagt „Die Liste der Teilbäume ist leer.“. Überschreiben Sie die Templates, um sie anders zu formulieren.

### Eine Karte in ihren Knoten öffnen

Eine Karte oder ein Punkt, der auf einen Knoten der Site verlinkt, öffnet sich in den Inhalt dieses Knotens: seine
Attribute nach Kategorie der Klassenattribute gruppiert (*Content*, *Meta* ...), seine Seite, wenn er ein eigenes
Layout hat, dann seine *Unterelemente*, die sich ebenso öffnen. Der Knoten der Seite selbst zeigt seine Gruppen nach
der Seite. Alles wird von `/(fragment)/children` geladen und je Knoten, Tiefe, Sprache, Rollen und Siteaccess
zwischengespeichert. Einstellungen, Rechte und die Datentyp-Handler:
[die Anleitung zu Layout-Sets, „Der Inhalt eines Knotens“](../../anleitungen/layout-sets.md#der-inhalt-eines-knotens).

### Öffnen und Schließen

- Klicken Sie den Keil oder den Text eines Punkts, der kein Link ist, um ihn zu öffnen oder zu schließen. Ein Link
  öffnet seine Seite.
- **Alle aufklappen** öffnet jeden bereits geladenen Punkt; Seiten, die bei Bedarf laden, bleiben geschlossen, damit
  ein Klick nie Dutzende Anfragen auslöst. Öffnen Sie einen Seitenpunkt und dann erneut Alle aufklappen.
- **Alle zuklappen** schließt alles.
- Was offen ist, wird **je Seite und je Tab** gemerkt (`sessionStorage`, Schlüssel `exp-outline:<Adresse>`): Neu
  laden oder Zurück zeigt dieselben Punkte offen. Ein neuer Tab beginnt geschlossen.

### Tastatur

Der Baum ist ein Tabulator-Halt. Darin:

| Taste | Wirkung |
|---|---|
| Pfeil runter / hoch | Nächster / vorheriger sichtbarer Punkt |
| Pfeil rechts | Öffnet einen geschlossenen Punkt; auf einem offenen geht es zum ersten Kind |
| Pfeil links | Schließt einen offenen Punkt; auf einem geschlossenen oder einem Blatt geht es zum Elternpunkt |
| Pos1 / Ende | Erster / letzter sichtbarer Punkt |
| Leertaste | Öffnet oder schließt |
| Eingabe | Folgt dem Link des Punkts; ohne Link öffnet oder schließt es |
| `*` | Öffnet den Punkt und seine Geschwister |

Der fokussierte Punkt hat einen sichtbaren Fokusrahmen. Screenreader nennen den Baum, die Ebene und „erweitert“ oder
„reduziert“ (`role="tree"`, `role="treeitem"`, `role="group"`, `aria-expanded`, `aria-busy` während eine Seite lädt).

### Ohne JavaScript

Der Server schreibt jeden Punkt mit Kindern als `<details><summary>…</summary><ul>…</ul></details>`. Ohne
JavaScript öffnet und schließt der Browser sie selbst; die Seitenpunkte enthalten einen Link „Die Gliederung dieser
Seite“ zu ihrem eigenen Gliederungsbrowser, statt an Ort und Stelle zu laden. Nichts braucht das Skript, um gelesen zu
werden.

### Die OPML-Fassung und die normale Seite

Der Kopf der Gliederung verlinkt **Zurück** (die normale Seite) und **OPML** (`/layout/set/opml/<Pfad>`). Im `<head>`
stehen `<link rel="canonical">` zur normalen Seite, `<link rel="alternate" type="text/x-opml">` zur OPML-Fassung und
`<meta name="robots" content="noindex, follow">`: Suchmaschinen indexieren die Seite, nicht ihre Gliederung. Designs
können in ihrer Fußzeile einen Link zur Gliederung setzen:

```
<a href={concat( '/layout/set/outline/', $requested_uri_string|trim( '/' ) )|ezurl} rel="nofollow">Gliederung</a>
```

### Zwischenspeichern und Leeren

| Was | Cache | Erneuert |
|---|---|---|
| Der ausgegebene Inhalt der Seite | Der View-Cache, wie für die normale Seite (das Layout ist Teil des Schlüssels) | Beim Veröffentlichen der Seite, wie immer |
| Die Gliederung der Seite und ihre erste Seitenebene | Ein `cache-block`, geschlüsselt nach Adresse, Rollen und Einschränkungen des Benutzers und Siteaccess | Bei jedem Veröffentlichen (der Standardablauf von `cache-block`) |
| Worin sich ein Punkt öffnet (`/(fragment)/children`) | Ein `cache-block` je Knoten, Seitenebene, Rollen und Siteaccess, mit `subtree_expiry` des Knotens | Wenn der Knoten oder etwas darunter veröffentlicht wird, und bei jedem Veröffentlichen |
| Die ganze Antwort | HTTP-Caches vor der Site (Varnish, nginx, ein CDN) speichern `/layout/set/outline/...` wie jede Seite | Leeren Sie die Gliederungsadressen mit der Seite: `/layout/set/outline/<Pfad>` und `/layout/set/outline/<Pfad>/(fragment)/children*` |

Das Leeren des Template-Block-Caches (`php bin/php/ezcache.php --clear-id=template-block`) erneuert jede Gliederung.
Nichts führt eine Abfrage je Punkt aus: Die Kinder eines Punkts sind ein `content/list`-Fetch und ein `list_count`,
und sie werden zwischengespeichert.

## 2. Einstellungen

### settings/layout.ini [outline]

Überschreiben Sie sie in `settings/override/layout.ini.append.php`, einem Siteaccess oder in
`settings/layout.ini.append.php` einer Design-Erweiterung.

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `PageLayout` | `outline_pagelayout.tpl` | Das Seitenlayout der Gliederung. |
| `UseAccessPass` | `false` | Links in der Gliederung führen zu den normalen Seiten (bleiben Sie bei `false`). |
| `UseFullUrl` | `false` | `true` schreibt volle Adressen (`https://...`). |
| `MaxDepth` | `8` | Wie tief **die Inhaltsgliederung einer Seite** verschachtelt. Tiefere Punkte stehen nebeneinander unter dem Punkt dieser Tiefe: Nichts geht verloren. |
| `Subtree` | `enabled` | `disabled`: keine *Unterelemente*; der Browser zeigt nur die eigene Gliederung der Seite. |
| `ChildLimit` | `50` | Gelistete Seiten je Ebene; der Rest ist ein Link zur Seite. |
| `MaxSubtreeDepth` | `6` | Wie viele **Seitenebenen** sich unter der Ausgangsseite öffnen. Auf dieser Ebene sind Seitenpunkte einfache Links. |
| `SubtreeClassFilterType` | `exclude` | Die Klassen in `SubtreeClasses[]` einschließen (`include`) oder ausschließen (`exclude`). |
| `SubtreeClasses[]` | leer | Klassenbezeichner für den Filter. Leer: jede Klasse. |
| `DateFormat` | `M j, Y` | Das Datum neben Inhaltspunkten (ein PHP-`date()`-Format). |
| `DateFormatTemplate` | `%M %j, %Y` | Das Datum neben Seitenpunkten (ein Locale-Format des Operators `datetime`, Monatsnamen werden übersetzt). |
| `StylesheetList[]` | leer | Weitere Stylesheets des Designs (Dateinamen unter `stylesheets/`), nach `exp-outline.css` geladen. |
| `HeadScriptList[]` | leer | Skripte im Kopf vor dem ersten Zeichnen (Dateinamen unter `javascript/`), etwa ein Theme-Schalter. |
| `StripElements[]` | `form`, `button`, `input`, `select`, `textarea`, `dialog`, `nav`, `svg`, `canvas` | Elemente, die samt Inhalt aus der Inhaltsgliederung fallen. `script`, `style`, `noscript` und `template` fallen immer weg. |
| `StripClasses[]` | `exp-no-outline` | Klassen, deren Elemente wegfallen (ein Design fügt Hero, Teilen-Knöpfe, Kommentarformulare hinzu). |

Beispiel, eine Dokumentations-Site, die nur Artikel und Ordner zeigt, drei Ebenen tief:

```ini
[outline]
SubtreeClassFilterType=include
SubtreeClasses[]
SubtreeClasses[]=folder
SubtreeClasses[]=article
MaxSubtreeDepth=3
ChildLimit=100
StripClasses[]
StripClasses[]=exp-no-outline
StripClasses[]=share-buttons
StripClasses[]=cookie-notice
```

### Abschalten

- **Für einen Siteaccess**: Leeren Sie in seiner `layout.ini.append.php` das Seitenlayout der Gruppe, dann antwortet
  `/layout/set/outline/` wie ein unbekanntes Layout (die normale Seite):

  ```ini
  [outline]
  PageLayout=
  ```

  oder verweigern Sie den Rollen, die es nicht nutzen sollen, die Ansicht `set` des Moduls `layout` (Rollen und
  Richtlinien, Modul `layout`).
- **Nur den Seitenteil**: `Subtree=disabled`.
- **Für Suchmaschinen**: Nichts zu tun; die Gliederung sagt `noindex` und nennt die normale Seite als kanonisch. Um
  Crawler ganz fernzuhalten, ergänzen Sie `Disallow: /layout/set/` in `robots.txt`.

### Berechtigungen

Die Gliederung zeigt genau, was der Leser lesen darf: Die Inhaltsgliederung ist die Seite, wie die eigene
Inhaltsansicht des Lesers sie ausgibt, und die Seitenlisten sind `content/list`-Fetches mit den Rechten des Lesers. Die
Caches sind nach Rollen und Rolleneinschränkungen des Lesers geschlüsselt, so dass die Gliederung eines Redakteurs nie
einem anonymen Besucher ausgeliefert wird. Eine Seite, die der Leser nicht lesen darf, antwortet wie ohne Layout (die
Anmeldeseite oder „Zugriff verweigert“).

## 3. Gestaltung für Fortgeschrittene

### Markup und Klassenreferenz

```html
<body class="exp-outline-page">
<div class="exp-outline-wrap">
  <header>
    <p class="exp-outline-site"><a href="/">Name der Site</a></p>
    <h1 class="exp-outline-title">Name der Seite</h1>
    <nav class="exp-outline-tools">
      <a href="/about">Zurück</a> <a href="/layout/set/opml/about" type="text/x-opml">OPML</a>
      <button class="exp-outline-button" data-exp-outline-action="expand">Alle aufklappen</button>
      <button class="exp-outline-button" data-exp-outline-action="collapse">Alle zuklappen</button>
    </nav>
  </header>
  <main>
    <ul class="exp-outline" role="tree">                      <!-- role und tabindex: vom Skript gesetzt -->
      <li class="exp-outline__item" role="treeitem" aria-expanded="false">
        <div class="exp-outline__row">
          <button class="exp-outline__wedge" aria-label="Show"></button>
          <a class="exp-outline__link" href="...">Text</a>
          <a class="exp-outline__image" href="....jpg" aria-label="Image: Text"></a>   <!-- eine Karte mit Bild -->
          <time class="exp-outline__date" datetime="2026-12-09T21:00:12+00:00">Dec 9, 2026</time>
          <span class="exp-outline__note">Jane Smith · 40 min · 33 cal</span>       <!-- die Notiz einer Karte -->
        </div>
        <ul class="exp-outline__group" role="group" hidden> ... </ul>
      </li>
      <li class="exp-outline__item exp-outline__item--section"> Unterelemente ... </li>
    </ul>
  </main>
</div>
</body>
```

| Klasse | Element |
|---|---|
| `exp-outline-page` | `<body>` der Gliederungsseite |
| `exp-outline-wrap` | Die zentrierte Spalte |
| `exp-outline-site`, `exp-outline-title`, `exp-outline-tools`, `exp-outline-button` | Der Kopf: Name der Site, Name der Seite, Links und Knöpfe |
| `exp-outline` | Der Baum (`<ul>`) |
| `exp-outline__item` | Jeder Punkt (`<li>`) |
| `exp-outline__item--node` | Ein Punkt, der eine Seite ist (aus *Unterelemente*) |
| `exp-outline__item--section` | Der Punkt *Unterelemente* |
| `exp-outline__item--more` | „Alle zeigen (N)“ |
| `exp-outline__item--empty` | „Die Liste der Teilbäume ist leer.“ (ein Seitenpunkt, der sich in nichts öffnete) |
| `exp-outline__row` | Die Zeile eines Punkts: Keil, Text, Datum (`<summary>` ohne JavaScript) |
| `exp-outline__wedge`, `exp-outline__wedge--leaf` | Der Keil-Knopf; der Punkt eines Blatts |
| `exp-outline__text` | Text, der kein Link ist |
| `exp-outline__link`, `exp-outline__link--image` | Ein Link; ein Link zu einem Bild |
| `exp-outline__date` | Das Datum |
| `exp-outline__image` | Das Bild einer Karte, ein kleiner Link in ihrer Zeile (ein Symbol aus `::before`, benannt durch `aria-label`) |
| `exp-outline__note` | Die Notiz einer Karte: Autor, Dauer, eine kurze Zusammenfassung (OPML `_note`) |
| `exp-outline__group` | Die Kinder eines Punkts |
| `exp-outline__details` | Das `<details>`, das der Server schreibt (vom Skript ersetzt) |

Zustandsattribute zum Gestalten: `[aria-expanded="true"]`, `[aria-busy="true"]` (lädt), `[data-exp-outline-loaded]`,
`[data-exp-outline-src]` (öffnet durch Laden), `:focus-visible` auf `[role="treeitem"]`.

### Design-Tokens

Jede Farbe, Schrift und Größe in `exp-outline.css` ist eine Custom Property auf `:root`. Setzen Sie sie in Ihrem
eigenen Stylesheet (`StylesheetList[]`), um die Gliederung umzugestalten, ohne ihre Regeln anzufassen:

| Token | Standard (hell / dunkel) | Wofür |
|---|---|---|
| `--exp-outline-bg` | `#ffffff` / `#121212` | Seitenhintergrund |
| `--exp-outline-ink` | `#1f1f1f` / `#ececea` | Text |
| `--exp-outline-ink-soft` | `#5c5c5c` / `#a8a8a4` | Name der Site, Daten, Werkzeuge |
| `--exp-outline-link` | `#0b57a3` / `#8cc4ff` | Links |
| `--exp-outline-guide` | `#dcdcd8` / `#333333` | Die Einrückungslinien |
| `--exp-outline-wedge` | `#6b6b6b` / `#a8a8a4` | Keile und Blattpunkte |
| `--exp-outline-hover` | `#f2f2ef` / `#1d1d1d` | Zeile unter dem Zeiger |
| `--exp-outline-focus` | `#0b57a3` / `#8cc4ff` | Fokusrahmen |
| `--exp-outline-font` | Georgia-Familie | Gliederungstext |
| `--exp-outline-ui-font` | system-ui-Familie | Kopf, Daten, Knöpfe |
| `--exp-outline-size` | `1.0625rem` | Schriftgröße |
| `--exp-outline-line` | `1.75` | Zeilenhöhe |
| `--exp-outline-indent` | `1.35rem` (`1.05rem` auf Telefonen) | Einrückung je Ebene |
| `--exp-outline-max` | `46rem` | Spaltenbreite |
| `--exp-outline-radius` | `4px` | Ecken von Hover und Fokus |

### Hell und dunkel

Die Standardwerte folgen dem System (`prefers-color-scheme`). Eine Site mit eigenem Theme-Schalter setzt die Tokens für
ihr Attribut und lädt in `HeadScriptList[]` ein kleines Skript, das die gespeicherte Wahl vor dem ersten Zeichnen
anwendet:

```css
:root[data-mysite-theme="dark"] { --exp-outline-bg: #0b0b0b; --exp-outline-ink: #f2f2f0; /* ... */ color-scheme: dark; }
```

```js
/* javascript/mysite-outline-theme.js */
(function () { try { var t = localStorage.getItem('mysite-theme'); if (t) document.documentElement.setAttribute('data-mysite-theme', t); } catch (e) {} })();
```

Prüfen Sie jedes Tokenpaar in beiden Themes auf einen Kontrast von mindestens 4,5:1 (Text).

### Templates in einer Design-Erweiterung überschreiben

Kopieren Sie `design/standard/templates/outline_pagelayout.tpl` und/oder `outline/children.tpl` nach
`extension/<Ihre>/design/<Ihr Design>/templates/` und ändern Sie sie. Behalten Sie:

- die Klassen `exp-outline`, `exp-outline__item`, `exp-outline__row`, `exp-outline__group`, `exp-outline__details`
  und die Attribute `data-exp-outline-src`, `data-exp-outline-action` (das Skript braucht sie);
- den Zweig `/(fragment)/children` des Seitenlayouts (das Skript lädt ihn);
- die `cache-block`-Schlüssel mit den Rollen des Benutzers (`$current_user.role_id_list`,
  `limited_assignment_value_list`).

Leeren Sie nach dem Hinzufügen einer neuen Template-Datei den Template-Override-Cache (`--clear-id=template-override`).

### Beispiele

**Kompakt** (eine Seitenleiste oder ein dichtes Inhaltsverzeichnis):

```css
:root { --exp-outline-size: .9375rem; --exp-outline-line: 1.45; --exp-outline-indent: 1rem; }
.exp-outline__date { display: none; }
```

**Dokumentationsstil** (serifenlos, oberste Ebene fett, kräftigere Linien):

```css
:root { --exp-outline-font: var( --exp-outline-ui-font ); --exp-outline-guide: #b8c4d6; }
.exp-outline > .exp-outline__item > .exp-outline__row { font-weight: 600; }
.exp-outline__link { text-decoration: underline; text-underline-offset: .2em; }
```

**Wie davewiner.com** (das ist der Standard schon; noch ruhiger):

```css
:root { --exp-outline-font: Georgia, serif; --exp-outline-line: 1.85; --exp-outline-guide: transparent;
        --exp-outline-link: inherit; --exp-outline-hover: transparent; }
.exp-outline__link { text-decoration: underline; text-decoration-color: #ccc; }
```

**Nummeriert** (1, 1.1, 1.1.1):

```css
.exp-outline, .exp-outline__group { counter-reset: exp-outline; }
.exp-outline__item { counter-increment: exp-outline; }
.exp-outline__wedge + *::before { content: counters( exp-outline, "." ) "\00A0\00A0"; color: var( --exp-outline-ink-soft ); }
```

### Eine Gliederung drucken

`exp-outline.css` hat Druckregeln: Werkzeuge und Keile sind ausgeblendet und **jede Gruppe wird gezeigt**, offen oder
nicht, so dass eine gedruckte Gliederung alle geladenen Punkte enthält. Öffnen Sie vorher die Seitenpunkte, die Sie
auf Papier wollen (oder Alle aufklappen).

## 4. Fortgeschrittene Verwendung

### Eine Gliederung von Inhalt innerhalb einer Seite

Der Operator arbeitet mit jedem HTML, nicht nur mit `$module_result.content`. In einem Full-View-Template zum Beispiel
eine Gliederung des eigenen Textkörpers der Seite:

```
{def $body = $node.data_map.body.content.output.output_text}
<ul class="exp-outline">{$body|page_outline_tree( hash( 'url', $node.url_alias|ezurl( 'no', 'full' ), 'max_depth', 4 ) )}</ul>
{undef $body}
```

Laden Sie `exp-outline.css` und `exp-outline.js` auf dieser Seite (beide sind in sich geschlossen), dann gibt es Keile
und Tastatur. Oder eine Gliederung eines Teilbaums:

```
<ul class="exp-outline">
{include uri='design:outline/children.tpl' node=fetch( 'content', 'node', hash( 'node_id', 2 ) ) depth=1}
</ul>
```

Seine Seitenpunkte laden ihre Gliederungen von `/layout/set/outline/...` wie im Gliederungsbrowser. Die Ausgabe von
`page_outline_tree` ist bereits maskiertes HTML: Geben Sie sie nie durch `|wash`.

### Optionen des Operators

`page_outline_tree( hash( ... ) )`: `url` (die Adresse der Seite; relative Links im Inhalt werden dagegen aufgelöst),
`layout` (dessen `StripElements[]`/`StripClasses[]` gelten; Standard: das Layout der Anfrage), `max_depth` (Standard
`MaxDepth`), `date_format` (Standard `DateFormat`).

### Links zur Gliederung in der Fußzeile einer Seite

Das Standard-Design liefert keine Fußzeilen-Links. Ein Design mit Symbol-Links in der Fußzeile kann zwei ergänzen:
**Gliederung (OPML)** mit dem OPML-Symbol (der „Ring mit Punkt“ des OPML Icon Project von Ken Rossi, CC BY-SA 3.0,
[Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Opml-icon.svg); nennen Sie die Quelle) und
**Gliederungsbrowser** mit einem Baumsymbol wie `list-nested` aus Bootstrap Icons (MIT). Für eine Symbolreihe in
Strichzeichnung in Textfarbe zeichnen Sie das OPML-Symbol als einen `currentColor`-Pfad: ein abgerundeter Rahmen, der
Ring und der Punkt. Zeigen Sie beide nur auf Inhaltsseiten (`$module_result.node_id`), gebaut aus
`$requested_uri_string` wie ein Drucklink, und schlüsseln Sie den `cache-block` der Fußzeile nach
`$requested_uri_string`.

### Aus PHP

```php
$html = $node->attribute( 'data_map' )['body']->content()->attribute( 'output' )->attribute( 'output_text' );
$opml = expPageOutline::build( $html, array( 'url' => 'https://example.com/about' ), array( 'nav' ), array( 'share-buttons' ) );
echo '<ul class="exp-outline">' . expPageOutlineTree::items( $opml, array( 'max_depth' => 6 ) ) . '</ul>';
echo expPageOutlineTree::count( $opml ), " Punkte\n";
```

- `expPageOutline::build( $html, $head, $stripTags, $stripClasses )`: das OPML-2.0-Dokument. Es bereitet den Inhalt
  zuerst vor (`expPageOutline::prepareHtml()`: dekorative Bilder raus, Abschnittsüberschriften nach vorn,
  maschinenlesbare Daten geleert, weil das Datum neben dem Punkt steht) und räumt die Gliederung danach auf
  (`expPageOutline::tidy()`: Links ohne eigene Worte und Wiederholungen raus, Bilder ohne `alt` nach ihrer Datei
  benannt). OPML und Gliederungsbrowser zeigen dieselben Punkte.
- `expPageOutlineTree::items( $opml, $options )`: die Listeneinträge (`max_depth`, `date_format`).
- `expPageOutlineTree::safeUrl( $url )`: die Adresse, die ein Link haben darf (http, https, mailto, ein Pfad, ein
  Fragment), sonst `''`.
- `expPageOutlineTreeOperator::build( $html, $options )`: beides, mit den Einstellungen eines Layouts.

### Der Endpunkt für das Nachladen

Ein Punkt mit `data-exp-outline-src` lädt diese Adresse beim ersten Öffnen mit `fetch()` (gleicher Ursprung, mit den
Cookies des Lesers), erwartet HTML, dessen erstes `<ul class="exp-outline__group">` (oder erstes `<ul>`)
`<li>`-Punkte enthält, und setzt sie in die Gruppe des Punkts. Der Endpunkt ist das Gliederungslayout selbst mit dem
View-Parameter `(fragment)/children`: Er braucht keine ezjscore-Funktion, prüft dieselben Rechte wie die Seite und wird
vom View-Cache, vom Template-Block-Cache und von jedem HTTP-Cache gespeichert. Jede andere Adresse, die Listeneinträge
im selben Markup liefert, funktioniert auch: eine eigene Modulansicht, eine statische Datei, ein ezjscore-Aufruf.

### OPML-Import und -Export

Der Gliederungsbrowser und `/layout/set/opml/` lesen dieselben `expPageOutline`-Daten: Ein OPML-Leser (ein Outliner,
ein Feedreader mit Gliederungen) zeigt dieselben Punkte in derselben Reihenfolge, mit `type="link"`, `url` und
`created`. Der Browser ergänzt die Seitenlisten, die OPML weglässt. OPML-Dateien lassen sich auch im Browser zeigen:
Bauen Sie die Listeneinträge mit `expPageOutlineTree::items( file_get_contents( 'gliederung.opml' ) )`. Inhalt aus OPML
zu importieren (Seiten aus einer Gliederung) ist eine eigene Funktion des OPML-Imports des Kernels, nicht dieses
Layouts.

### Eigene Inhaltsklassen

Ein Seitenpunkt wird von `outline/children.tpl` geschrieben. Um eine Klasse anders zu zeigen (ein Termin mit seinem
Zeitraum, ein Produkt mit Preis), überschreiben Sie das Template und verzweigen nach `$o_child.class_identifier`, oder
ergänzen eine Override-Regel für ein Template, das Sie von dort einbinden. Um mehr vom eigenen Inhalt einer Seite zu
zeigen (ein Attribut, das die Full-View nicht ausgibt), geben Sie es in der Full-View aus oder geben der Gliederung eine
eigene Ansicht: Kopieren Sie das Seitenlayout und übergeben Sie
`$node.data_map.<Attribut>.content.output.output_text|page_outline_tree` statt `$module_result.content`.

## 5. Die Funktion erweitern

### Erweiterungspunkte

| Punkt | Wie |
|---|---|
| Einstellungen | `layout.ini [outline]` in jedem Einstellungsverzeichnis |
| Templates | `outline_pagelayout.tpl`, `outline/children.tpl` über die Design-Ressource (in einer Design-Erweiterung überschreiben) |
| Stile | Tokens, `StylesheetList[]` oder ein eigenes Stylesheet statt `exp-outline.css` (Seitenlayout kopieren) |
| Skripte | `HeadScriptList[]` vor dem Zeichnen; alles andere im kopierten Seitenlayout. Der Baum löst keine eigenen Ereignisse aus; reagieren Sie mit einem `MutationObserver` auf Änderungen von `aria-expanded` |
| Inhalt bereinigen | `StripElements[]`, `StripClasses[]`, `exp-no-outline`, `data-exp-print-href` (ein Link, den die Seite als Knopf zeigt) |
| PHP | `expPageOutlineTree`, `expPageOutline`, `expRenderedHtml`; eine Design-Erweiterung kann einen eigenen Operator registrieren, der sie mit anderen Optionen aufruft |
| Ein neues Layout | Kopieren Sie `[outline]` in eine eigene Gruppe (`[toc]`) mit eigenem Seitenlayout: `/layout/set/toc/<Pfad>` |

### Neue Gliederungsquellen

Der Baum nimmt jedes OPML. Um etwas zu gliedern, das keine ausgegebene Seite ist (ein Navigationsmenü,
Suchergebnisse, ein Feed), bauen Sie OPML dafür (mit `DOMDocument`, oder indem Sie HTML ausgeben und an
`expPageOutline::build()` geben) und reichen es an `expPageOutlineTree::items()`. Für nachladende Punkte schreiben Sie
`<details data-exp-outline-src="<Adresse>">` mit einem `<summary>` und einem leeren `<ul class="exp-outline__group">`;
den Rest erledigt das Skript.

### Hinweise zur Leistung

- Die Inhaltsgliederung wird mit `DOMDocument` aus HTML gelesen, das schon im Speicher liegt; eine große Seite (300
  Punkte) braucht wenige Millisekunden, und das Ergebnis liegt in einem `cache-block`.
- Seitenlisten sind ein `content/list` und ein `list_count` je geöffnetem Punkt, begrenzt durch `ChildLimit`,
  gespeichert je Knoten.
- Alle aufklappen lädt nie nach; nachgeladen wird nur auf einen Klick des Lesers.
- Ein HTTP-Cache vor der Site fängt wiederholtes Öffnen desselben Punkts ab (die Fragmentadressen sind einfache
  GET-Seiten).

### Tests

`tests/tests/kernel/classes/pageoutline/expPageOutlineTreeTest.php` (Testsuite `kernel-classes`, ohne Datenbank): das
Markup von Knoten und Blättern, Links, Bilder und Daten, Maskierung und unsichere Adressen, die Tiefengrenze, das
Trennzeichen eines entfernten Datums, kaputte Gliederungen, und ausgegebener Inhalt durch `expPageOutline::build()`
(dekorative Bilder, Überschriften vorn, Daten, doppelte Links, Bildnamen). Der OPML-Builder und seine Vorbereitung haben
eigene Tests im selben Verzeichnis. Prüfen Sie den Browser von Hand oder mit Playwright: die Baumrolle, alle Punkte beim
Laden geschlossen, Keil, Tastatur, Alle aufklappen, ein Seitenpunkt, der sich in seine Gliederung öffnet, der Zustand
nach Neuladen, keine Konsolenfehler, JavaScript aus.

## Verweise

- `design/standard/templates/outline_pagelayout.tpl`, `design/standard/templates/outline/children.tpl`
- `design/standard/stylesheets/exp-outline.css`, `design/standard/javascript/exp-outline.js`
- `kernel/classes/pageoutline/exppageoutlinetree.php`, `kernel/common/exppageoutlinetreeoperator.php`
- `settings/layout.ini` `[outline]`

Mit eingeschalteten Seitenankern verlinken die OPML-Daten einer Seite jeden Abschnitt mit `seite#anker`; das Layout outline selbst bekommt keine eigenen `#`-Links (`[PageAnchorSettings] ExcludeLayouts`). Siehe [Seitenanker](page-anchors.md).
