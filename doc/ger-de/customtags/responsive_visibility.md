# Sichtbarkeit je Bildschirmgröße (`responsive_visibility`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Zeigt einen Abschnitt nur auf kleinen oder nur auf großen Bildschirmen. Ausgeblendeter Inhalt ist auch für Screenreader verborgen; legen Sie hier nicht die einzige Fassung wichtiger Texte ab.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[responsive_visibility]
Label=Screen size visibility
Description=Shows a passage only on small or only on large screens.
Family=layout
Since=6.0.15
Icon=devices
CustomAttributes[]
CustomAttributes[]=show
AttributeType[show]=select
AttributeDefault[show]=small_only
AttributeOptions[show]=small_only;large_only
AttributeLabel[show]=Show on
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="responsive_visibility" custom:show="small_only"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="responsive_visibility" show="small_only"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="responsive_visibility" show="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'responsive_visibility' at /section/paragraph[1]/custom[1]: The attribute 'show' must be one of: small_only, large_only.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Sichtbarkeit je Bildschirmgröße**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `show` | select | Auswahlliste: small_only, large_only (Standard small_only) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/responsive_visibility-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-responsive-visibility exp-tag-responsive-visibility--show-small_only" data-exp-tag="responsive_visibility"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-responsive-visibility exp-tag-responsive-visibility--show-small_only" data-exp-tag="responsive_visibility"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-responsive-visibility exp-tag-responsive-visibility--show-small_only" data-exp-tag="responsive_visibility"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "responsive_visibility",
    "tag": "responsive_visibility",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "show",
        "type": "select",
        "value": "small_only"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
