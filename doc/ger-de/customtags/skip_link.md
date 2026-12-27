# Überspringen-Link (`skip_link`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Link vor einem langen Block, etwa einer großen Tabelle, mit dem Tastaturnutzer ihn überspringen. Erfüllt WCAG 2.4.1 (Blöcke umgehen); der Link erscheint, sobald er den Tastaturfokus erhält.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[skip_link]
Label=Skip link
Description=A link before a long block, such as a large table or embedded content, that lets keyboard users skip past it.
Family=layout
Since=6.0.15
Icon=skip-forward
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Link text
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="skip_link"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="skip_link"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="skip_link" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'skip_link' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Überspringen-Link**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Linktext, höchstens 80 Zeichen) | nein |

- `label`: Standard: „Diesen Teil überspringen“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/skip_link-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-skip-link" data-exp-tag="skip_link"><a class="exp-tag-skip-link__link" href="#exp-tag-skip_link-1-end">Skip this part</a><p>Text</p><span id="exp-tag-skip_link-1-end" class="exp-tag-skip-link__end" tabindex="-1"></span></div>
```

**E-Mail**

```html
<p>Text</p>
```

**Druck und PDF**

```html
<p>Text</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "skip_link",
    "tag": "skip_link",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
