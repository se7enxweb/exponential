# Buchteil (`book_section`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Vor- oder Nachspann eines Buchs oder langen Dokuments, etwa Vorwort, Anhang oder Impressum. Verwendet die DPUB-ARIA-Rolle seiner Art (`doc-preface`, `doc-appendix` ...).

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[book_section]
Label=Book section
Description=A front or back part of a book or long document, such as preface, appendix or colophon.
Family=layout
Since=6.0.15
Icon=book
CustomAttributes[]
CustomAttributes[]=kind
CustomAttributes[]=title
AttributeType[kind]=select
AttributeDefault[kind]=preface
AttributeOptions[kind]=preface;foreword;introduction;prologue;epilogue;afterword;conclusion;appendix;acknowledgments;dedication;colophon
AttributeLabel[kind]=Kind
AttributeType[title]=text
AttributeMax[title]=160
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
<paragraph><custom name="book_section" custom:kind="preface" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="book_section" kind="preface" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="book_section" kind="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'book_section' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: preface, foreword, introduction, prologue, epilogue, afterword, conclusion, appendix, acknowledgments, dedication, colophon.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Buchteil**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `kind` | select | Auswahlliste: preface, foreword, introduction, prologue, epilogue, afterword, conclusion, appendix, acknowledgments, dedication, colophon (Standard preface) | nein |
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/book_section-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-book-section exp-tag-book-section--kind-preface" data-exp-tag="book_section" role="doc-preface" aria-labelledby="exp-tag-book_section-1"><p class="exp-tag-book-section__title" id="exp-tag-book_section-1">Title</p><div class="exp-tag-book-section__body"><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-book-section exp-tag-book-section--kind-preface" data-exp-tag="book_section" role="doc-preface" aria-labelledby="exp-tag-book_section-1"><p class="exp-tag-book-section__title" id="exp-tag-book_section-1">Title</p><div class="exp-tag-book-section__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-book-section exp-tag-book-section--kind-preface" data-exp-tag="book_section" role="doc-preface" aria-labelledby="exp-tag-book_section-1"><p class="exp-tag-book-section__title" id="exp-tag-book_section-1">Title</p><div class="exp-tag-book-section__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "book_section",
    "tag": "book_section",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "kind",
        "type": "select",
        "value": "preface"
      },
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
