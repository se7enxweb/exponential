# Irrtum und Tatsache (`myth_fact`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Nennt einen verbreiteten Irrtum und stellt ihn mit den Tatsachen richtig. Beide Teile tragen eine Beschriftung, nicht nur eine Farbe.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[myth_fact]
Label=Myth and fact
Description=States a common mistaken belief and corrects it with the facts.
Family=layout
Since=6.0.15
Icon=question-diamond
CustomAttributes[]
CustomAttributes[]=myth
AttributeType[myth]=text
AttributeRequired[myth]=true
AttributeMax[myth]=300
AttributeLabel[myth]=Myth
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=myth
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="myth_fact" custom:myth="A long page is always slow."><paragraph>The number and size of its files matter more than its length.</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="myth_fact" myth="A long page is always slow."><paragraph>The number and size of its files matter more than its length.</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="myth_fact" myth="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 310 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'myth_fact' at /section/paragraph[1]/custom[1]: The attribute 'myth' must be at most 300 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Irrtum und Tatsache**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `myth` | text | Textfeld (Irrtum, höchstens 300 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/myth_fact-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-myth-fact" data-exp-tag="myth_fact" role="group" aria-labelledby="exp-tag-myth_fact-1"><p class="exp-tag-myth-fact__myth" id="exp-tag-myth_fact-1"><strong class="exp-tag-myth-fact__label">Myth:</strong> A long page is always slow.</p><p class="exp-tag-myth-fact__head"><strong class="exp-tag-myth-fact__label">Fact:</strong></p><div class="exp-tag-myth-fact__body"><p>The number and size of its files matter more than its length.</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-myth-fact" data-exp-tag="myth_fact" role="group" aria-labelledby="exp-tag-myth_fact-1"><p class="exp-tag-myth-fact__myth" id="exp-tag-myth_fact-1"><strong class="exp-tag-myth-fact__label">Myth:</strong> A long page is always slow.</p><p class="exp-tag-myth-fact__head"><strong class="exp-tag-myth-fact__label">Fact:</strong></p><div class="exp-tag-myth-fact__body"><p>The number and size of its files matter more than its length.</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-myth-fact" data-exp-tag="myth_fact" role="group" aria-labelledby="exp-tag-myth_fact-1"><p class="exp-tag-myth-fact__myth" id="exp-tag-myth_fact-1"><strong class="exp-tag-myth-fact__label">Myth:</strong> A long page is always slow.</p><p class="exp-tag-myth-fact__head"><strong class="exp-tag-myth-fact__label">Fact:</strong></p><div class="exp-tag-myth-fact__body"><p>The number and size of its files matter more than its length.</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "myth_fact",
    "tag": "myth_fact",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "myth",
        "type": "text",
        "value": "A long page is always slow."
      }
    ],
    "errors": [],
    "text": "The number and size of its files matter more than its length.",
    "children": []
  }
]
```
