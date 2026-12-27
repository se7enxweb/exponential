# Benannter Abschnitt (`content_section`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Abschnitt mit eigener Überschrift, den Screenreader als Region auflisten. Eine `section`-Landmarke, benannt nach ihrer Überschrift; wählen Sie die Ebene, die zur Gliederung passt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[content_section]
Label=Named section
Description=A section with its own heading that screen readers list as a region.
Family=layout
Since=6.0.15
Icon=layout-text-window
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=level
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[level]=select
AttributeDefault[level]=h2
AttributeOptions[level]=h2;h3;h4;h5
AttributeLabel[level]=Heading level
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="content_section" custom:title="Title" custom:level="h2"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="content_section" title="Title" level="h2"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="content_section" level="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'content_section' at /section/paragraph[1]/custom[1]: The attribute 'level' must be one of: h2, h3, h4, h5.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Benannter Abschnitt**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | ja |
| `level` | select | Auswahlliste: h2, h3, h4, h5 (Standard h2) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/content_section-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-content-section exp-tag-content-section--level-h2" data-exp-tag="content_section" aria-labelledby="exp-tag-content_section-1"><h2 class="exp-tag-content-section__title" id="exp-tag-content_section-1">Title</h2><div class="exp-tag-content-section__body"><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-content-section exp-tag-content-section--level-h2" data-exp-tag="content_section" aria-labelledby="exp-tag-content_section-1"><h2 class="exp-tag-content-section__title" id="exp-tag-content_section-1">Title</h2><div class="exp-tag-content-section__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-content-section exp-tag-content-section--level-h2" data-exp-tag="content_section" aria-labelledby="exp-tag-content_section-1"><h2 class="exp-tag-content-section__title" id="exp-tag-content_section-1">Title</h2><div class="exp-tag-content-section__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "content_section",
    "tag": "content_section",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "level",
        "type": "select",
        "value": "h2"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
