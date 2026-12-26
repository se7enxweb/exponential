# Upgrade auf 6.0.15: die Custom-Tag-Bibliothek

Exponential 6.0.15 ergänzt Rich-Text-Felder (XML-Block) um eine Custom-Tag-Bibliothek: Custom Tags, deren Abschnitt in
`content.ini` ein `Label` hat, erhalten typisierte und geprüfte Attribute, Verschachtelungsregeln, ein Template pro
Ausgabe, schema.org-Daten und Suchtext. Die Funktion ist auf [Die Custom-Tag-Bibliothek](../../funktionen/6.0/custom-tag-bibliothek.md)
beschrieben; diese Seite führt auf, was ein Upgrade ändert.

## Kurz gesagt

- **Gespeicherte Inhalte werden nicht angefasst.** Kein XML wird umgeschrieben, weder beim Upgrade noch später. Jeder
  Custom Tag, der bereits in Inhalten steht, wird wie zuvor dargestellt.
- **Die vorhandenen Tags werden Byte für Byte wie zuvor dargestellt**: `factbox`, `quote`, `strike`, `sub`, `sup` und
  die Tags `underline` und `pagebreak` des Online-Editors sind keine Bibliothekstags (ihre Abschnitte haben kein
  `Label`), und die Tests des Kernels vergleichen ihre Ausgabe mit der Ausgabe von 6.0.14.
- **Die eigenen Custom Tags einer Site bleiben unverändert**, solange ihre Abschnitte keinen Schlüssel `Label` haben.
  Ein Abschnitt, der einen erhält, wird zum Bibliothekstag (siehe „Einen vorhandenen Tag zum Bibliothekstag machen“).
- **Drei neue Tags** werden `AvailableCustomTags[]` hinzugefügt: `collapsible_section`, `callout` und `video_player`.
  `collapsible_section` und `callout` sind in der Standardauswahl (Redakteuren angeboten), `video_player` ebenfalls.
  Eine Site, die sie nicht möchte, setzt `DisabledLibraryTags[]` oder `LibraryTagSet=none`; Inhalte, die sie
  verwenden, werden weiterhin dargestellt.
- **Der cjw-Jumper-Tag `Ausklappbarer_Textabschnitt`** wird auf Sites, die ihn nicht selbst definieren, über
  `collapsible_section` dargestellt (ein Alias). Eine Site mit aktiver Jumper-Erweiterung behält ihren eigenen Tag.
- **Ein neuer Cache** unter `var/cache/customtags/` (Cache-Eintrag `customtags`, geleert mit dem INI-Cache).
- **Ein neues Modul** `customtag` mit den Funktionen `use` und `trusted` (Einschränkungen Tag, Section und Subtree). Nichts braucht sie, es
  sei denn, eine Site setzt `LibraryRolePolicy=enabled` oder verwendet einen Tag mit `Trusted=true`.
- **REST und GraphQL**: `RichText` hat ein neues Feld `customTags`; die OpenAPI-Dokumente und ihre Schema-Hashes
  ändern sich entsprechend (ein generierter Client sollte neu generiert werden, um das Feld zu sehen; alte Clients
  funktionieren weiter).
- **Neue Eingabeprüfungen** gelten nur für neue oder geänderte Bibliothekstags: Ein typisierter Wert, der nicht passt,
  ein fehlender Pflichtwert, eine verletzte Verschachtelungsregel, ein hier nicht angebotener Tag oder ein
  vertrauenswürdiger Tag, der ohne die Berechtigung gespeichert wird, wird beim Speichern des Inhalts mit der Position
  des Tags gemeldet. Ein Bibliothekstag, den der Text bereits enthält, bleibt beim erneuten Speichern unverändert, mit
  allen Attributen, gleich wer speichert.
- **Gibt es einen Bruch?** Nein. Jede API von 6.0.14 behält ihre Signatur, ihre Rückgabewerte und ihr Verhalten für
  Tags ohne `Label`; die Tabelle unten führt jede auf.

## Rückwärtskompatibilität, Punkt für Punkt

