# Beweis (`proof`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Der Beweis eines Satzes, beendet mit dem Beweisende-Zeichen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[proof]
Label=Proof
Description=The proof of a theorem, ended with the end-of-proof mark.
Family=layout
Since=6.0.15
Icon=check2-square
CustomAttributes[]
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="proof"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="proof"><paragraph>Text</paragraph></custom>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="proof" colour="red"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Beweis**.
3. Füllen Sie den Dialog aus und wählen Sie **Einfügen**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

Der Tag hat keine Attribute; der Dialog fügt ihn direkt ein.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-proof" data-exp-tag="proof"><span class="exp-tag-proof__head">Proof.</span><div class="exp-tag-proof__body"><p>Text</p></div><span class="exp-tag-proof__end" aria-label="End of proof">&#8718;</span></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-proof" data-exp-tag="proof"><span class="exp-tag-proof__head">Proof.</span><div class="exp-tag-proof__body"><p>Text</p></div><span class="exp-tag-proof__end" aria-label="End of proof">&#8718;</span></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-proof" data-exp-tag="proof"><span class="exp-tag-proof__head">Proof.</span><div class="exp-tag-proof__body"><p>Text</p></div><span class="exp-tag-proof__end" aria-label="End of proof">&#8718;</span></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "proof",
    "tag": "proof",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
