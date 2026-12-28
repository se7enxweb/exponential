# Die Custom-Tag-Bibliothek in der CI

Die Custom-Tag-Bibliothek des Kernels (`settings/content.ini`, siehe [Die Custom-Tag-Bibliothek](custom-tag-bibliothek.md))
wächst auf Tausende Tags. Jedes Tag hat generierte Tests für jede Ausgabe, eine Galerieseite, die auf
Barrierefreiheit geprüft wird, und Beschriftungen, die übersetzt sein müssen. Liefe all das im PHPUnit-Workflow bei
jeder Änderung, wartete jeder Pull Request auf die ganze Bibliothek. Die Bibliothek hat deshalb einen eigenen
Workflow, `.github/workflows/customtags.yml`, der nur so viel testet, wie eine Änderung braucht.

## Was wann läuft

| Job | Pull Request | Push auf `main`, nachts (03:23 UTC), manueller Lauf |
| --- | --- | --- |
| **select** | wählt die Familien, die die Änderung berührt | alle Familien |
| **library (n/N)** | `expCustomTagLibraryRenderTest` für diese Familien, in Shards | die ganze Bibliothek, in Shards |
| **WCAG 2.2 AA** | axe-core auf einer Galerieseite je gewählter Familie, hell und dunkel | alle Familien |
| **translations** | Beschriftungen und Hilfetexte der Tags, die die Änderung hinzufügt oder ändert (aller Tags, wenn sich ein Katalog geändert hat) | alle Tags |
| **45.000-Tag-Rauchtest** | nur wenn sich ein gemeinsamer Teil geändert hat | immer |

Ein Pull Request, der kein Custom Tag berührt, führt nur *select* und *translations* aus, in Sekunden. Kein Job
braucht eine Datenbank. Ein manueller Lauf (**Actions**, **Custom tags**, **Run workflow**) nimmt eine Liste von
Familien, zum Beispiel `media,data`; leer heißt alle Familien.

### Wie die Familien gewählt werden

`.github/scripts/customtag_select.py` vergleicht den Merge-Commit des Pull Requests mit seiner Basis (`HEAD^1`, der
Ziel-Branch) und ordnet jede geänderte Datei Familien zu:

| Geänderte Datei | Getestete Familien |
| --- | --- |
| `settings/content.ini` | die Familie (`Family=`) jedes hinzugefügten, geänderten oder entfernten Tag-Abschnitts |
| `ezxmltags/[email/ print/ feed/ api/]<tag>.tpl` | die Familie von `<tag>` |
| `ezxmltags/customtag/<familie>_*.tpl` | `<familie>` (ein Hilfstemplate einer Familie) |
| `stylesheets/customtags/<familie>.css` | `<familie>` |
| `javascript/customtags/<datei>.js` | die Familien der Tags, die die Datei in `JavaScript[]` nennen |
| `tests/tests/kernel/classes/customtags/expCustomTag<Familie>...Test.php` | `<familie>` |
| `kernel/classes/customtags/`, die Basistemplates (`ezxmltags/customtag/*.tpl`), `customtags.css`, die Rich-Text-Handler, die Bibliothekstests, dieser Workflow, `phpunit.xml` | alle Familien |

Von Hand sehen, was ein Branch testen würde:

```bash
python3 .github/scripts/customtag_select.py --base origin/main
```

### Shards

Der Bibliotheksjob ist eine Matrix von Shards. Jeder Shard führt die Tags aus, deren `crc32(name) % N` seine Nummer
ist, gesetzt mit `CUSTOMTAG_SHARD=<n>/<N>`; `CUSTOMTAG_FAMILY=<familie>[,<familie>...]` beschränkt den Lauf auf
Familien (leer oder `all`: alle). Die Auswahl plant etwa 500 Tags pro Shard, höchstens 8 Shards bei einem Pull
Request und 16 sonst. 250 Tags dauern in einem Shard etwa 20 Sekunden; den größten Teil der Zeit eines Shards
braucht die Composer-Installation, nicht die Tests.

```bash
CUSTOMTAG_FAMILY=media CUSTOMTAG_SHARD=1/2 php vendor/bin/phpunit --group customtag-library \
  tests/tests/kernel/classes/customtags/expCustomTagLibraryRenderTest.php
```