| API-Punkt | Status | Was 6.0.15 tut |
| --- | --- | --- |
| Gespeichertes XML (`<custom name="…" custom:…>`, `align`, `class`, Namensraum) | unverändert | Wird nie umgeschrieben, weder beim Lesen noch beim Speichern. |
| `content.ini [CustomTagSettings] AvailableCustomTags[]`, `IsInline[]` | unverändert | Gleiche Bedeutung; drei Tags kommen zur Liste des Kernels hinzu. |
| `content.ini [<tag>] CustomAttributes[]`, `CustomAttributesDefaults[]` | unverändert | Gleiche Bedeutung; auch von Bibliothekstags gelesen. |
| `content.ini [<tag>]` neue Schlüssel (`Label`, `AttributeType[]` …) | erweitert | Nur ein Abschnitt mit `Label` ist ein Bibliothekstag. |
| `eZXMLSchema::Schema['custom']['customAttributes']` (öffentliche Eigenschaft) | unverändert | Immer ein vollständiges Array aller aufgeführten Tags, bei jeder Anzahl von Tags (mit 45.000 getestet: `isset()`, `foreach` und `count()` liefern, was die Schleife von 6.0.14 lieferte). Über 1.000 Tags kommt das Array aus einem kompilierten Cache. |
| `eZXMLSchema::customAttributes()`, `isInline()`, `check()` | unverändert | Gleiche Ergebnisse. |
| `eZXMLInputParser` und seine Unterklassen (`eZSimplifiedXMLInputParser`, `eZOEInputParser`) | erweitert | Tags ohne `Label`: dieselbe Ausgabe und dieselben Meldungen wie 6.0.14, einschließlich der Ablehnung nicht deklarierter Attribute und unbekannter Tags (an Fixtures und an echten gespeicherten Inhalten verglichen: 0 Unterschiede). Bibliothekstags: neue Prüfungen und Meldungen für neue oder geänderte Tags. Neue öffentliche Eigenschaften und Methoden (`setStoredCustomTagText()`, `CustomTagClassAttribute`, `CustomTagContext` …) sind Ergänzungen. |
| Gespeicherte Attributwerte von Bibliothekstags | erweitert | Ein neuer oder geänderter Wert wird in seiner kanonischen Form gespeichert (`true`/`false`, einfache Dezimalzahlen, `YYYY-MM-DD`); jede ältere Form wird weiter gelesen. |
| Objektbeziehungen | erweitert | `node`- und `image`-Attribute von Bibliothekstags fügen Einbettungsbeziehungen hinzu, wie eingebettete Objekte. |
| `eZXHTMLXMLOutput` und die Template-Variablen von `ezxmltags/<tag>.tpl` | erweitert | Jede Variable von 6.0.14 wird weiter genauso gesetzt (jedes Attribut unter seinem Namen, unmaskiert; `$content`, `$align`); `$customtag` ist neu und nur für Bibliothekstags gesetzt. Tags ohne `Label` werden Byte für Byte wie zuvor dargestellt. |
| `ezxmltags/<tag>.tpl`-Overrides von Sites | unverändert | Gewinnen weiterhin gegen das Kernel-Template. |
| REST / GraphQL `RichText` | erweitert | Ein neues Feld `customTags`; das HTML ist dasselbe. |
| Dialog und TinyMCE-Plugin des Online-Editors (ezoe) | erweitert | Typisierte Felder für Bibliothekstags; Tag-Namen werden HTML-maskiert, und Werte außerhalb eines strengen Musters erreichen nie einen Style. |
| Rollen | erweitert | Neues Modul `customtag`; nichts braucht es, es sei denn, eine Site setzt `LibraryRolePolicy=enabled` oder verwendet einen Tag mit `Trusted=true`. |
| Caches | erweitert | Neuer Cache unter `var/cache/customtags/`, geleert mit dem INI-Cache. |
| Konsole | erweitert | Neue Befehle `exp:customtag:create`, `exp:customtag:scan` und `exp:customtag:strings`. |
| Übersetzungen | erweitert | Die Texte der Bibliothekstags und die Texte, die ihre Templates schreiben (Kontext `design/standard/content/datatype/customtag`), haben einen eigenen Katalog, `share/translations-customtags/<locale>/translation.ts`; die Kataloge der Administration bleiben unverändert. Eine Übersetzung im Kontext `content/customtags` eines normalen Katalogs wird weiter verwendet, wenn der Tag-Katalog sie nicht hat. |

Eines wird dargestellt, wo zuvor nichts dargestellt wurde: Die deutschen Tags der Jumper-Erweiterung werden auf einer
Site, die sie nicht definiert, jetzt über `collapsible_section` dargestellt. Eine Site, die sie definiert, behält ihre
eigene Ausgabe.

## Einstellungen

Neue Schlüssel in `settings/content.ini`, Abschnitt `[CustomTagSettings]`:

