# Liste der Vor- oder Nachteile (`pro_con_list`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Liste der Vor- oder der Nachteile in einem Vor-und-Nachteile-Tag.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[pro_con_list]
Label=Pros or cons list
Description=The list of advantages or of disadvantages in a pros and cons tag.
Family=layout
Since=6.0.15
Icon=list-check
CustomAttributes[]
CustomAttributes[]=kind
CustomAttributes[]=title
AttributeType[kind]=select
AttributeDefault[kind]=pro
AttributeOptions[kind]=pro;con
AttributeLabel[kind]=Kind
AttributeType[title]=text
AttributeMax[title]=80
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="pros_cons" custom:title="Static cache"><paragraph><custom name="pro_con_list" custom:kind="pro"><ul><li><paragraph>Fast</paragraph></li></ul></custom></paragraph><paragraph><custom name="pro_con_list" custom:kind="con"><ul><li><paragraph>Stale pages</paragraph></li></ul></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="pros_cons" title="Static cache"><paragraph><custom name="pro_con_list" kind="pro"><ul><li><paragraph>Fast</paragraph></li></ul></custom></paragraph><paragraph><custom name="pro_con_list" kind="con"><ul><li><paragraph>Stale pages</paragraph></li></ul></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="pro_con_list" kind="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'pro_con_list' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: pro, con.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Liste der Vor- oder Nachteile**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `kind` | select | Auswahlliste: pro, con (Standard pro) | nein |
| `title` | text | Textfeld (Titel, höchstens 80 Zeichen) | nein |

- `title`: Standard: „Vorteile“ oder „Nachteile“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/pro_con_list-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-pros-cons" data-exp-tag="pros_cons" aria-labelledby="exp-tag-pros_cons-1"><p class="exp-tag-pros-cons__title" id="exp-tag-pros_cons-1">Static cache</p><div class="exp-tag-pros-cons__body">
<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-pro" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Pros</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Fast</li>

</ul>
</div></div>

<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-con" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Cons</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Stale pages</li>

</ul>
</div></div>
</div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-pros-cons" data-exp-tag="pros_cons" aria-labelledby="exp-tag-pros_cons-1"><p class="exp-tag-pros-cons__title" id="exp-tag-pros_cons-1">Static cache</p><div class="exp-tag-pros-cons__body">
<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-pro" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Pros</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Fast</li>

</ul>
</div></div>

<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-con" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Cons</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Stale pages</li>

</ul>
</div></div>
</div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-pros-cons" data-exp-tag="pros_cons" aria-labelledby="exp-tag-pros_cons-1"><p class="exp-tag-pros-cons__title" id="exp-tag-pros_cons-1">Static cache</p><div class="exp-tag-pros-cons__body">
<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-pro" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Pros</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Fast</li>

</ul>
</div></div>

<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-con" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Cons</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Stale pages</li>

</ul>
</div></div>
</div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "pros_cons",
    "tag": "pros_cons",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Static cache"
      }
    ],
    "errors": [],
    "text": "Fast Stale pages",
    "children": [
      {
        "name": "pro_con_list",
        "tag": "pro_con_list",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "pro"
          },
          {
            "name": "title",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "Fast",
        "children": []
      },
      {
        "name": "pro_con_list",
        "tag": "pro_con_list",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "con"
          },
          {
            "name": "title",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "Stale pages",
        "children": []
      }
    ]
  }
]
```
