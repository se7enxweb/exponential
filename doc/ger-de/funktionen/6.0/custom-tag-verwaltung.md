# Setup > Custom Tags: Katalog, Live-Vorschau, Ein- und Ausschalten, Verwendung und Vorlagen

Seit 6.0.15. Setup > Custom Tags (`customtag/catalog`) ist die Verwaltung der
[Custom-Tag-Bibliothek](custom-tag-bibliothek.md). Sie blättern alle Bibliotheks-Tags nach Familie durch, sehen jeden
Tag im Design eines Siteaccess im hellen und im dunklen Modus, schalten ihn für einen Siteaccess, ein Klassenattribut
oder eine Rolle ein oder aus, sehen, welche Tags der Inhalt verwendet, und verwalten Presets. Jede Änderung geht über
den INI-Editor in die `content.ini`: Die Seite schreibt dieselben Einstellungen, die Sie auch von Hand schreiben würden.

Die Seite steht im Setup-Menü in der Gruppe „System“ nach Cache und Bild-Aliasen. Ihre Richtlinie ist `customtag/manage`.

## Der Katalog

`customtag/catalog` listet die Bibliotheks-Tags der gewählten Einstellungen, 100 pro Seite:

- **Einstellungen von**: settings/override (jeder Siteaccess) oder ein Siteaccess. Die Spalte „Zustand“ zeigt, ob
  Redakteuren dieses Siteaccess der Tag für neue Inhalte angeboten wird. Beim Öffnen ist der erste Siteaccess gewählt,
  der kein Admin-Siteaccess ist.
- **Familien**: ein Reiter pro Familie (Layout und Text, Medien, Daten und Inhalte, Handel und Marketing und jede
  Familie, die eine Erweiterung hinzufügt), mit Anzahl.
- **Suche**: Jedes Wort muss in der Kennung, der Bezeichnung, der Beschreibung oder einem Alias des Tags stehen.
- **Zustand**: eingeschaltet, ausgeschaltet, im Standardsatz, im Inhalt verwendet, nicht verwendet. „Verwendet“ braucht
  einen Verwendungs-Scan.

Jede Zeile hat eine Schaltfläche, die den Tag für die gewählten Einstellungen ein- oder ausschaltet. Ein Tag, der kein
Bibliotheks-Tag ist (sein Abschnitt hat kein `Label`), wird nicht gelistet und hier nie geschaltet; er wird wie bisher
angeboten.

Die Filter sind View-Parameter wie auf jeder Admin-Seite: `customtag/catalog/(family)/media/(state)/off/(scope)/siteaccess:site`.

### Entscheidungen für die Site

Unter der Liste wählen Sie für dieselben Einstellungen:

- `LibraryTagSet`: den kuratierten Standardsatz (`default`), jeden Bibliotheks-Tag (`all`) oder keinen (`none`).
- `LibraryRolePolicy`: Wenn eingeschaltet, werden Redakteuren nur die Bibliotheks-Tags angeboten, die ihre Rollen mit
  `customtag/use` gewähren (eingeschränkt durch die Limitation `Tag`).

## Ein Tag

`customtag/tag/<tag>` zeigt die Definition des Tags (Familie, Version, Platzierung, was er enthalten darf, Ausgaben,
Aliase, Consent-Fassade, schema.org-Typ, vertrauenswürdig) und seine Attribute mit Typ und Standardwert.

### Live-Vorschau

Die Vorschau rendert einen Beispieltext mit dem Tag über die Templates und Stylesheets des Designs eines Siteaccess,
wie `content/versionview` eine Version zeigt, in zwei Rahmen: hell und dunkel (`data-theme="dark"` auf der Seite des
Rahmens, dem das gemeinsame Tag-Stylesheet `customtags.css` und die Tokens von admin4 folgen). Das Formular hat ein
Feld pro Attribut (eine Auswahl für `select` und `boolean`, ein Zahlenfeld, ein Datumsfeld, ein Textfeld) und den Text
im Tag. Kurz nach jeder Änderung zeigen beide Rahmen die neuen Werte. Einen Wert, den das Attribut ablehnt, ersetzt
ein gültiges Beispiel, und der Rahmen nennt Attribut und Grund. Nichts wird gespeichert.

