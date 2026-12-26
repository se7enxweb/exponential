# Eingabeaktion (`input_action`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Maus- oder Touch-Aktion, etwa Rechtsklick oder Wischen, überall gleich geschrieben.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[input_action]
Label=Input action
Description=A mouse or touch action, such as right-click or swipe, written the same way everywhere.
Family=layout
Since=6.0.15
Icon=pointer
CustomAttributes[]
CustomAttributes[]=action
AttributeType[action]=select
AttributeDefault[action]=click
AttributeOptions[action]=click;double_click;right_click;tap;long_press;swipe;drag;scroll
AttributeLabel[action]=Action
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="input_action" custom:action="click"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="input_action" action="click"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="input_action" action="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'input_action' at /section/paragraph[1]/custom[1]: The attribute 'action' must be one of: click, double_click, right_click, tap, long_press, swipe, drag, scroll.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Eingabeaktion**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `action` | select | Auswahlliste: click, double_click, right_click, tap, long_press, swipe, drag, scroll (Standard click) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/input_action-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-input-action exp-tag-input-action--action-click" data-exp-tag="input_action">Click</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-input-action exp-tag-input-action--action-click" data-exp-tag="input_action">Click</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-input-action exp-tag-input-action--action-click" data-exp-tag="input_action">Click</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "input_action",
    "tag": "input_action",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "action",
        "type": "select",
        "value": "click"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
