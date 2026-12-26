# Versionshinweis (`version_note`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Markiert, in welcher Version etwas hinzukam, sich änderte, veraltet ist oder entfernt wurde.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[version_note]
Label=Version note
Description=Marks in which version something was added, changed, deprecated or removed.
Family=layout
Since=6.0.15
Icon=version
CustomAttributes[]
CustomAttributes[]=version
CustomAttributes[]=change
AttributeType[version]=text
AttributeRequired[version]=true
AttributeDefault[version]=6.0.15
AttributeMax[version]=32
AttributeValidation[version]=^[0-9][0-9A-Za-z.+-]{0,31}$
AttributeLabel[version]=Version
AttributeType[change]=select
AttributeDefault[change]=added
AttributeOptions[change]=added;changed;deprecated;removed
AttributeLabel[change]=Change
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="version_note" custom:version="6.0.15" custom:change="added"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="version_note" version="6.0.15" change="added"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="version_note" change="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'version_note' at /section/paragraph[1]/custom[1]: The attribute 'change' must be one of: added, changed, deprecated, removed.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Versionshinweis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `version` | text | Textfeld (Version, höchstens 32 Zeichen) | ja |
| `change` | select | Auswahlliste: added, changed, deprecated, removed (Standard added) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/version_note-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-version-note exp-tag-version-note--change-added" data-exp-tag="version_note">Added in 6.0.15</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-version-note exp-tag-version-note--change-added" data-exp-tag="version_note">Added in 6.0.15</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-version-note exp-tag-version-note--change-added" data-exp-tag="version_note">Added in 6.0.15</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "version_note",
    "tag": "version_note",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "version",
        "type": "text",
        "value": "6.0.15"
      },
      {
        "name": "change",
        "type": "select",
        "value": "added"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
