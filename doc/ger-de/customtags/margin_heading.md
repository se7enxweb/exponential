# Randüberschrift (`margin_heading`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine kurze Überschrift am Rand neben ihrem Abschnitt, wie in Berichten und Rechtstexten.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[margin_heading]
Label=Margin heading
Description=A short heading set in the margin beside its passage, as in reports and legal texts.
Family=layout
Since=6.0.15
Icon=layout-sidebar
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeRequired[title]=true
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
<paragraph><custom name="margin_heading" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="margin_heading" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="margin_heading" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'margin_heading' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Randüberschrift**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 80 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/margin_heading-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-margin-heading" data-exp-tag="margin_heading" aria-labelledby="exp-tag-margin_heading-1"><p class="exp-tag-margin-heading__title" id="exp-tag-margin_heading-1">Title</p><div class="exp-tag-margin-heading__body"><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-margin-heading" data-exp-tag="margin_heading" aria-labelledby="exp-tag-margin_heading-1"><p class="exp-tag-margin-heading__title" id="exp-tag-margin_heading-1">Title</p><div class="exp-tag-margin-heading__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-margin-heading" data-exp-tag="margin_heading" aria-labelledby="exp-tag-margin_heading-1"><p class="exp-tag-margin-heading__title" id="exp-tag-margin_heading-1">Title</p><div class="exp-tag-margin-heading__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "margin_heading",
    "tag": "margin_heading",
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
