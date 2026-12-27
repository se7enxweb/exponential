# Vor- und Nachteile (`pros_cons`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Vor- und Nachteile nebeneinander. Er nimmt die Tags [`pro_con_list`](pro_con_list.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[pros_cons]
Label=Pros and cons
Description=Advantages and disadvantages side by side.
Family=layout
Since=6.0.15
Icon=plus-slash-minus
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=pro_con_list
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
<custom name="pros_cons" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'pros_cons' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Vor- und Nachteile**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/pros_cons-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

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