Die Beispiele sind die Werte aus `AttributeExample[]` des Tags, sonst seine Standardwerte, sonst ein Wert des Typs;
eine optionale Adresse, ein Knoten oder ein Bild ohne Beispiel bleibt leer. Knoten 2, die Inhaltswurzel, steht für ein Beispielbild oder
eine Beispieldatei, die Adressen von `www.example.org` in den Daten-Tags stehen für Beispielzeilen, und eine Liste, die
auf der Website keinen Inhalt findet, zeigt drei Beispieleinträge. Kein Beispiel wird von einem anderen Server gelesen.
Die Vorschau des Online-Editors verwendet dieselben Beispiele für Pflichtattribute, die noch keinen Wert haben.

Ohne JavaScript schickt die Schaltfläche „Vorschau zeigen“ das Formular an den hellen Rahmen. Die Adresse des Rahmens
ist `customtag/preview/<tag>/(siteaccess)/<siteaccess>/(theme)/dark`; sie nimmt die Felder `Attributes[<name>]` und
`Text` per POST an.

### Ein- und Ausschalten

- **Für die gewählten Einstellungen**: Einschalten nimmt den Tag aus `DisabledLibraryTags[]` oder trägt ihn in
  `EnabledLibraryTags[]` ein, wenn der Modus allein ihn nicht anbietet (ein Tag außerhalb des Standardsatzes).
  Ausschalten macht das Gegenteil. Die Seite schreibt so wenige Einträge wie möglich. Mit `LibraryTagSet=none` lässt
  sich kein Tag allein einschalten; wählen Sie zuerst den Standardsatz oder alle Tags.
- **Für ein Klassenattribut**: Wählen Sie `<klasse>/<attribut>` aus den Rich-Text-Attributen der Klassen. „Hier nicht
  anbieten“ schreibt `ClassAttributeLibraryTags[<klasse>/<attribut>]` mit den übrigen Tags, die die Site anbietet (einem
  Attribut ohne Liste wird jeder Tag angeboten). „Hier erlauben“ ergänzt eine bestehende Liste um den Tag.
- **Für eine Rolle**: Rollen stehen in der Datenbank, nicht in der `content.ini`. Die Seite listet jede Rolle, deren
  Richtlinien `customtag/use` gewähren (oder jede Funktion des Moduls oder jedes Modul), zeigt, ob ihre Limitation `Tag`
  diesen Tag enthält, und verlinkt die Rolle. Die Richtlinie vergeben oder ändern Sie unter Rollen und Richtlinien;
  `LibraryRolePolicy` schalten Sie unter dem Katalog ein.

Gespeicherte Inhalte werden nie verändert. Ein ausgeschalteter Tag wird weiter gerendert und bleibt dort bearbeitbar,
wo er verwendet wird.

## Einstellungen schreiben: der INI-Editor und „Identität bestätigen“

Jede Änderung schreibt `expIniEditor` (der Editor von `./console exp:ini`) nach
`settings/siteaccess/<siteaccess>/content.ini.append.php` oder `settings/override/content.ini.append.php`:
zeilenweise (nur die berührten Zeilen ändern sich), mit Sicherung in `var/backup/ini/`, atomar, Eigentümer und Modus
bleiben erhalten. Die Meldung nach der Änderung zeigt die geschriebenen Zeilen. Der INI-Cache wird geleert, und der
kompilierte Tag-Cache wird beim nächsten Request neu gebaut (seine Signatur enthält die Zeiten der
Einstellungsdateien).

Bevor etwas geschrieben wird, fragt die Seite [Identität bestätigen](../../anleitungen/identitaet-bestaetigen.md) (die
Gruppe `system`), außer Sie haben es in den letzten Minuten bestätigt. Blättern, Vorschau und der Verwendungs-Scan
fragen nie. Mit `site.ini [ConfigurationSettings] ManagedByDeployment=enabled` wird nichts geschrieben, und die Meldung
sagt, warum.

## Verwendungsbericht

`customtag/usage` zeigt den letzten Scan des Inhalts:

- Verwendungen und Objekte pro Tag, mit Links auf die ersten 20 Objekte auf der Seite des Tags;
- **unbekannte Tags**: Namen, die die `content.ini` nicht definiert. Sie werden als einfacher Text gerendert: eine
  entfernte Erweiterung oder ein geänderter Name. Ergänzen Sie einen Alias (`Aliases[]` im Abschnitt des Tags) oder
  die Definition;
- **Aliase**: alte Namen, die über einen Bibliotheks-Tag gerendert werden (zum Beispiel die Kennungen von cjw Jumper);
- **verwendet, aber ausgeschaltet**: Bibliotheks-Tags im Inhalt, die Redakteuren nicht mehr angeboten werden.

