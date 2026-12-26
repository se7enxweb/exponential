# Marke (`trademark`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Produkt- oder Firmenname mit seinem Markenzeichen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[trademark]
Label=Trademark
Description=A product or company name with its trademark sign.
Family=layout
Since=6.0.15
Icon=trademark
CustomAttributes[]
CustomAttributes[]=sign
AttributeType[sign]=select
AttributeDefault[sign]=tm
AttributeOptions[sign]=tm;registered;service;none
AttributeLabel[sign]=Sign
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="trademark" custom:sign="tm">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="trademark" sign="tm">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="trademark" sign="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'trademark' at /section/paragraph[1]/custom[1]: The attribute 'sign' must be one of: tm, registered, service, none.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Marke**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `sign` | select | Auswahlliste: tm, registered, service, none (Standard tm) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/trademark-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-trademark exp-tag-trademark--sign-tm" data-exp-tag="trademark">Text<sup>&trade;</sup></span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-trademark exp-tag-trademark--sign-tm" data-exp-tag="trademark">Text<sup>&trade;</sup></span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-trademark exp-tag-trademark--sign-tm" data-exp-tag="trademark">Text<sup>&trade;</sup></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "trademark",
    "tag": "trademark",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "sign",
        "type": "select",
        "value": "tm"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
