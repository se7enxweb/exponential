# Language notice (`language_notice`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Says that a text is only available in one language, was machine-translated or may be outdated as a translation.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[language_notice]
Label=Language notice
Description=Says that a text is only available in one language, was machine-translated or may be outdated as a translation.
Family=layout
Since=6.0.15
Icon=translate
CustomAttributes[]
CustomAttributes[]=kind
CustomAttributes[]=url
AttributeType[kind]=select
AttributeDefault[kind]=machine_translated
AttributeOptions[kind]=only_language;machine_translated;outdated_translation
AttributeLabel[kind]=Kind
AttributeType[url]=text
AttributeLabel[url]=Address of the original
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="language_notice" custom:kind="machine_translated"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="language_notice" kind="machine_translated"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="language_notice" kind="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'language_notice' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: only_language, machine_translated, outdated_translation.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Language notice**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `kind` | select | drop-down list: only_language, machine_translated, outdated_translation (default machine_translated) | no |
| `url` | text | text field (Address of the original) | no |

The dialog shows these fields in this order; its screenshot (`images/language_notice-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<aside class="exp-tag exp-tag-language-notice exp-tag-language-notice--kind-machine_translated" data-exp-tag="language_notice" role="note"><p class="exp-tag-language-notice__text">This text was translated by machine.</p><div class="exp-tag-language-notice__body"><p>Text</p></div></aside>
```

**E-mail**

```html
<aside class="exp-tag exp-tag-language-notice exp-tag-language-notice--kind-machine_translated" data-exp-tag="language_notice" role="note"><p class="exp-tag-language-notice__text">This text was translated by machine.</p><div class="exp-tag-language-notice__body"><p>Text</p></div></aside>
```

**Print and PDF**

```html
<aside class="exp-tag exp-tag-language-notice exp-tag-language-notice--kind-machine_translated" data-exp-tag="language_notice" role="note"><p class="exp-tag-language-notice__text">This text was translated by machine.</p><div class="exp-tag-language-notice__body"><p>Text</p></div></aside>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "language_notice",
    "tag": "language_notice",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "kind",
        "type": "select",
        "value": "machine_translated"
      },
      {
        "name": "url",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
