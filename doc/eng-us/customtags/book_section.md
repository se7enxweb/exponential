# Book section (`book_section`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A front or back part of a book or long document, such as preface, appendix or colophon. Uses the DPUB-ARIA role of its kind (`doc-preface`, `doc-appendix` ...).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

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

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="book_section" custom:kind="preface" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="book_section" kind="preface" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="book_section" kind="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'book_section' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: preface, foreword, introduction, prologue, epilogue, afterword, conclusion, appendix, acknowledgments, dedication, colophon.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Book section**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `kind` | select | drop-down list: preface, foreword, introduction, prologue, epilogue, afterword, conclusion, appendix, acknowledgments, dedication, colophon (default preface) | no |
| `title` | text | text field (Title, at most 160 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/book_section-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-book-section exp-tag-book-section--kind-preface" data-exp-tag="book_section" role="doc-preface" aria-labelledby="exp-tag-book_section-1"><p class="exp-tag-book-section__title" id="exp-tag-book_section-1">Title</p><div class="exp-tag-book-section__body"><p>Text</p></div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-book-section exp-tag-book-section--kind-preface" data-exp-tag="book_section" role="doc-preface" aria-labelledby="exp-tag-book_section-1"><p class="exp-tag-book-section__title" id="exp-tag-book_section-1">Title</p><div class="exp-tag-book-section__body"><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-book-section exp-tag-book-section--kind-preface" data-exp-tag="book_section" role="doc-preface" aria-labelledby="exp-tag-book_section-1"><p class="exp-tag-book-section__title" id="exp-tag-book_section-1">Title</p><div class="exp-tag-book-section__body"><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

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
