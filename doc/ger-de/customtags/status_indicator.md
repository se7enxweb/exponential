# Statusanzeige (`status_indicator`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein farbiger Punkt mit einem Wort für einen Zustand, etwa online, beschäftigt oder offline. Der Zustand ist der Text; der Punkt wiederholt ihn nur.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[status_indicator]
Label=Status indicator
Description=A colored dot with a word for a state, such as online, busy or offline.
Family=layout
Since=6.0.15
Icon=circle-half
CustomAttributes[]
CustomAttributes[]=state
AttributeType[state]=select
AttributeDefault[state]=unknown
AttributeOptions[state]=unknown;online;away;busy;offline
AttributeLabel[state]=State
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="status_indicator" custom:state="unknown">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="status_indicator" state="unknown">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="status_indicator" state="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'status_indicator' at /section/paragraph[1]/custom[1]: The attribute 'state' must be one of: unknown, online, away, busy, offline.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Statusanzeige**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `state` | select | Auswahlliste: unknown, online, away, busy, offline (Standard unknown) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/status_indicator-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-status-indicator exp-tag-status-indicator--state-unknown" data-exp-tag="status_indicator"><span class="exp-tag-status-indicator__dot" aria-hidden="true"></span>Text</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-status-indicator exp-tag-status-indicator--state-unknown" data-exp-tag="status_indicator"><span class="exp-tag-status-indicator__dot" aria-hidden="true"></span>Text</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-status-indicator exp-tag-status-indicator--state-unknown" data-exp-tag="status_indicator"><span class="exp-tag-status-indicator__dot" aria-hidden="true"></span>Text</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "status_indicator",
    "tag": "status_indicator",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "state",
        "type": "select",
        "value": "unknown"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
