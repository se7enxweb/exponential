# Nachsatz (`postscript`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Nachsatz nach dem Ende eines Briefs oder einer Nachricht.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[postscript]
Label=Postscript
Description=A postscript after the end of a letter or message.
Family=layout
Since=6.0.15
Icon=postscript
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=16
AttributeLabel[label]=Label
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="postscript"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="postscript"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="postscript" label="xxxxxxxxxxxxxxxxxxxxxxxxxx"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'postscript' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 16 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Nachsatz**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Beschriftung, höchstens 16 Zeichen) | nein |

- `label`: Standard: „PS“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/postscript-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-postscript" data-exp-tag="postscript"><span class="exp-tag-postscript__label">P.S.</span> <div class="exp-tag-postscript__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-postscript" data-exp-tag="postscript"><span class="exp-tag-postscript__label">P.S.</span> <div class="exp-tag-postscript__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-postscript" data-exp-tag="postscript"><span class="exp-tag-postscript__label">P.S.</span> <div class="exp-tag-postscript__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "postscript",
    "tag": "postscript",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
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
