# Die Custom-Tag-Bibliothek

Seit Exponential 6.0.15 liefert der Kernel eine Custom-Tag-Bibliothek mit: Custom Tags von Rich-Text-Feldern
(XML-Block), die wie jeder Custom Tag zuvor in `content.ini` definiert werden, mit typisierten und geprüften
Attributen, Verschachtelungsregeln, einem Template für jede Ausgabe (Web, E-Mail, Druck, Feeds und die APIs),
schema.org-Daten, Suchtext und, wo ein Tag es braucht, einem kleinen JavaScript-Modul und einer Datenschutzfassade für
Inhalte von Drittanbietern. Hinzugefügt am 26. Dezember 2026.

Diese Seite beschreibt, was die Bibliothek ist und was sie für Redakteure, Administratoren und Site-Entwickler
ändert. Das Definieren, Überschreiben und Erweitern von Tags steht in der
[Entwickleranleitung](../../anleitungen/custom-tags-entwickler.md); was ein Upgrade ändert, steht in den
[Upgrade-Hinweisen](../../bc/6.0/custom-tag-bibliothek.md).

## Warum es sie gibt

Custom Tags gehören zu Rich Text, seit es das XML-Block-Feld gibt: ein Faktenkasten, ein Zitat, ein Durchstreichen.
Jede Site schrieb ihre eigenen, als Liste in `content.ini` und je ein Template. Für eine Handvoll Tags funktioniert
das, aber jede Site löste dieselben Aufgaben neu (ein aufklappbarer Abschnitt, ein Hinweis, ein Video), und jeder Tag
war nur so gut wie sein Template: Attribute waren reiner Text, nichts prüfte einen Wert, bevor er die Seite erreichte,
und eine E-Mail oder ein API-Client bekam, was das Web-Template schrieb.

Die Bibliothek behält dieses Modell, dieselbe Einstellungsdatei und dasselbe gespeicherte XML, und ergänzt, was ein
Tag braucht, um einmal geschrieben und überall verwendet zu werden:

- **Typisierte Attribute**: text, textarea, number, url, color (Farb-Token), node, image, select, boolean, date und
  (für vertrauenswürdige Tags) html, jeweils mit Pflicht, Standardwert, Minimum, Maximum und einem Muster.
- **Standardmäßig sicher**: Jeder Wert erreicht das Template für HTML maskiert; eine URL nur mit einem erlaubten
  Schema (https, http, mailto, tel, sofern die Site nichts anderes festlegt); rohes HTML nur aus einem
  vertrauenswürdigen Tag, gespeichert von einem Benutzer, dessen Rolle es erlaubt.
- **Verschachtelungsregeln**: Ein Tag gibt an, was er enthalten darf (any, block, inline, text oder none und eine
  Liste von Custom Tags), und der Editor meldet einen Tag, der an einer unpassenden Stelle steht.
- **Ein Template pro Ausgabe**: das Web-Template und, wo ein Tag es braucht, eine statische Form für E-Mail oder
  Druck, aufgebaut auf gemeinsamen Basis-Templates, sodass das eigene Template eines Tags wenige Zeilen bleibt.
- **Daten für Maschinen**: schema.org-JSON-LD neben dem Tag im Web, die Attributwerte, die der Suchindex kennen soll,
  und die Tags als strukturierte Daten in REST und GraphQL neben dem HTML.
- **Kein Skript, wenn nicht nötig**: Ein interaktiver Tag nennt ein Vanilla-JavaScript-Modul; es wird über den
  ezjscore-Packer nur auf Seiten eingebunden, die den Tag zeigen, als Modul, einmal pro Text. Kein jQuery.
- **Datenschutz zuerst**: Ein Tag, der Inhalte von Drittanbietern einbettet (ein YouTube- oder Vimeo-Video), zeigt
  einen Platzhalter und einen Link und lädt den Player erst, wenn der Leser es wählt, von der datenschutzfreundlichen
  Adresse des Anbieters.

## Was 6.0.15 mitbringt

