# Mitwirkende (`credits_section`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Wer an einem Text oder einer Produktion mitgewirkt hat: Autoren, Fotos, Redaktion, Übersetzung.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[credits_section]
Label=Credits
Description=Who contributed to a text or production: authors, photos, editing, translation.
Family=layout
Since=6.0.15
Icon=credits
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=80
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="credits_section" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="credits_section" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="credits_section" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'credits_section' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Mitwirkende**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 80 Zeichen) | nein |

- `title`: Standard: „Mitwirkende“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/credits_section-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-credits-section" data-exp-tag="credits_section" role="doc-credits" aria-labelledby="exp-tag-credits_section-1"><p class="exp-tag-credits-section__title" id="exp-tag-credits_section-1">Title</p><div class="exp-tag-credits-section__body"><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-credits-section" data-exp-tag="credits_section" role="doc-credits" aria-labelledby="exp-tag-credits_section-1"><p class="exp-tag-credits-section__title" id="exp-tag-credits_section-1">Title</p><div class="exp-tag-credits-section__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-credits-section" data-exp-tag="credits_section" role="doc-credits" aria-labelledby="exp-tag-credits_section-1"><p class="exp-tag-credits-section__title" id="exp-tag-credits_section-1">Title</p><div class="exp-tag-credits-section__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "credits_section",
    "tag": "credits_section",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
