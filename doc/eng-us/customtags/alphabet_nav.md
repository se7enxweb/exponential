# Alphabet navigation (`alphabet_nav`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A row of letters that jump to the entries of a glossary or index starting with that letter. The module `customtags/alphabet_nav.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[alphabet_nav]
Label=Alphabet navigation
Description=A row of letters that jump to the entries of a glossary or index starting with that letter.
Family=layout
Since=6.0.15
Icon=alphabet
CustomAttributes[]
CustomAttributes[]=letters
AttributeType[letters]=text
AttributeDefault[letters]=ABCDEFGHIJKLMNOPQRSTUVWXYZ
AttributeMax[letters]=60
AttributeLabel[letters]=Letters
Contains=none
Interactive=true
JavaScript[]
JavaScript[]=customtags/alphabet_nav.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="alphabet_nav" custom:letters="ABCDEFGHIJKLMNOPQRSTUVWXYZ"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="alphabet_nav" letters="ABCDEFGHIJKLMNOPQRSTUVWXYZ"></custom>
```

An invalid value is refused; for example

```xml
<custom name="alphabet_nav" letters="xxxxxxxxxxxx..."></custom>  <!-- 70 characters -->
```

gives

> Custom tag 'alphabet_nav' at /section/paragraph[1]/custom[1]: The attribute 'letters' must be at most 60 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Alphabet navigation**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `letters` | text | text field (Letters, at most 60 characters) | no |

- `letters`: The alphabet to show, such as ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÜ.

The dialog shows these fields in this order; its screenshot (`images/alphabet_nav-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<nav class="exp-tag exp-tag-alphabet-nav" data-exp-tag="alphabet_nav" aria-label="Alphabet" data-exp-letters="ABCDEFGHIJKLMNOPQRSTUVWXYZ" hidden><ul class="exp-tag-alphabet-nav__list"></ul></nav>
```

**E-mail**

```html
(empty)
```

**Print and PDF**

```html
(empty)
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "alphabet_nav",
    "tag": "alphabet_nav",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "letters",
        "type": "text",
        "value": "ABCDEFGHIJKLMNOPQRSTUVWXYZ"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