Das System und drei Beispiel-Tags. Weitere Tags folgen in Familien in späteren Releases; jeder ist ein Abschnitt von
`content.ini` und einige kurze Templates, sodass ein Update Tags hinzufügt, ohne sonst etwas zu ändern.

| Tag | Was er ist | Ausgaben |
| --- | --- | --- |
| `collapsible_section` | Ein Abschnitt, den der Leser öffnet und schließt (`<details>`), mit einem Titel; auf Wunsch anfangs geöffnet. Stellt auch Inhalte dar, die als `Ausklappbarer_Textabschnitt` (der Tag von cjw Jumper) gespeichert sind, mit dessen Attribut `Name` als Titel. | Web, E-Mail (immer geöffnet) |
| `callout` | Ein vom Text abgesetzter Hinweis: info, tip, warning, danger oder success, mit optionalem Titel. | Web |
| `video_player` | Ein YouTube- oder Vimeo-Video hinter der Einwilligungsfassade, mit Titel, Startzeit und Bildunterschrift; schema.org `VideoObject`. | Web, E-Mail und Druck als Link |

Die vorhandenen Kernel-Tags (`factbox`, `quote`, `strike`, `sub`, `sup`, die Tags `underline` und `pagebreak` des
Online-Editors) sind keine Bibliothekstags und werden genau wie zuvor dargestellt: Die Tests vergleichen ihre Ausgabe
Byte für Byte mit der Ausgabe von 6.0.14.

## Für Redakteure

Der Online-Editor bietet die Tags an, die die Site freigeschaltet hat, mit einem Feld pro Attribut, das zu dessen Typ
passt (ein Kontrollkästchen für boolean, eine Liste für select, ein Zahlenfeld mit seinem Bereich). Ein Wert, der
nicht passt, wird beim Speichern des Inhalts in Worten gemeldet, und ein gespeicherter Wert, der nicht mehr passt
(nachdem sich eine Definition geändert hat), wird als Standardwert des Tags angezeigt, statt die Seite zu stören. Ein
Tag an einer Stelle, die seine Verschachtelungsregeln nicht erlauben, wird ebenso gemeldet.

## Für Administratoren: welche Tags Redakteure sehen

Jeder Tag wird im Kernel mitgeliefert; die Site wählt, welche davon ihren Redakteuren angeboten werden. Die vorhandenen
Tags aus `AvailableCustomTags[]` werden immer wie bisher angeboten. Für Bibliothekstags entscheidet
`[CustomTagSettings]` in `content.ini` (pro Siteaccess, wie jede Einstellung):

| Einstellung | Wirkung |
| --- | --- |
| `LibraryTagSet=default` | Die kuratierte Standardauswahl: Tags mit `InDefaultSet=true`. `all` bietet jeden Bibliothekstag an, `none` keinen. |
| `EnabledLibraryTags[]` | Fügt der Auswahl Tags hinzu. |
| `DisabledLibraryTags[]` | Entfernt Tags daraus. |
| `ClassAttributeLibraryTags[<class>/<attribute>]=a;b` | Nur diese Bibliothekstags in diesem Feld (zum Beispiel nur `callout` in `article/intro`). |
| `LibraryRolePolicy=enabled` | Redakteure brauchen zusätzlich die Richtlinie `customtag/use`, die auf Tags, Sections und Subtrees begrenzt werden kann. |

Ein Tag, der nicht angeboten wird, wird überall dargestellt, wo Inhalte ihn bereits verwenden: Das Abschalten eines
Tags ändert nie veröffentlichte Seiten, und erneutes Speichern solcher Inhalte behält den Tag. Vertrauenswürdige Tags
(rohes HTML) brauchen zum Speichern zusätzlich die Richtlinie `customtag/trusted`; ein Redakteur ohne sie kann
Inhalte, die bereits einen enthalten, trotzdem speichern.

`./console exp:customtag:scan --siteaccess=<site>` listet die Custom Tags auf, die die Inhalte verwenden: Vorkommen,
Objekte, Attribute mit Beispielwerten und Tags, die die Site nicht definiert.

