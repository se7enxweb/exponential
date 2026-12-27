# Überschriftengruppe (`heading_group`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Überschrift, zusammengehalten mit ihrer Unterzeile oder ihrem Alternativtitel.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[heading_group]
Label=Heading group
Description=A heading kept together with its tagline or alternative title.
Family=layout
Since=6.0.15
Icon=type-h1
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=tagline
CustomAttributes[]=level
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[tagline]=text
AttributeRequired[tagline]=true
AttributeDefault[tagline]=Tagline
AttributeMax[tagline]=200
AttributeLabel[tagline]=Tagline
AttributeType[level]=select
AttributeDefault[level]=h2
AttributeOptions[level]=h2;h3;h4
AttributeLabel[level]=Heading level
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
SearchText[]=tagline
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="heading_group" custom:title="Title" custom:tagline="Tagline" custom:level="h2"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="heading_group" title="Title" tagline="Tagline" level="h2"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="heading_group" level="purple"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'heading_group' at /section/paragraph[1]/custom[1]: The attribute 'level' must be one of: h2, h3, h4.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Überschriftengruppe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | ja |
| `tagline` | text | Textfeld (Unterzeile, höchstens 200 Zeichen) | ja |
| `level` | select | Auswahlliste: h2, h3, h4 (Standard h2) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/heading_group-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<hgroup class="exp-tag exp-tag-heading-group exp-tag-heading-group--level-h2" data-exp-tag="heading_group"><h2 class="exp-tag-heading-group__title">Title</h2><p class="exp-tag-heading-group__tagline">Tagline</p></hgroup>
```

**E-Mail**

```html
<hgroup class="exp-tag exp-tag-heading-group exp-tag-heading-group--level-h2" data-exp-tag="heading_group"><h2 class="exp-tag-heading-group__title">Title</h2><p class="exp-tag-heading-group__tagline">Tagline</p></hgroup>
```

**Druck und PDF**

```html
<hgroup class="exp-tag exp-tag-heading-group exp-tag-heading-group--level-h2" data-exp-tag="heading_group"><h2 class="exp-tag-heading-group__title">Title</h2><p class="exp-tag-heading-group__tagline">Tagline</p></hgroup>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "heading_group",
    "tag": "heading_group",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "tagline",
        "type": "text",
        "value": "Tagline"
      },
      {
        "name": "level",
        "type": "select",
        "value": "h2"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
