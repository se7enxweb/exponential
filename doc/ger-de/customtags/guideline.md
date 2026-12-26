# Richtlinie (`guideline`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Empfehlung, markiert als richtig, falsch oder Vorsicht. Die Art steht als Wort da, nicht nur als Farbe.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[guideline]
Label=Guideline
Description=One recommendation marked as do, don't or caution.
Family=layout
Since=6.0.15
Icon=guideline
CustomAttributes[]
CustomAttributes[]=kind
AttributeType[kind]=select
AttributeDefault[kind]=do
AttributeOptions[kind]=do;dont;caution
AttributeLabel[kind]=Kind
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="do_dont"><paragraph><custom name="guideline" custom:kind="do"><paragraph>Write short sentences.</paragraph></custom></paragraph><paragraph><custom name="guideline" custom:kind="dont"><paragraph>Use jargon.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="do_dont"><paragraph><custom name="guideline" kind="do"><paragraph>Write short sentences.</paragraph></custom></paragraph><paragraph><custom name="guideline" kind="dont"><paragraph>Use jargon.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="guideline" kind="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'guideline' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: do, dont, caution.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Richtlinie**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `kind` | select | Auswahlliste: do, dont, caution (Standard do) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/guideline-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-do-dont" data-exp-tag="do_dont">
<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-do" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Do</p><div class="exp-tag-guideline__body"><p>Write short sentences.</p></div></div>

<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-dont" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Don’t</p><div class="exp-tag-guideline__body"><p>Use jargon.</p></div></div>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-do-dont" data-exp-tag="do_dont">
<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-do" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Do</p><div class="exp-tag-guideline__body"><p>Write short sentences.</p></div></div>

<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-dont" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Don’t</p><div class="exp-tag-guideline__body"><p>Use jargon.</p></div></div>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-do-dont" data-exp-tag="do_dont">
<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-do" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Do</p><div class="exp-tag-guideline__body"><p>Write short sentences.</p></div></div>

<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-dont" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Don’t</p><div class="exp-tag-guideline__body"><p>Use jargon.</p></div></div>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "do_dont",
    "tag": "do_dont",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Write short sentences. Use jargon.",
    "children": [
      {
        "name": "guideline",
        "tag": "guideline",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "do"
          }
        ],
        "errors": [],
        "text": "Write short sentences.",
        "children": []
      },
      {
        "name": "guideline",
        "tag": "guideline",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "dont"
          }
        ],
        "errors": [],
        "text": "Use jargon.",
        "children": []
      }
    ]
  }
]
```