## Wie ein Tag für Redakteure und in gespeicherten Inhalten aussieht

Ein Redakteur fügt einen Tag mit der Custom-Tag-Schaltfläche in der Werkzeugleiste des Online-Editors ein: Ein Dialog
listet die hier angebotenen Tags und zeigt ein Feld pro Attribut (eine Auswahlliste für eine Auswahl, ein
Kontrollkästchen für Ja oder Nein, ein Zahlenfeld für eine Zahl). Ein Doppelklick auf einen Tag öffnet den Dialog
erneut. Importe, die Content-APIs und Skripte schreiben ihn als XML:
`<custom name="callout" variant="warning" title="Before you start">…</custom>`. Gespeichert ist er
`<custom name="callout" custom:variant="warning" custom:title="Before you start">`. Die Seite jedes Tags zeigt alle
drei Formen und seine Ausgabe: [die Custom Tags](../../customtags/README.md); die Regeln stehen in der
[Definitionsreferenz](../../referenz/custom-tag-definition.md#12-die-gespeicherte-form-ezxml).

Dieselben Einstellungen schreibt **Setup > Custom Tags** (`customtag/catalog`, Richtlinie `customtag/manage`): die
Tags nach Familie durchblättern, jeden im Design der Site hell und dunkel ansehen, ihn pro Siteaccess, Klassenattribut
oder Rolle ein- oder ausschalten, sehen, welche Tags der Inhalt verwendet (`./console exp:customtag:scan`), und Presets
verwalten. Siehe [Setup > Custom Tags](custom-tag-verwaltung.md).

## Ausgaben

Derselbe gespeicherte Tag wird für verschiedene Leser dargestellt. Der Ausgabekontext entscheidet, welches Template
verwendet wird:

| Kontext | Wann | Was ein Bibliothekstag liefert |
| --- | --- | --- |
| `web` | Seiten (der Standard) | Das Template des Tags, seine Stylesheets und Skripte, schema.org-JSON-LD. |
| `email` | Newsletter (`OutputContext=email` im Newsletter-Siteaccess) | `email/<tag>.tpl`, falls der Tag eines hat, sonst sein Web-Template; ein interaktiver Tag eine statische Ersatzform. Keine Skripte, keine Stylesheet-Links. |
| `print` | PDF-Exporte | Statisch, wie E-Mail. |
| `feed` | RSS- und JSON-Feeds (`OutputContext=feed`) | Das Web-Template ohne Skripte und Stylesheet-Links. |
| `api` | HTML von REST und GraphQL | Ebenso; neben dem HTML liefern die APIs `customTags`, die Tags als Daten. |

## Leistung

Die `content.ini` des Kernels enthält jeden Bibliothekstag, und das Ziel ist eine Bibliothek von Zehntausenden. Die
Tag-Definitionen werden einmal in einen Cache unter `var/cache/customtags/` kompiliert (geleert mit dem INI-Cache oder
allein mit `php bin/php/ezcache.php --clear-id=customtags`): ein kleiner Index (Aliase, die angebotene Auswahl) und
Shards von je etwa hundert Tags. Eine Anfrage liest den Index und nur die Shards der Tags, die sie darstellt oder
anbietet.

Gemessen mit einer synthetischen `content.ini` aus 45.000 Abschnitten von Bibliothekstags (24,7 MB) unter PHP 8.5,
ohne Datenbank:

| Schritt | Ohne OPcache | Mit OPcache |
| --- | --- | --- |
| Erste Anfrage nach einer Einstellungsänderung: content.ini parsen, INI-Cache schreiben (30 MB) | 2,6 s, 924 MB Spitze | ebenso |
| Tag-Cache kompilieren (512 Shards, Index 197 KB, 175 KB pro Shard) | 3,2 s | ebenso |
| Jede weitere Anfrage: content.ini aus dem INI-Cache laden | 490 ms, 214 MB | 0,07 ms, 0 MB |
| Registry: Index und der Shard eines Tags, ein Alias | 6 ms | 0,07 ms |
| Rich-Text-Schema | 0,6 ms | 0,03 ms |
| Einen Tag für sein Template vorbereiten | 0,2 ms | 0,07 ms |
| Persistenter Worker (wie Velocity), 5.000 Anfragen über alle Tags | p50 57 ms (erste Lesevorgänge) | p50 0,02 ms, p95 8,9 ms (erstes Lesen eines Shards) |

Was das bedeutet: Eine Bibliothek dieser Größe braucht OPcache (wie ihn jede Produktivsite hat), mit einem
`opcache.memory_consumption`, das groß genug für den INI-Cache ist (mindestens 256 MB für 45.000 Tags), und ein
`memory_limit` von 1 GB für die eine Anfrage, die die Einstellungen nach einer Änderung parst (oder ein Aufwärmen des
Caches von der Konsole). Mit der heutigen Handvoll Tags ändert sich nichts. Das Rich-Text-Schema liest die Attribute
eines Custom Tags erst, wenn er verwendet wird, sobald eine Site mehr als 1.000 Tags auflistet, sodass seine Kosten
nicht mehr mit der Bibliothek wachsen.

## Suche, schema.org und Barrierefreiheit

- **Suche**: Der Text in einem Tag wird wie immer indiziert; die Attribute aus `SearchText[]` eines Tags (ein Titel,
  eine Bildunterschrift) werden dem Indextext des Feldes hinzugefügt.
- **schema.org**: `SchemaType` und `SchemaProperty[]` schreiben einen JSON-LD-Block neben den Tag im Web (der
  Beispiel-Videoplayer schreibt ein `VideoObject`).
- **Barrierefreiheit**: Die Beispiel-Templates verwenden native Elemente (`<details>`, `<aside role="note">`,
  `<figure>`), behalten den Fokusrahmen, respektieren `prefers-reduced-motion`, und das gemeinsame Stylesheet folgt
  den Tokens des Designs im hellen und dunklen Modus.

## Die RAD-Werkzeuge

Der Assistent für Inhaltserweiterungen (Setup, RAD, Inhaltserweiterung) schreibt Bibliothekstags: eine Zeile pro Tag
wie `callout: title:text!, variant:select=info|warning, family=layout`. Er verwendet denselben Generator wie der
kommende Konsolenbefehl `exp:customtag:create`, sodass beide dieselben Einstellungen und Templates schreiben. Der
RAD-Katalog listet jeden Erweiterungspunkt der Bibliothek auf (die Tag-Definition, Templates pro Ausgabe, die
gemeinsamen Basis-Templates, Aliase, Freischaltung, Anbieter der Einwilligungsfassade, schema.org-Zuordnungen und
Skripte), und die Übersicht (Setup, RAD-Übersicht) zählt sie.

## Siehe auch

- [Die Custom-Tag-Bibliothek in der CI](custom-tag-bibliothek-ci.md): die Tests in Shards, die Prüfung auf WCAG 2.2 AA,
  die Übersetzungsprüfung und der 45.000-Tag-Rauchtest
- [Setup > Custom Tags: Katalog, Live-Vorschau, Schalten, Verwendung und Presets](custom-tag-verwaltung.md)
- [Referenz der Custom-Tag-Definition](../../referenz/custom-tag-definition.md)
- [Die Custom Tags, eine Seite pro Tag](../../customtags/README.md)
- [Custom Tags: die Entwickleranleitung](../../anleitungen/custom-tags-entwickler.md)
- [Upgrade-Hinweise: die Custom-Tag-Bibliothek](../../bc/6.0/custom-tag-bibliothek.md)
- [Templates für Custom Tags](../../hilfe/designer/vorlagen/templates-fuer-custom-tags.md)
- [Rich Text für CMS-Entwickler](../../hilfe/cms-entwickler/rich-text.md)
- [Galerie und Roadmap der Custom Tags](custom-tag-galerie.md): jedes Tag live dargestellt, und die geplanten Tags
