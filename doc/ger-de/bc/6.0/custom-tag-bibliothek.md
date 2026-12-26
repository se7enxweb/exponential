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
- **Ein neues Modul** `customtag` mit den Funktionen `use` und `trusted` (Einschränkung: Tag). Nichts braucht sie, es
  sei denn, eine Site setzt `LibraryRolePolicy=enabled` oder verwendet einen Tag mit `Trusted=true`.
- **REST und GraphQL**: `RichText` hat ein neues Feld `customTags`; die OpenAPI-Dokumente und ihre Schema-Hashes
  ändern sich entsprechend (ein generierter Client sollte neu generiert werden, um das Feld zu sehen; alte Clients
  funktionieren weiter).
- **Neue Eingabeprüfungen** gelten nur für Bibliothekstags: Ein typisierter Wert, der nicht passt, ein fehlender
  Pflichtwert, eine verletzte Verschachtelungsregel oder ein vertrauenswürdiger Tag, der ohne die Berechtigung
  gespeichert wird, wird beim Speichern des Inhalts gemeldet.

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

Die Schlüssel eines Tag-Abschnitts stehen in der [Entwickleranleitung](../../anleitungen/custom-tags-entwickler.md).

## Einen vorhandenen Tag zum Bibliothekstag machen

Ein `Label=` im Abschnitt eines eigenen Tags der Site stellt ihn auf die Bibliothek um:

- sein Template erhält `$customtag` neben den Variablen, die es schon immer hatte (jedes gespeicherte Attribut unter
  seinem Namen, unmaskiert), sodass das Template weiter funktioniert; stellen Sie es auf `$customtag.attr` um, um
  maskierte, geprüfte Werte zu erhalten;
- Attribute ohne `AttributeType[]` sind `text`;
- der Editor meldet beim Speichern Werte, die nicht zu ihren Typen passen;
- der Tag wird Redakteuren nur angeboten, wenn er in der Auswahl ist (`InDefaultSet=true`, `EnabledLibraryTags[]` oder
  `LibraryTagSet=all`); gespeicherte Inhalte werden in jedem Fall dargestellt.

## Leistung

Für eine Site mit einer Handvoll Tags ändert sich nichts. Eine Site, die mehr als 1.000 Custom Tags auflistet, erhält
ein Rich-Text-Schema, das die Attribute eines Tags erst liest, wenn der Tag verwendet wird. Eine Bibliothek von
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
