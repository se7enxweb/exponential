# Sprachabhängiger Inhalt (`locale_content`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Abschnitt, der nur in den Siteaccesses eines Gebietsschemas erscheint, etwa ein Hinweis für deutsche Leser.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[locale_content]
Label=Language-specific content
Description=A passage shown only in the siteaccesses of one locale, such as a note for German readers.
Family=layout
Since=6.0.15
Icon=locale
CustomAttributes[]
CustomAttributes[]=locale
AttributeType[locale]=text
AttributeRequired[locale]=true
AttributeDefault[locale]=eng-GB
AttributeMax[locale]=6
AttributeValidation[locale]=^[a-z]{3}-[A-Z]{2}$
AttributeLabel[locale]=Locale
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="locale_content" custom:locale="eng-GB"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="locale_content" locale="eng-GB"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="locale_content" locale="xxxxxxxxxxxxxxxx"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'locale_content' at /section/paragraph[1]/custom[1]: The attribute 'locale' must be at most 6 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Sprachabhängiger Inhalt**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `locale` | text | Textfeld (Gebietsschema, höchstens 6 Zeichen) | ja |

- `locale`: Ein Exponential-Gebietsschema wie ger-DE oder eng-GB.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/locale_content-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-locale-content" data-exp-tag="locale_content"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-locale-content" data-exp-tag="locale_content"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-locale-content" data-exp-tag="locale_content"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "locale_content",
    "tag": "locale_content",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "locale",
        "type": "text",
        "value": "eng-GB"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
