# Textänderung (`text_change`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Markiert Text als eingefügt oder gelöscht, mit Datum und Grund der Änderung. Verwendet `ins` und `del`; die Änderung hängt nicht nur an der Farbe.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[text_change]
Label=Text change
Description=Marks text as inserted or deleted, with the date and reason of the change.
Family=layout
Since=6.0.15
Icon=track-changes
CustomAttributes[]
CustomAttributes[]=kind
CustomAttributes[]=date
CustomAttributes[]=reason
AttributeType[kind]=select
AttributeDefault[kind]=inserted
AttributeOptions[kind]=inserted;deleted
AttributeLabel[kind]=Kind
AttributeType[date]=date
AttributeLabel[date]=Date
AttributeType[reason]=text
AttributeMax[reason]=200
AttributeLabel[reason]=Reason
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="text_change" custom:kind="inserted">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="text_change" kind="inserted">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="text_change" kind="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'text_change' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: inserted, deleted.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Textänderung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `kind` | select | Auswahlliste: inserted, deleted (Standard inserted) | nein |
| `date` | date | Textfeld (Datum) | nein |
| `reason` | text | Textfeld (Grund, höchstens 200 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/text_change-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A <ins class="exp-tag exp-tag-text-change exp-tag-text-change--kind-inserted" data-exp-tag="text_change">Text</ins>
 B</p>
```

**E-Mail**

```html
<p>A <ins class="exp-tag exp-tag-text-change exp-tag-text-change--kind-inserted" data-exp-tag="text_change">Text</ins>
 B</p>
```

**Druck und PDF**

```html
<p>A <ins class="exp-tag exp-tag-text-change exp-tag-text-change--kind-inserted" data-exp-tag="text_change">Text</ins>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "text_change",
    "tag": "text_change",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "kind",
        "type": "select",
        "value": "inserted"
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      },
      {
        "name": "reason",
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
