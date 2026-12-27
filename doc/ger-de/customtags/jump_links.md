# Sprunglinks (`jump_links`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine kurze Liste von Links zu Abschnitten weiter unten auf der Seite. Legen Sie eine Liste von Links zu Sprungmarken oder Überschriften hinein.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[jump_links]
Label=Jump links
Description=A short list of links to sections further down the page.
Family=layout
Since=6.0.15
Icon=box-arrow-in-down
CustomAttributes[]
CustomAttributes[]=title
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
<paragraph><custom name="jump_links"><ul><li><paragraph><link url="#install">Install</link></paragraph></li></ul></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="jump_links"><ul><li><paragraph><link url="#install">Install</link></paragraph></li></ul></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="jump_links" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'jump_links' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Sprunglinks**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 80 Zeichen) | nein |

- `title`: Standard: „Auf dieser Seite“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/jump_links-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<nav class="exp-tag exp-tag-jump-links" data-exp-tag="jump_links" aria-labelledby="exp-tag-jump_links-1"><p class="exp-tag-jump-links__title" id="exp-tag-jump_links-1">On this page</p><div class="exp-tag-jump-links__body">
<ul>

<li><a href="/" target="_self">Install</a></li>

</ul>
</div></nav>
```

**E-Mail**

```html
<nav class="exp-tag exp-tag-jump-links" data-exp-tag="jump_links" aria-labelledby="exp-tag-jump_links-1"><p class="exp-tag-jump-links__title" id="exp-tag-jump_links-1">On this page</p><div class="exp-tag-jump-links__body">
<ul>

<li><a href="/" target="_self">Install</a></li>

</ul>
</div></nav>
```

**Druck und PDF**

```html
<nav class="exp-tag exp-tag-jump-links" data-exp-tag="jump_links" aria-labelledby="exp-tag-jump_links-1"><p class="exp-tag-jump-links__title" id="exp-tag-jump_links-1">On this page</p><div class="exp-tag-jump-links__body">
<ul>

<li><a href="/" target="_self">Install</a></li>

</ul>
</div></nav>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "jump_links",
    "tag": "jump_links",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Install",
    "children": []
  }
]
```
