# Sichtbarkeit je Ausgabe (`output_visibility`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Zeigt einen Abschnitt nur im Web, nur in E-Mails oder nur im Druck, oder blendet ihn in einer Ausgabe aus. Die Webseite blendet Drucktext am Bildschirm und Bildschirmtext beim Drucken aus dem Browser aus.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[output_visibility]
Label=Output visibility
Description=Shows a passage only on the web, only in e-mail or only in print, or hides it in one of them.
Family=layout
Since=6.0.15
Icon=eye
CustomAttributes[]
CustomAttributes[]=show
AttributeType[show]=select
AttributeDefault[show]=not_print
AttributeOptions[show]=not_print;web_only;email_only;print_only;not_email
AttributeLabel[show]=Show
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
<paragraph><custom name="output_visibility" custom:show="not_print"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="output_visibility" show="not_print"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="output_visibility" show="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'output_visibility' at /section/paragraph[1]/custom[1]: The attribute 'show' must be one of: not_print, web_only, email_only, print_only, not_email.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Sichtbarkeit je Ausgabe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `show` | select | Auswahlliste: not_print, web_only, email_only, print_only, not_email (Standard not_print) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/output_visibility-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-output-visibility exp-tag-output-visibility--show-not_print" data-exp-tag="output_visibility"><p>Text</p></div>
```

**E-Mail**

```html
<div><p>Text</p></div>
```

**Druck und PDF**

```html
(leer)
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "output_visibility",
    "tag": "output_visibility",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "show",
        "type": "select",
        "value": "not_print"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
