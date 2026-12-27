# Nummerierte Gliederung (`numbered_outline`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine verschachtelte Liste mit juristischer oder Gliederungsnummerierung, etwa 1.1.2 oder I. A. 1. Legen Sie eine verschachtelte nummerierte Liste hinein.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[numbered_outline]
Label=Numbered outline
Description=A nested list numbered in legal or outline style, such as 1.1.2 or I. A. 1.
Family=layout
Since=6.0.15
Icon=list-nested
CustomAttributes[]
CustomAttributes[]=style
AttributeType[style]=select
AttributeDefault[style]=legal
AttributeOptions[style]=legal;outline
AttributeLabel[style]=Numbering
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="numbered_outline"><ol><li><paragraph>Scope</paragraph><ol><li><paragraph>Terms</paragraph></li></ol></li></ol></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="numbered_outline"><ol><li><paragraph>Scope</paragraph><ol><li><paragraph>Terms</paragraph></li></ol></li></ol></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="numbered_outline" style="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'numbered_outline' at /section/paragraph[1]/custom[1]: The attribute 'style' must be one of: legal, outline.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Nummerierte Gliederung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `style` | select | Auswahlliste: legal, outline (Standard legal) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/numbered_outline-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-numbered-outline exp-tag-numbered-outline--style-legal" data-exp-tag="numbered_outline">
<ol>

<li><p>Scope</p>
<ol>

<li>Terms</li>

</ol>
</li>

</ol>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-numbered-outline exp-tag-numbered-outline--style-legal" data-exp-tag="numbered_outline">
<ol>

<li><p>Scope</p>
<ol>

<li>Terms</li>

</ol>
</li>

</ol>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-numbered-outline exp-tag-numbered-outline--style-legal" data-exp-tag="numbered_outline">
<ol>

<li><p>Scope</p>
<ol>

<li>Terms</li>

</ol>
</li>

</ol>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "numbered_outline",
    "tag": "numbered_outline",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "style",
        "type": "select",
        "value": "legal"
      }
    ],
    "errors": [],
    "text": "Scope Terms",
    "children": []
  }
]
```
