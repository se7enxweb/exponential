# Beim Scrollen einblenden (`scroll_reveal`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Blendet einen Block beim Hinscrollen ein oder schiebt ihn herein, außer der Leser wünscht weniger Bewegung. Reines CSS: Der Inhalt ist immer da; bei reduzierter Bewegung bewegt sich nichts.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[scroll_reveal]
Label=Scroll reveal
Description=Fades or slides a block into view as the reader scrolls to it, unless the reader prefers less motion.
Family=layout
Since=6.0.15
Icon=reveal
CustomAttributes[]
CustomAttributes[]=effect
AttributeType[effect]=select
AttributeDefault[effect]=fade
AttributeOptions[effect]=fade;rise;none
AttributeLabel[effect]=Effect
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="scroll_reveal" custom:effect="fade"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="scroll_reveal" effect="fade"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="scroll_reveal" effect="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'scroll_reveal' at /section/paragraph[1]/custom[1]: The attribute 'effect' must be one of: fade, rise, none.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Beim Scrollen einblenden**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `effect` | select | Auswahlliste: fade, rise, none (Standard fade) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/scroll_reveal-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-scroll-reveal exp-tag-scroll-reveal--effect-fade" data-exp-tag="scroll_reveal"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-scroll-reveal exp-tag-scroll-reveal--effect-fade" data-exp-tag="scroll_reveal"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-scroll-reveal exp-tag-scroll-reveal--effect-fade" data-exp-tag="scroll_reveal"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "scroll_reveal",
    "tag": "scroll_reveal",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "effect",
        "type": "select",
        "value": "fade"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
