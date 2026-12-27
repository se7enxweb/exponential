# Seitenmarke der Druckausgabe (`print_page_marker`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Markiert, wo eine Seite der gedruckten Ausgabe beginnt, damit Leser Seitenzahlen zitieren können.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[print_page_marker]
Label=Print page marker
Description=Marks where a page of the printed edition begins, so readers can cite page numbers.
Family=layout
Since=6.0.15
Icon=file-earmark
CustomAttributes[]
CustomAttributes[]=page
AttributeType[page]=text
AttributeRequired[page]=true
AttributeDefault[page]=1
AttributeMax[page]=12
AttributeValidation[page]=^[0-9A-Za-z]{1,12}$
AttributeLabel[page]=Page
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="print_page_marker" custom:page="1"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="print_page_marker" page="1"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="print_page_marker" page="xxxxxxxxxxxxxxxxxxxxxx">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'print_page_marker' at /section/paragraph[1]/custom[1]: The attribute 'page' must be at most 12 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Seitenmarke der Druckausgabe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `page` | text | Textfeld (Seite, höchstens 12 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/print_page_marker-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-print-page-marker" data-exp-tag="print_page_marker" id="page-1" data-exp-page="1"><span class="exp-tag-sr">Page 1</span></span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-print-page-marker" data-exp-tag="print_page_marker" id="page-1" data-exp-page="1"><span class="exp-tag-sr">Page 1</span></span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-print-page-marker" data-exp-tag="print_page_marker" id="page-1" data-exp-page="1"><span class="exp-tag-sr">Page 1</span></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "print_page_marker",
    "tag": "print_page_marker",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "page",
        "type": "text",
        "value": "1"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
