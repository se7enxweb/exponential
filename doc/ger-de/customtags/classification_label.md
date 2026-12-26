# Einstufung (`classification_label`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Schutzstufe eines Dokuments, etwa öffentlich, intern oder vertraulich.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[classification_label]
Label=Classification label
Description=The information security class of a document, such as public, internal or confidential.
Family=layout
Since=6.0.15
Icon=lock
CustomAttributes[]
CustomAttributes[]=level
AttributeType[level]=select
AttributeDefault[level]=internal
AttributeOptions[level]=public;internal;confidential;strictly_confidential
AttributeLabel[level]=Level
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="classification_label" custom:level="internal"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="classification_label" level="internal"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="classification_label" level="purple"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'classification_label' at /section/paragraph[1]/custom[1]: The attribute 'level' must be one of: public, internal, confidential, strictly_confidential.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Einstufung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `level` | select | Auswahlliste: public, internal, confidential, strictly_confidential (Standard internal) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/classification_label-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p class="exp-tag exp-tag-classification-label exp-tag-classification-label--level-internal" data-exp-tag="classification_label">Internal</p>
```

**E-Mail**

```html
<p class="exp-tag exp-tag-classification-label exp-tag-classification-label--level-internal" data-exp-tag="classification_label">Internal</p>
```

**Druck und PDF**

```html
<p class="exp-tag exp-tag-classification-label exp-tag-classification-label--level-internal" data-exp-tag="classification_label">Internal</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "classification_label",
    "tag": "classification_label",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "level",
        "type": "select",
        "value": "internal"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
