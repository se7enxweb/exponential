# Zusammenfassung in einfacher Sprache (`plain_language_summary`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Zusammenfassung des Textes in einfachen Worten für Leser, die sie brauchen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[plain_language_summary]
Label=Plain language summary
Description=A summary of the text in plain, easy words for readers who need it.
Family=layout
Since=6.0.15
Icon=emoji-smile
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=lang
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
AttributeType[lang]=text
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="plain_language_summary" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="plain_language_summary" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="plain_language_summary" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'plain_language_summary' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Zusammenfassung in einfacher Sprache**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |
| `lang` | text | Textfeld (Sprachcode, höchstens 35 Zeichen) | nein |

- `title`: Standard: „In einfacher Sprache“.
- `lang`: Nur wenn die Zusammenfassung eine andere Sprache als die Seite hat.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/plain_language_summary-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-plain-language-summary" data-exp-tag="plain_language_summary" aria-labelledby="exp-tag-plain_language_summary-1"><p class="exp-tag-plain-language-summary__title" id="exp-tag-plain_language_summary-1">Title</p><div class="exp-tag-plain-language-summary__body"><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-plain-language-summary" data-exp-tag="plain_language_summary" aria-labelledby="exp-tag-plain_language_summary-1"><p class="exp-tag-plain-language-summary__title" id="exp-tag-plain_language_summary-1">Title</p><div class="exp-tag-plain-language-summary__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-plain-language-summary" data-exp-tag="plain_language_summary" aria-labelledby="exp-tag-plain_language_summary-1"><p class="exp-tag-plain-language-summary__title" id="exp-tag-plain_language_summary-1">Title</p><div class="exp-tag-plain-language-summary__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "plain_language_summary",
    "tag": "plain_language_summary",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "lang",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
