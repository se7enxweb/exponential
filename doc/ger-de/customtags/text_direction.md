# Textrichtung (`text_direction`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Isoliert rechts nach links geschriebenen Text, etwa Arabisch oder Hebräisch, in links-nach-rechts-Text, oder umgekehrt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[text_direction]
Label=Text direction
Description=Isolates text written right to left, such as Arabic or Hebrew, inside left-to-right text, or the reverse.
Family=layout
Since=6.0.15
Icon=arrow-left-right
CustomAttributes[]
CustomAttributes[]=dir
AttributeType[dir]=select
AttributeDefault[dir]=auto
AttributeOptions[dir]=auto;rtl;ltr
AttributeLabel[dir]=Text direction
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="text_direction" custom:dir="auto">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="text_direction" dir="auto">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="text_direction" dir="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'text_direction' at /section/paragraph[1]/custom[1]: The attribute 'dir' must be one of: auto, rtl, ltr.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Textrichtung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `dir` | select | Auswahlliste: auto, rtl, ltr (Standard auto) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/text_direction-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<bdi class="exp-tag exp-tag-text-direction exp-tag-text-direction--dir-auto" data-exp-tag="text_direction" dir="auto">Text</bdi>
 B</p>
```

**E-Mail**

```html
<p>A 
<bdi class="exp-tag exp-tag-text-direction exp-tag-text-direction--dir-auto" data-exp-tag="text_direction" dir="auto">Text</bdi>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<bdi class="exp-tag exp-tag-text-direction exp-tag-text-direction--dir-auto" data-exp-tag="text_direction" dir="auto">Text</bdi>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "text_direction",
    "tag": "text_direction",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "dir",
        "type": "select",
        "value": "auto"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
