# Output visibility (`output_visibility`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Shows a passage only on the web, only in e-mail or only in print, or hides it in one of them. The web page hides print-only text on screen and screen-only text in the browser's print.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[output_visibility]
Label=Output visibility
Description=Shows a passage only on the web, only in e-mail or only in print, or hides it in one of them.
Family=layout
Since=6.0.15
Icon=eye
CustomAttributes[]
CustomAttributes[]=show
AttributeType[show]=select
AttributeDefault[show]=not_print
AttributeOptions[show]=not_print;web_only;email_only;print_only;not_email
AttributeLabel[show]=Show
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="output_visibility" custom:show="not_print"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="output_visibility" show="not_print"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="output_visibility" show="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'output_visibility' at /section/paragraph[1]/custom[1]: The attribute 'show' must be one of: not_print, web_only, email_only, print_only, not_email.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Output visibility**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `show` | select | drop-down list: not_print, web_only, email_only, print_only, not_email (default not_print) | no |

The dialog shows these fields in this order; its screenshot (`images/output_visibility-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-output-visibility exp-tag-output-visibility--show-not_print" data-exp-tag="output_visibility"><p>Text</p></div>
```

**E-mail**

```html
<div><p>Text</p></div>
```

**Print and PDF**

```html
(empty)
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "output_visibility",
    "tag": "output_visibility",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "show",
        "type": "select",
        "value": "not_print"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
