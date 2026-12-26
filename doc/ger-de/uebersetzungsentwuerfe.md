---
summary: Wie ./console exp:i18n:draft neue Texte der Oberfläche (Beschriftungen und Hilfe von Custom-Tags, eigene Texte einer Website) in einem Lauf in jede Sprache der Administration bringt, maschinell entworfen mit dem gemeinsamen Glossar oder von einer Übersetzerin aus einer Arbeitsliste, und nach den Regeln jedes Katalogs geprüft, bevor etwas geschrieben wird.
---
# Übersetzungsentwürfe: neue Texte in jeder Sprache

Die Administration von Exponential spricht mehr als 150 Sprachen. Kommen neue Texte hinzu, etwa die Beschriftungen,
Attributnamen und Hilfetexte eines Stapels von Custom-Tags oder die Texte der eigenen Templates einer Website, müssen sie
jeden dieser Kataloge erreichen, bevor sie als fertig gelten. Das von Hand für jede Sprache zu tun, skaliert nicht. Der
Befehl `./console exp:i18n:draft` erledigt es in einem Lauf:

1. Er liest die neuen Texte: ihren Kontext, ihre englische Quelle und einen optionalen Kommentar für Übersetzer.
2. Er stellt fest, was jedem Katalog fehlt.
3. Er entwirft die fehlenden Übersetzungen mit einer maschinellen Engine und gibt ihr die Regeln und die Glossarbegriffe
   mit, die in den Texten vorkommen. Statt der Engine kann auch eine Übersetzerin eine Arbeitsliste ausfüllen.
4. Er prüft jeden Entwurf nach den Regeln der Kataloge und gibt einem Entwurf, der durchfällt, einen zweiten Versuch,
   in dem die Probleme genannt werden.
5. Er schreibt, was besteht, in jeden Katalog, einschließlich der unübersetzten Vorlage und der englischen Kataloge.

Eine Datenbank ist nicht nötig. Ein zweiter Lauf ändert nichts, und `--dry-run` schreibt nichts.

## Inhalt