Die Testklassen sind in den Gruppen `customtag-library`, `customtag-gallery` und `customtag-scale`, die
`phpunit.xml` aus dem üblichen Lauf herausnimmt; `--group` führt sie aus.

## Barrierefreiheit: WCAG 2.2 AA hell und dunkel

`expCustomTagGalleryWriterTest` schreibt eine Seite pro Familie nach `CUSTOMTAG_GALLERY_DIR`: jedes Tag der Familie,
für das Web mit seinen Vorgaben dargestellt (dieselben Werte wie im Darstellungstest), unter einer eigenen
Überschrift. Ein Tag mit Element-Tags (`AllowedChildren[]`, etwa Reiter oder eine Liste von Hotspots) erscheint mit
zwei davon, und ein Element-Tag erscheint in seinem Container, denn ein Reiter außerhalb seiner Reitergruppe ist
nicht, wie ein Tag verwendet wird. Der Seitenrahmen (`tests/customtags/gallery.css`) gibt den Tags den
Seitenhintergrund und die Textfarbe eines Designs, hell und dunkel.

`tests/customtags/axe-gallery.mjs` startet selbst keinen Server: Der Workflow startet den eingebauten Webserver von
PHP im Wurzelverzeichnis der Installation, so laden die Stylesheets und Skripte der Tags wie auf einer Site. Das
Skript öffnet jede Seite zweimal in Chromium, mit hellem und mit dunklem Farbschema (dunkel setzt zusätzlich
`data-theme="dark"` auf `<html>`, den anderen Schalter, dem `customtags.css` folgt), mit reduzierter Bewegung, und
führt axe-core mit den Regeln `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa` und `wcag22aa` aus. Jeder Verstoß wird mit
Tag, Regel und Element gemeldet, als Annotation, in der Job-Zusammenfassung und in `axe-report.json`; ein
Skriptfehler auf der Seite zählt als Verstoß. Die Seiten und der Bericht bleiben 14 Tage als Artefakt
`customtag-gallery` erhalten, so lässt sich die Galerie nach einem Lauf ansehen.

Von Hand:

```bash
CUSTOMTAG_GALLERY_DIR=var/tmp/customtag-gallery php vendor/bin/phpunit --group customtag-gallery \
  tests/tests/kernel/classes/customtags/expCustomTagGalleryWriterTest.php
npm install --prefix tests/customtags --no-save playwright axe-core
tests/customtags/node_modules/.bin/playwright install chromium-headless-shell
php -S 127.0.0.1:8099 -t . &
node tests/customtags/axe-gallery.mjs --base http://127.0.0.1:8099/var/tmp/customtag-gallery \
  --index var/tmp/customtag-gallery/index.json
```

Playwright und axe-core sind nur Werkzeuge der Prüfung. Sie werden für den Lauf neben dem Skript installiert und
sind keine Abhängigkeit des Kernels.

## Übersetzungen

`Label`, `Description`, `AttributeLabel[]` und `AttributeOptionLabel[]` jedes Bibliothek-Tags sind englische
Quelltexte, übersetzt im Kontext `content/customtags` des eigenen Katalogs der Bibliothek,
`share/translations-customtags/<locale>/translation.ts`
(siehe [die Definitionsreferenz](../../referenz/custom-tag-definition.md)). Die Texte, die die Templates eines Tags
selbst schreiben, stehen in derselben Datei im Kontext `design/standard/content/datatype/customtag` und zählen mit.
`.github/scripts/customtag_translations.py` zählt für jede Admin-Sprache (jedes Verzeichnis von
`share/translations` außer `untranslated` und der Quellsprache `eng-US`) die Texte mit einer Übersetzung, die nicht
leer ist, nicht als unfertig oder veraltet markiert ist und die Platzhalter der Quelle behält (`%1`, `%name`);
eine Sprache ohne Katalog zählt jeden Text als fehlend.

Auch der Name einer Option ohne `AttributeOptionLabel[]` (ihr Wert in Worten, `not_print`: „Not print“) ist ein Text der
Bibliothek. Die Prüfung zählt diese Namen für sich: Deutsch muss alle haben, die übrigen Sprachen, denen welche fehlen,
zählt eine Warnung, und ihre Dialoge zeigen den englischen Namen, bis die Namen übersetzt sind.

