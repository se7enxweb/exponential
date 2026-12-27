# Textausrichtung (`text_align`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Richtet einen Abschnitt am Anfang, mittig, am Ende oder an beiden Rändern aus.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[text_align]
Label=Text alignment
Description=Aligns a passage to the start, center, end or both edges.
Family=layout
Since=6.0.15
Icon=text-center
CustomAttributes[]
CustomAttributes[]=alignment
AttributeType[alignment]=select
AttributeDefault[alignment]=center
AttributeOptions[alignment]=center;start;end;justify
AttributeLabel[alignment]=Alignment
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="text_align" custom:alignment="center"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="text_align" alignment="center"><paragraph>Text</paragraph></custom>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="text_align" colour="red"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Textausrichtung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `alignment` | select | Auswahlliste: center, start, end, justify (Standard center) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/text_align-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-text-align exp-tag-text-align--align-" data-exp-tag="text_align"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-text-align exp-tag-text-align--align-" data-exp-tag="text_align"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-text-align exp-tag-text-align--align-" data-exp-tag="text_align"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "text_align",
    "tag": "text_align",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
