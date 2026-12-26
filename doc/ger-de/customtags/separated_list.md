# Fließliste (`separated_list`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine kurze Liste in einer Zeile mit Trennzeichen, etwa „Start · Über uns · Kontakt“. Legen Sie eine Aufzählung hinein.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[separated_list]
Label=Inline list
Description=A short list shown on one line with separators, such as "Home · About · Contact".
Family=layout
Since=6.0.15
Icon=inline-list
CustomAttributes[]
CustomAttributes[]=separator
AttributeType[separator]=select
AttributeDefault[separator]=dot
AttributeOptions[separator]=dot;bar;slash;comma
AttributeLabel[separator]=Separator
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="separated_list"><ul><li><paragraph>Home</paragraph></li><li><paragraph>About</paragraph></li></ul></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="separated_list"><ul><li><paragraph>Home</paragraph></li><li><paragraph>About</paragraph></li></ul></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="separated_list" separator="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'separated_list' at /section/paragraph[1]/custom[1]: The attribute 'separator' must be one of: dot, bar, slash, comma.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Fließliste**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `separator` | select | Auswahlliste: dot, bar, slash, comma (Standard dot) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/separated_list-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-separated-list exp-tag-separated-list--separator-dot" data-exp-tag="separated_list">
<ul>

<li>Home</li>

<li>About</li>

</ul>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-separated-list exp-tag-separated-list--separator-dot" data-exp-tag="separated_list">
<ul>

<li>Home</li>

<li>About</li>

</ul>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-separated-list exp-tag-separated-list--separator-dot" data-exp-tag="separated_list">
<ul>

<li>Home</li>

<li>About</li>

</ul>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "separated_list",
    "tag": "separated_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "separator",
        "type": "select",
        "value": "dot"
      }
    ],
    "errors": [],
    "text": "Home About",
    "children": []
  }
]
```