„Jetzt scannen“ liest die aktuelle Version jedes Rich-Text-Attributs (`ezxmltext`) in Stapeln zu 500 und behält den
Bericht im Cache-Verzeichnis (`customtags-usage.json`). Derselbe Scan auf der Kommandozeile:

```
./console exp:customtag:scan --usage             # der Verwendungsbericht als Tabelle
./console exp:customtag:scan --usage --json      # der Verwendungsbericht als JSON (Schema exp-customtag-usage/1)
./console exp:customtag:scan --save              # auch für die Admin-Seite behalten
./console exp:customtag:scan --fail-on-unknown   # Exit 1, wenn ein unbekannter Tag verwendet wird (Prüfung nach einem Upgrade)
```

Der Scan liest nur. Er verwendet die Einstellungen des Siteaccess, für den er läuft (`--siteaccess=<name>`). Ohne
`--usage`, `--save` oder `--fail-on-unknown` listet der Befehl stattdessen die Attribute und Beispielwerte jedes Tags
auf, siehe [Entwicklerhandbuch](../../anleitungen/custom-tags-entwickler.md#herausfinden-was-inhalte-verwenden).

## Presets (Voreinstellungen)

Ein Preset ist ein benannter Satz von Attributwerten eines Bibliotheks-Tags, etwa ein Warnhinweis oder ein
Erfahrungsbericht von Studierenden. Nach der Regel „ein Tag, ein Zweck“ ist eine Variante ein Preset, nie ein neuer
Tag. Ein Preset ist ein Abschnitt der `content.ini`:

```ini
[CustomTagPreset_warning_callout]
Tag=callout
Label=Warnung
Description=Ein Hinweis auf etwas, das schiefgehen kann.
AttributeValues[]
AttributeValues[variant]=warning
```

`customtag/presets` listet die Presets der gewählten Einstellungen mit dem, was an jedem falsch ist (ein unbekannter
Tag, ein Tag, der kein Bibliotheks-Tag ist, ein unbekanntes Attribut, ein Wert, den sein Attribut ablehnt), und fügt sie
über den INI-Editor hinzu, ersetzt oder entfernt sie. Werte schreiben Sie als `name=wert`, einen pro Zeile; sie werden
gegen die Attribute des Tags geprüft. Editoren bieten die Presets eines Tags neben dem Tag an; der gespeicherte Text
behält den Tag und seine Werte, nie die Kennung des Presets, daher ändert das Entfernen eines Presets keinen Text. In
PHP liefert `expCustomTagPresets::forTag( $tag )` die brauchbaren Presets eines Tags.

## Richtlinien

| Richtlinie | Was sie erlaubt |
|---|---|
| `customtag/manage` | Setup > Custom Tags: Katalog, Vorschau, Schalten, Verwendungsbericht und Presets |
| `customtag/use` (Limitation `Tag`) | mit `LibraryRolePolicy=enabled`: die Bibliotheks-Tags, die einem Redakteur angeboten werden |
| `customtag/trusted` (Limitation `Tag`) | einen vertrauenswürdigen Tag (rohes HTML) speichern |

In einer neuen Installation hat sie nur die Rolle Administrator.

## Für Entwickler

- Logik ohne Datenbank: `expCustomTagAdmin` (Zeilen, Filter, `switchLists()`, `classAttributeList()`,
  `applyChange()`, Beispielwerte und XML der Vorschau), `expCustomTagPresets`, `expCustomTagUsage`. Tests:
  `tests/tests/kernel/classes/customtags/expCustomTagAdminTest.php`.
- Views: `kernel/customtag/` (catalog, tag, preview, usage, presets), Code in
  `kernel/private/classes/views/customtag/`.
- Templates: `design/admin4/templates/customtag/` und dieselben Dateien in `design/admin/templates/customtag/`; die
  Vorschauseite ist `design/standard/templates/customtag/preview.tpl` mit `stylesheets/customtags-preview.css`. Stile
  nur aus den gemeinsamen Komponenten und `stylesheets/modules/setup.css` (`.a4-setup-customtag-*`), kein Inline-CSS;
  das Vorschau-Skript ist `javascript/page/customtag_preview.js` (Vanilla-JavaScript).

## Siehe auch

- [Die Custom-Tag-Bibliothek](custom-tag-bibliothek.md)
- [Referenz der Custom-Tag-Definition](../../referenz/custom-tag-definition.md)
- [Custom Tags für Entwickler](../../anleitungen/custom-tags-entwickler.md)
