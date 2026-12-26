# Translator's note (`translator_note`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A note from the translator about a word, a pun or a reference that does not carry over.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[translator_note]
Label=Translator's note
Description=A note from the translator about a word, a pun or a reference that does not carry over.
Family=layout
Since=6.0.15
Icon=translate-note
CustomAttributes[]
CustomAttributes[]=translator
AttributeType[translator]=text
AttributeMax[translator]=120
AttributeLabel[translator]=Translated by
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=translator
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="translator_note"><paragraph>The original plays on two meanings of the word.</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="translator_note"><paragraph>The original plays on two meanings of the word.</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="translator_note" translator="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'translator_note' at /section/paragraph[1]/custom[1]: The attribute 'translator' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Translator's note**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `translator` | text | text field (Translated by, at most 120 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/translator_note-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<aside class="exp-tag exp-tag-translator-note" data-exp-tag="translator_note" role="note" aria-labelledby="exp-tag-translator_note-1"><p class="exp-tag-translator-note__title" id="exp-tag-translator_note-1">Translator’s note</p><div class="exp-tag-translator-note__body"><p>The original plays on two meanings of the word.</p></div></aside>
```

**E-mail**

```html
<aside class="exp-tag exp-tag-translator-note" data-exp-tag="translator_note" role="note" aria-labelledby="exp-tag-translator_note-1"><p class="exp-tag-translator-note__title" id="exp-tag-translator_note-1">Translator’s note</p><div class="exp-tag-translator-note__body"><p>The original plays on two meanings of the word.</p></div></aside>
```

**Print and PDF**

```html
<aside class="exp-tag exp-tag-translator-note" data-exp-tag="translator_note" role="note" aria-labelledby="exp-tag-translator_note-1"><p class="exp-tag-translator-note__title" id="exp-tag-translator_note-1">Translator’s note</p><div class="exp-tag-translator-note__body"><p>The original plays on two meanings of the word.</p></div></aside>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "translator_note",
    "tag": "translator_note",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "translator",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "The original plays on two meanings of the word.",
    "children": []
  }
]
```