1. [Schnellstart](#schnellstart)
2. [Die Eingabe](#die-eingabe)
3. [Die Aktionen](#die-aktionen)
4. [Das Glossar](#das-glossar)
5. [Die Prüfungen](#die-prüfungen)
6. [Die Engines](#die-engines)
7. [Arbeitslisten für Übersetzer](#arbeitslisten-für-übersetzer)
8. [Eigene Texte und Extensions](#eigene-texte-und-extensions)
9. [Einstellungen](#einstellungen)
10. [In einer Pipeline](#in-einer-pipeline)
11. [Fallstricke](#fallstricke)
12. [Siehe auch](#siehe-auch)

## Schnellstart

```bash
# was fehlt, Katalog für Katalog
./console exp:i18n:draft status --input=var/tmp/new-strings.json

# entwerfen, prüfen und in jeden Katalog schreiben (das Modell von expai)
./console exp:i18n:draft translate --input=var/tmp/new-strings.json

# die Prüfung: Exit 1, solange einem Katalog ein Text fehlt oder eine Übersetzung eine Regel verletzt
./console exp:i18n:draft status --input=var/tmp/new-strings.json --check

# danach liest die Administration die neuen Kataloge
php bin/php/ezcache.php --clear-tag=i18n --allow-root-user
```

## Die Eingabe

Eine JSON-Liste, ein Eintrag je Text:

```json
[
  { "context": "design/standard/customtags/media", "source": "YouTube video" },
  { "context": "design/standard/customtags/media", "source": "Tone", "comment": "attribute label: the color scheme of the box" },
  { "context": "design/standard/customtags", "source": "Apply the preset %name to this tag?" }
]
```

Oder eine TSV-Datei, eine Zeile je Text: Kontext, ein Tabulator, die Quelle und optional ein Tabulator und der
Kommentar. Einen Zeilenumbruch in einer Quelle schreibt man als `\n`; eine Zeile, die mit `#` beginnt, ist ein Kommentar.

- **Der Kontext** ist der, mit dem der Code übersetzt (`ezpI18n::tr( 'design/standard/customtags/media', 'YouTube video' )`,
  `{'YouTube video'|i18n( 'design/standard/customtags/media' )}`). Eine Meldung wird über Kontext, Quelle und Kommentar
  zusammen gefunden, genau so, wie sie geschrieben sind.
- **Der Kommentar** sagt dem Übersetzer, welche Bedeutung gemeint ist (siehe „Words that need their context“ in
  `share/translations/TRANSLATING.md`). Zwei Texte mit gleicher Quelle und verschiedenen Kommentaren sind zwei Meldungen.
- Derselbe Text zweimal in der Eingabe zählt einmal.

## Die Aktionen

| Aktion | Was sie tut |
|---|---|
| `status` | Je Katalog, wie viele Texte fehlen oder eine Übersetzung haben, die eine Regel verletzt. Mit `--check`: Exit 1, wenn es einen gibt. |
| `translate` | Entwirft die fehlenden Texte mit der Engine, prüft und schreibt sie. Mit `--out=<Verzeichnis>` behält es jeden Entwurf zusätzlich als Arbeitsliste. |
| `export --out=<Verzeichnis>` | Schreibt je Katalog eine Arbeitsliste `<locale>.json` mit den Texten, die ihm fehlen, für eine Übersetzerin oder ein anderes Werkzeug. |
| `import --from=<Verzeichnis>` | Liest ausgefüllte Arbeitslisten, prüft sie und schreibt, was besteht. |

Optionen für jede Aktion:

- `--input=<Datei>`: die Texte (Pflicht).
- `--catalogue=<Verzeichnis>`: das Übersetzungsverzeichnis, relativ zur Installation. Vorgabe ist
  `share/translations`; das einer Extension ist `extension/<name>/translations`.
- `--locale=ger-DE,fre-FR`: nur diese Kataloge.
- `--dry-run`: prüfen und zählen, nichts schreiben.
- `--replace`: auch fertige Übersetzungen ändern. Ohne diese Option bleibt eine fertige Übersetzung, die die Prüfungen
  besteht, wie sie ist, sodass eine von einem Menschen korrigierte Übersetzung nie überschrieben wird.

Mit `translate`: `--engine`, `--model`, `--batch` und `--jobs` (siehe [Einstellungen](#einstellungen)).

Jeder Katalog bekommt die Texte auf seine Weise:

- **Die unübersetzte Vorlage** (`untranslated/translation.ts`) bekommt jeden Text unfertig, so wie `ezlupdate` ihn
  hinzufügen würde. Dadurch zählen die Texte in den Abdeckungszahlen der Sprachseiten und der Übersetzungswellen.
- **Englische Kataloge** (`eng-US`, `eng-AU` und die anderen `eng-*`) bekommen die Quelle selbst.
- **Jeder andere Katalog** bekommt seine Übersetzung, sobald sie die Prüfungen besteht.

## Das Glossar

Zwei Glossare binden jeden Entwurf:

- **`share/translations/glossary.json`** gilt für jede Sprache. Seine Liste `keep` enthält die Begriffe, die keine
  Sprache übersetzt (Exponential, Exponential Layouts, schema.org, JSON, CSV, URL, YouTube ...), jeden mit seinem Grund.
  Seine Liste `terms` enthält die gemeinsamen Begriffe der Custom-Tags (custom tag, attribute, family, preset, consent,
  facade, catalog, embed, fallback ...), jeden mit einer Notiz, was er bedeutet.
- **Das Glossar im `GUIDE.md` jeder Sprache** (`share/translations/<code>/GUIDE.md`, die Tabelle im Abschnitt
  „Glossary“: Englisch, Übersetzung, Notiz) gibt das Wort, das diese Sprache verwendet. Es bindet den Kernel, jede
  Extension und die Hilfe und hat Vorrang vor einer Notiz des gemeinsamen Glossars.

Nur die Begriffe, die in den zu übersetzenden Texten vorkommen, gehen an die Engine oder in eine Arbeitsliste; so bleibt
eine Anfrage klein. Ein Begriff, der im Leitfaden einer Sprache noch fehlt, wird nach seiner Notiz übersetzt. Um ein Wort
endgültig festzulegen, trägt man es zuerst in den Leitfaden ein und führt dann `translate --replace` für die Texte aus,
die es verwenden.

## Die Prüfungen

Ein Entwurf wird nur geschrieben, wenn er die Regeln von `share/translations/TRANSLATING.md` einhält. Es sind dieselben
Regeln, die der Qualitätstest `expTranslationQualityTest` auf die ausgelieferten Kataloge anwendet:

| Prüfung | Schlägt fehl, wenn |
|---|---|
| leer | die Übersetzung leer ist oder nur aus Leerraum besteht |
| Platzhalter | `%1`, `%name` oder `%name%` nicht genau die der Quelle sind (ein an ein Wort geklebter Platzhalter, `%namewa`, ist ein anderer) |
| Tags | die HTML-Tags von denen der Quelle abweichen (`<b>`, `<a href="...">` mit seinen Attributen) |
| Entities | die Entities abweichen (`&nbsp;`, `&amp;`) |
| Leerraum | der Leerraum am Anfang oder Ende abweicht |
| Zeilenumbrüche, Backslashes | ihre Anzahl abweicht |
| gleich der englischen Quelle | die Übersetzung die Quelle selbst ist, außer die Sprache ist Englisch, die Quelle hat außer Platzhaltern, Markup und beibehaltenen Begriffen keine Wörter, oder die Quelle steht in der Allowlist `tests/tests/lib/ezi18n/translation-identical-allowlist.json` für jede Sprache (`*`) oder für diese |
| beibehaltener Begriff fehlt | ein Begriff der Liste `keep` des Glossars in der Quelle steht, aber nicht in der Übersetzung |
| zu lang | mehr als das Vierfache der Zeichen der Quelle (60 Zeichen bei einer Quelle unter 12 Zeichen) |
| zu kurz | weniger als 12 % der Zeichen der Quelle, bei einer Quelle ab 20 Zeichen |

Ein Entwurf, der durchfällt, bekommt einen zweiten Versuch, in dem der Engine seine Probleme genannt werden. Fällt er
wieder durch, wird er weggelassen und mit Katalog, Kontext, Quelle und Problemen gemeldet. Dann `translate` noch einmal
ausführen oder ihn über eine Arbeitsliste von Hand ausfüllen. Ist der englische Text in einer Sprache richtig
(Nigerianisches Pidgin behält „Price table“), trägt man die Quelle mit ihrem Grund in die Liste dieser Sprache in der
Allowlist ein; eine Prüfung wird nie abgeschwächt.

## Die Engines

**expai** (die Vorgabe) verwendet den Modellanbieter von Exponential Intelligence, so wie `expai.ini` ihn einrichtet
(Anbieter, Modell und Schlüssel). Die Texte eines Katalogs gehen stapelweise (40 als Vorgabe) als nummerierte Liste an
das Modell, mit der Sprache, den Regeln, den Glossarbegriffen, die in ihnen vorkommen, und Kontext und Kommentar jedes
Texts. Die Antwort ist ein JSON-Objekt mit der Nummer jedes Texts und seiner Übersetzung. Ohne die Extension expai oder
ohne eingerichtetes Modell meldet die Engine, dass sie nicht bereit ist. Dann helfen `export` und `import`.

**custom**: jede Klasse, die `expI18nDraftEngine` implementiert (`ready()`, `describe()`, `translate( $worklist, $feedback )`),
genannt in `i18n.ini [TranslationDraftSettings] EngineClass`. Ihr Konstruktor erhält die Einstellungen dieser Gruppe. So
bindet eine Website einen eigenen Übersetzungsdienst an. Die Engine muss ihre Entwürfe nicht selbst prüfen; das tut der
Befehl.

Die Kataloge werden auf mehrere Prozesse verteilt (`--jobs`, Vorgabe 4). Jeder Katalog wird von genau einem Prozess
geschrieben, zwei Jobs schreiben also nie dieselbe Datei.

## Arbeitslisten für Übersetzer

`export --out=var/tmp/drafts` schreibt eine Datei je Katalog:

```json
{
  "locale": "ger-DE",
  "language": "German",
  "native_name": "Deutsch",
  "directory": "share/translations",
  "rules": "share/translations/TRANSLATING.md; the form of address, typography and glossary: share/translations/ger-DE/GUIDE.md",
  "glossary": { "keep": [ "YouTube" ], "terms": { "consent": "the visitor's agreement before third-party content is loaded" } },
  "strings": [
    { "context": "design/standard/customtags/media", "source": "YouTube video", "comment": "", "translation": "" }
  ]
}
```

Jede `translation` ausfüllen, den Rest unverändert lassen und
`import --input=<dieselbe Eingabe> --from=var/tmp/drafts` ausführen. Übernommen werden nur Texte der Eingabe, und jeder
wird geprüft wie ein maschineller Entwurf. Eine Datei, die `translate --out` behält, hat dieselbe Form; ein maschineller
Entwurf lässt sich also lesen und korrigieren, bevor er mit `--replace` importiert wird.

## Eigene Texte und Extensions

Der Befehl ist nicht auf den Kernel beschränkt. Eine Website oder eine Extension übersetzt ihre eigenen Texte genauso:

```bash
# die Kataloge einer Extension (extension/<name>/translations/<code>/translation.ts)
./console exp:i18n:draft translate --input=extension/mytags/doc/strings.json --catalogue=extension/mytags/translations
```

Geschrieben werden die Kataloge, die es in diesem Verzeichnis schon gibt. Den Katalog einer Sprache legt man zuerst an
(die `untranslated/translation.ts` der Extension kopieren und das Attribut `language` von `<TS>` ändern), dann füllt ihn
der Befehl. Das Glossar aus dem `GUIDE.md` jeder Sprache wird aus dem Verzeichnis der Extension gelesen, wenn sie eines
hat, sonst aus `share/translations/<code>/GUIDE.md`. Das gemeinsame Glossar ist das des Kernels.

## Einstellungen

`settings/i18n.ini`, Gruppe `[TranslationDraftSettings]`:

| Einstellung | Vorgabe | Bedeutung |
|---|---|---|
| `Engine` | `expai` | `expai` oder `custom` |
| `EngineClass` | | bei `custom`: die Klasse, die `expI18nDraftEngine` implementiert |
| `Model` | | der Modell-Alias von expai; leer: das Standardmodell von expai (`--model` auf der Kommandozeile) |
| `BatchSize` | `40` | Texte je Anfrage (`--batch`) |
| `MaxTokens` | `16000` | die meisten Tokens einer Antwort |
| `Jobs` | `4` | Kataloge, die gleichzeitig entworfen werden (`--jobs`) |

Der Befehl liest die Einstellungen von expai in dem Siteaccess, in dem expai aktiv ist: `-s admin`, wenn expai nur für
die Administration eingeschaltet ist.

## In einer Pipeline

Ein Stapel neuer Texte (etwa eine Familie von Custom-Tags) durchläuft drei Schritte:

```bash
./console exp:i18n:draft translate -s admin --input=var/tmp/batch.json      # entwerfen, prüfen, schreiben
./console exp:i18n:draft status --input=var/tmp/batch.json --check          # die Prüfung: Exit 0 nur, wenn vollständig
vendor/bin/phpunit --no-coverage tests/tests/lib/ezi18n/expTranslationQualityTest.php
```

Exit-Codes: 0 alles in jedem Katalog, 1 Texte fehlen oder verletzen eine Regel (die Zeilen darüber nennen sie), 2 ein
Bedienfehler (keine Eingabe, ein unbekannter Katalog, eine Engine, die nicht bereit ist).

## Fallstricke

- **Den Übersetzungscache leeren.** Die Administration liest einen geänderten Katalog erst nach
  `php bin/php/ezcache.php --clear-tag=i18n --allow-root-user`.
- **Quellen werden genau gefunden.** Eine um ein Zeichen geänderte Quelle ist eine neue Meldung; die alte bleibt, bis
  `ezlupdate` sie als obsolet markiert. Die Quelle im Code und in der Eingabe zusammen ändern.
- **`ezlupdate` und Texte, die nicht in Templates stehen.** `ezlupdate <code>` markiert eine Meldung als obsolet, wenn es
  die Quelle in keinem Template und keiner PHP-Datei findet. Ein Text, der nur aus einer INI-Einstellung übersetzt wird
  (die Beschriftung eines Custom-Tags), muss von dem Code gefunden werden, der die Texte sammelt, sonst wird er beim
  nächsten Lauf obsolet.
- **Das Manifest.** `share/filelist.md5` listet jeden ausgelieferten Katalog mit seiner Prüfsumme. In eigenen Commits
  weglassen; der Manifest-Workflow aktualisiert es auf main.
- **Kosten.** Jeder Katalog kostet eine Anfrage je Stapel: 156 Kataloge und 40 Texte je Anfrage bedeuten 156 Anfragen für
  bis zu 40 Texte. Zuerst `status` verwenden und mit `--locale` einige Sprachen ausprobieren, bevor alle drankommen.

## Siehe auch

- [Sprachen in Exponential](sprachen.md), Abschnitt 8: eine Übersetzung der Administration hinzufügen oder vervollständigen
- [Übersetzungswellen](uebersetzungswellen.md): der gemessene Plan für jede Sprache
- `share/translations/TRANSLATING.md`: die Regeln jedes Katalogs
