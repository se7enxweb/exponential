# Baumliste (`tree_list`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine verschachtelte Liste, als Baum gezeichnet, etwa eine Ordnerstruktur oder Hierarchie. Legen Sie eine verschachtelte Aufzählung hinein.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[tree_list]
Label=Tree list
Description=A nested list drawn as a tree, such as a folder structure or a hierarchy.
Family=layout
Since=6.0.15
Icon=tree
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="tree_list" custom:label="Folders"><ul><li><paragraph>design</paragraph><ul><li><paragraph>standard</paragraph></li></ul></li></ul></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="tree_list" label="Folders"><ul><li><paragraph>design</paragraph><ul><li><paragraph>standard</paragraph></li></ul></li></ul></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="tree_list" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'tree_list' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Baumliste**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Name für Screenreader, höchstens 80 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/tree_list-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-tree-list" data-exp-tag="tree_list" role="group" aria-label="Folders">
<ul>

<li><p>design</p>
<ul>

<li>standard</li>

</ul>
</li>

</ul>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-tree-list" data-exp-tag="tree_list" role="group" aria-label="Folders">
<ul>

<li><p>design</p>
<ul>

<li>standard</li>

</ul>
</li>

</ul>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-tree-list" data-exp-tag="tree_list" role="group" aria-label="Folders">
<ul>

<li><p>design</p>
<ul>

<li>standard</li>

</ul>
</li>

</ul>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "tree_list",
    "tag": "tree_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Folders"
      }
    ],
    "errors": [],
    "text": "design standard",
    "children": []
  }
]
```
