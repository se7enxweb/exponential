# Unterschriftszeile (`signature_line`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine leere Linie für eine handschriftliche Unterschrift auf Ausdrucken, mit Beschriftung darunter.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[signature_line]
Label=Signature line
Description=A blank line for a handwritten signature on printouts, with a caption below.
Family=layout
Since=6.0.15
Icon=vector-pen
CustomAttributes[]
CustomAttributes[]=caption
AttributeType[caption]=text
AttributeMax[caption]=120
AttributeLabel[caption]=Caption
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="signature_line"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="signature_line"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="signature_line" caption="xxxxxxxxxxxx..."></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'signature_line' at /section/paragraph[1]/custom[1]: The attribute 'caption' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Unterschriftszeile**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `caption` | text | Textfeld (Beschriftung, höchstens 120 Zeichen) | nein |

- `caption`: Standard: „Ort, Datum, Unterschrift“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/signature_line-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-signature-line" data-exp-tag="signature_line"><span class="exp-tag-signature-line__line" aria-hidden="true"></span><p class="exp-tag-signature-line__caption">Place, date, signature</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-signature-line" data-exp-tag="signature_line"><span class="exp-tag-signature-line__line" aria-hidden="true"></span><p class="exp-tag-signature-line__caption">Place, date, signature</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-signature-line" data-exp-tag="signature_line"><span class="exp-tag-signature-line__line" aria-hidden="true"></span><p class="exp-tag-signature-line__caption">Place, date, signature</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "signature_line",
    "tag": "signature_line",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "caption",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