| Schlüssel | Standard | Bedeutung |
| --- | --- | --- |
| `LibraryTagSet` | `default` | `default` (Tags mit `InDefaultSet=true`), `all` oder `none`. |
| `EnabledLibraryTags[]`, `DisabledLibraryTags[]` | leer | Fügen der Auswahl Tags hinzu oder entfernen sie daraus. |
| `ClassAttributeLibraryTags[<class>/<attribute>]` | leer | `a;b`: nur diese Bibliothekstags in diesem Feld. |
| `LibraryRolePolicy` | `disabled` | `enabled`: Redakteure brauchen `customtag/use` für Bibliothekstags. |
| `OutputContext` | `web` | `email` in einem Newsletter-Siteaccess, `feed`, wo Feeds Rich Text darstellen. |
| `SafeUrlSchemes[]` | `https`, `http`, `mailto`, `tel` | Die URL-Schemata, die ein URL-Attribut annimmt. |
| `ColorTokens[]` | `accent`, `neutral`, `info`, `success`, `warning`, `danger` | Die Werte eines Farbattributs. |
| `SharedStyleSheets[]` | `customtags.css` | Mit jedem Bibliothekstag im Web eingebunden. |
| `AssetPackLevel` | `2` | Die Stufe des ezjscore-Packers für Skripte und Stylesheets der Tags. |
| `ConsentHandlers[]` | `video=expCustomTagConsentVideo` | Die Arten der Einwilligungsfassade. |
| `ConsentFrameHosts[]` | `www.youtube-nocookie.com`, `player.vimeo.com` | Die einzigen Hosts, von denen eine Fassade einen Frame lädt. |
| `AttributeTypeHandlers[]` | leer | Attributtypen aus Erweiterungen. |

Die Schlüssel eines Tag-Abschnitts stehen in der [Entwickleranleitung](../../anleitungen/custom-tags-entwickler.md).

## Der Custom-Tag-Katalog der Editoren

**Custom tag** im Online-Editor (TinyMCE 3, TinyMCE 8, exp_oe_tiptap) öffnet statt des klassischen Dialogs den
[Custom-Tag-Katalog](../../funktionen/6.0/custom-tag-editoren.md), und `/` am Anfang eines leeren Absatzes öffnet ihn
ebenfalls. Das Markup, das er schreibt, und damit das gespeicherte XML bleibt gleich. Eine Site, die den klassischen
Dialog zurückhaben will, setzt `ezoe.ini [EditorSettings] CustomTagCatalog=disabled`; `CustomTagSlashInsert=disabled`
behält den Katalog ohne Einfügen mit Schrägstrich. Redakteure brauchen keine neue Richtlinie: Die ezjscore-Aufrufe des
Katalogs (`expcustomtag::*`) prüfen, dass der Benutzer angemeldet ist und Inhalte bearbeiten darf.

## Einen vorhandenen Tag zum Bibliothekstag machen

Ein `Label=` im Abschnitt eines eigenen Tags der Site stellt ihn auf die Bibliothek um:

- sein Template erhält `$customtag` neben den Variablen, die es schon immer hatte (jedes gespeicherte Attribut unter
  seinem Namen, unmaskiert), sodass das Template weiter funktioniert; stellen Sie es auf `$customtag.attr` um, um
  maskierte, geprüfte Werte zu erhalten;
- Attribute ohne `AttributeType[]` sind `text`;
- der Editor meldet Werte, die nicht zu ihren Typen passen, wenn ein neuer oder geänderter Tag gespeichert wird; Tags,
  die bereits in Inhalten stehen, bleiben beim erneuten Speichern, wie sie sind;
- `align` und `class` bleiben Attribute des Elements und werden nie typisiert;
- listen Sie vor der Umstellung auf, was die Inhalte wirklich enthalten, mit
  `./console exp:customtag:scan --siteaccess=<site>`: jedes Attribut mit Beispielwerten und einem vermuteten Typ,
  damit die Zeilen `AttributeType[]` zu den Inhalten passen;
- der Tag wird Redakteuren nur angeboten, wenn er in der Auswahl ist (`InDefaultSet=true`, `EnabledLibraryTags[]` oder
  `LibraryTagSet=all`); gespeicherte Inhalte werden in jedem Fall dargestellt.

## Leistung

Für eine Site mit einer Handvoll Tags ändert sich nichts. Eine Site, die mehr als 1.000 Custom Tags auflistet, erhält
die Attributliste des Rich-Text-Schemas aus einer kompilierten Cache-Datei (etwa 2 bis 3 ms pro Anfrage mit OPcache bei
45.000 Tags). Eine Bibliothek von
Zehntausenden Tags braucht OPcache mit Platz für den INI-Cache und ein `memory_limit` von 1 GB für die Anfrage, die
`content.ini` nach einer Änderung parst; die Messungen stehen auf der
[Funktionsseite](../../funktionen/6.0/custom-tag-bibliothek.md#leistung).

## Ein Upgrade prüfen

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php vendor/bin/phpunit -c phpunit.xml tests/tests/kernel/classes/customtags
```

Öffnen Sie eine Seite mit einem Faktenkasten oder einem Zitat und vergleichen Sie sie mit der Seite vor dem Upgrade:
Das HTML ist dasselbe.
`./console exp:customtag:scan --siteaccess=<site> --unknown` listet Tags in Inhalten auf, die die Site nicht definiert.