Jede Admin-Sprache ist gefordert (Entscheidung: Ein Tag gilt erst mit Beschriftungen und Hilfe in allen als fertig).
Die maschinell vorübersetzende Übersetzungskette füllt die Kataloge: `./console exp:customtag:strings --family=<familie>`
schreibt die Texte, `./console exp:i18n:draft translate --catalogue=share/translations-customtags` übersetzt sie vor,
in jede Sprache. Die Repository-Variable `CUSTOMTAG_TRANSLATIONS_REQUIRED` kann die Prüfung auf eine Liste von
Sprachen lockern (zum Beispiel `ger-DE`); die übrigen werden dann in der Job-Zusammenfassung gezählt und als eine
Warnung gemeldet:

```bash
python3 .github/scripts/customtag_translations.py                        # jede Sprache, wie die CI
python3 .github/scripts/customtag_translations.py --tags callout,video_player --list-missing 50
gh variable set CUSTOMTAG_TRANSLATIONS_REQUIRED --body ger-DE -R se7enxweb/exponential   # lockern (nicht die Vorgabe)
```

## Der 45.000-Tag-Rauchtest

`expCustomTagLibraryScaleTest` erzeugt 45.000 synthetische Abschnitte von Bibliothek-Tags (je eine Beschriftung,
eine Beschreibung, eine Familie und vier typisierte Attribute), kompiliert sie, schreibt den Cache und liest ihn so
zurück, wie es ein Seitenaufruf tut. Er prüft den Entwurf, nicht die Geschwindigkeit einer Maschine: Die Budgets
sind ein Mehrfaches dessen, was ein ruhiger Server misst (siehe [die Leistungszahlen](custom-tag-bibliothek.md)),
so besteht ein langsamer Runner, und eine Änderung, durch die ein Schritt mit der Bibliothek wächst, scheitert.

| Prüfung | Budget |
| --- | --- |
| 45.000 Tags kompilieren: 512 Shards | unter 30 s und 1 GB |
| Den Cache schreiben: Index unter 1 MB, kein Shard über 1 MB oder dem Dreifachen des Mittels | unter 30 s |
| Ein Seitenaufruf: eine frische Registry löst 100 Tags und einen Alias auf, die angebotenen Tags allein aus dem Index, höchstens ein gelesener Shard pro Tag | unter 5 s |
| Die Einstellungen: die 25 MB große `content.ini`, von `eZINI` ohne Cache gelesen (`CUSTOMTAG_SCALE_INI=1`) | unter 40 s |

Der Job führt ihn ohne OPcache und mit `memory_limit=2G` aus, dem ungünstigsten Fall der ersten Anfrage nach einer
Änderung der Einstellungen, und schreibt Zeit und Speicher jedes Schritts in die Job-Zusammenfassung
(`CUSTOMTAG_SCALE_REPORT`). `CUSTOMTAG_SCALE_TAGS=3000` ergibt einen schnellen Lauf von Hand:

```bash
CUSTOMTAG_SCALE_TAGS=3000 CUSTOMTAG_SCALE_INI=1 php -d memory_limit=2G vendor/bin/phpunit \
  --group customtag-scale tests/tests/kernel/classes/customtags/expCustomTagLibraryScaleTest.php
```

## Zeit

Die Jobs laufen nebeneinander, jeder auf einem eigenen Runner. Mit 1.000 Tags braucht ein Pull Request, der eine
Familie ändert, einen Bibliotheks-Shard, die Galerieprüfung und die Übersetzungen, zusammen einige Minuten und
deutlich weniger als der langsamste Job des PHPUnit-Workflows. Der nächtliche Lauf testet die ganze Bibliothek; dort
zeigt sich, was kein Pull Request sehen konnte (ein Design-Token, das alle Familien verwenden, eine neue Kernel-Fassung
eines gemeinsamen Templates).

## Siehe auch

- [Die Custom-Tag-Bibliothek](custom-tag-bibliothek.md)
- [Referenz der Custom-Tag-Definition](../../referenz/custom-tag-definition.md)
- [Qualitätsprüfungen](qualitaetspruefungen.md)
