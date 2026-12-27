# Schritt-für-Schritt-Ansicht (`walkthrough`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Schritte, einzeln gezeigt mit Zurück- und Weiter-Schaltflächen, für geführte Aufgaben. Die Schrittnummer wird höflich angesagt; ohne JavaScript stehen alle Schritte da. Er nimmt die Tags [`step`](step.md) auf. Das Modul `customtags/walkthrough.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[walkthrough]
Label=Walkthrough
Description=Steps shown one at a time with previous and next buttons, for guided tasks.
Family=layout
Since=6.0.15
Icon=signpost-split
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=step
JavaScript[]
JavaScript[]=customtags/walkthrough.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="walkthrough" custom:title="Set up"><paragraph><custom name="step" custom:title="Sign in"><paragraph>Open the admin.</paragraph></custom></paragraph><paragraph><custom name="step" custom:title="Open Setup"><paragraph>Choose Setup.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="walkthrough" title="Set up"><paragraph><custom name="step" title="Sign in"><paragraph>Open the admin.</paragraph></custom></paragraph><paragraph><custom name="step" title="Open Setup"><paragraph>Choose Setup.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="walkthrough" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'walkthrough' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Schritt-für-Schritt-Ansicht**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/walkthrough-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-walkthrough" data-exp-tag="walkthrough" data-exp-prev="Previous" data-exp-next="Next" data-exp-of="Step %current of %total" aria-labelledby="exp-tag-walkthrough-1"><p class="exp-tag-walkthrough__title" id="exp-tag-walkthrough-1">Set up</p><ol class="exp-tag-walkthrough__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Sign in</p><div class="exp-tag-step__body"><p>Open the admin.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Open Setup</p><div class="exp-tag-step__body"><p>Choose Setup.</p></div></li>
</ol></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-walkthrough" data-exp-tag="walkthrough" data-exp-prev="Previous" data-exp-next="Next" data-exp-of="Step %current of %total" aria-labelledby="exp-tag-walkthrough-1"><p class="exp-tag-walkthrough__title" id="exp-tag-walkthrough-1">Set up</p><ol class="exp-tag-walkthrough__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Sign in</p><div class="exp-tag-step__body"><p>Open the admin.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Open Setup</p><div class="exp-tag-step__body"><p>Choose Setup.</p></div></li>
</ol></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-walkthrough" data-exp-tag="walkthrough" data-exp-prev="Previous" data-exp-next="Next" data-exp-of="Step %current of %total" aria-labelledby="exp-tag-walkthrough-1"><p class="exp-tag-walkthrough__title" id="exp-tag-walkthrough-1">Set up</p><ol class="exp-tag-walkthrough__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Sign in</p><div class="exp-tag-step__body"><p>Open the admin.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Open Setup</p><div class="exp-tag-step__body"><p>Choose Setup.</p></div></li>
</ol></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "walkthrough",
    "tag": "walkthrough",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Set up"
      }
    ],
    "errors": [],
    "text": "Open the admin. Choose Setup.",
    "children": [
      {
        "name": "step",
        "tag": "step",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Sign in"
          }
        ],
        "errors": [],
        "text": "Open the admin.",
        "children": []
      },
      {
        "name": "step",
        "tag": "step",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Open Setup"
          }
        ],
        "errors": [],
        "text": "Choose Setup.",
        "children": []
      }
    ]
  }
]
```
