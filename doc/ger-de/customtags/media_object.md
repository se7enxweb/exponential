# Medienobjekt (`media_object`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Bild oder Symbol neben einem Textblock; der erste Block darin ist der Medienteil.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[media_object]
Label=Media object
Description=A picture or icon beside a block of text; the first block inside is the media part.
Family=layout
Since=6.0.15
Icon=media-object
CustomAttributes[]
CustomAttributes[]=position
CustomAttributes[]=alignment
AttributeType[position]=select
AttributeDefault[position]=start
AttributeOptions[position]=start;end
AttributeLabel[position]=Position
AttributeType[alignment]=select
AttributeDefault[alignment]=top
AttributeOptions[alignment]=top;center
AttributeLabel[alignment]=Vertical alignment
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="media_object"><paragraph>Picture</paragraph><paragraph>Text beside the picture.</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="media_object"><paragraph>Picture</paragraph><paragraph>Text beside the picture.</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="media_object" position="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'media_object' at /section/paragraph[1]/custom[1]: The attribute 'position' must be one of: start, end.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Medienobjekt**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `position` | select | Auswahlliste: start, end (Standard start) | nein |
| `alignment` | select | Auswahlliste: top, center (Standard top) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/media_object-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-media-object exp-tag-media-object--position-start exp-tag-media-object--align-" data-exp-tag="media_object"><p>Picture</p><p>Text beside the picture.</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-media-object exp-tag-media-object--position-start exp-tag-media-object--align-" data-exp-tag="media_object"><p>Picture</p><p>Text beside the picture.</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-media-object exp-tag-media-object--position-start exp-tag-media-object--align-" data-exp-tag="media_object"><p>Picture</p><p>Text beside the picture.</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "media_object",
    "tag": "media_object",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "position",
        "type": "select",
        "value": "start"
      }
    ],
    "errors": [],
    "text": "Picture Text beside the picture.",
    "children": []
  }
]
```
