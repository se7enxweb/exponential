# Citation (`citation`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A short in-text reference, such as [1] or (Smith 2020), that links to an entry of the reference list.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[citation]
Label=Citation
Description=A short in-text reference, such as [1] or (Smith 2020), that links to an entry of the reference list.
Family=layout
Since=6.0.15
Icon=quote
CustomAttributes[]
CustomAttributes[]=key
AttributeType[key]=text
AttributeRequired[key]=true
AttributeDefault[key]=source
AttributeMax[key]=40
AttributeValidation[key]=^[a-z0-9][a-z0-9_-]{0,39}$
AttributeLabel[key]=Key
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>As shown <custom name="citation" custom:key="smith2020">[1]</custom>.</paragraph><paragraph><custom name="reference_list"><paragraph><custom name="reference_item" custom:key="smith2020">Smith, J. (2020). A book.</custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>As shown <custom name="citation" key="smith2020">[1]</custom>.</paragraph><paragraph><custom name="reference_list"><paragraph><custom name="reference_item" key="smith2020">Smith, J. (2020). A book.</custom></paragraph></custom></paragraph>
```

An invalid value is refused; for example

```xml
<custom name="citation" key="xxxxxxxxxxxx...">x</custom>  <!-- 50 characters -->
```

gives

> Custom tag 'citation' at /section/paragraph[1]/custom[1]: The attribute 'key' must be at most 40 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Citation**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `key` | text | text field (Key, at most 40 characters) | yes |

- `key`: The key of the reference item.

The dialog shows these fields in this order; its screenshot (`images/citation-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>As shown 
<a class="exp-tag exp-tag-citation" data-exp-tag="citation" href="#ref-smith2020" role="doc-biblioref">[1]</a>
.</p>
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-2"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-2">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**E-mail**

```html
<p>As shown 
<a class="exp-tag exp-tag-citation" data-exp-tag="citation" href="#ref-smith2020" role="doc-biblioref">[1]</a>
.</p>
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-2"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-2">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**Print and PDF**

```html
<p>As shown 
<a class="exp-tag exp-tag-citation" data-exp-tag="citation" href="#ref-smith2020" role="doc-biblioref">[1]</a>
.</p>
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-2"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-2">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "citation",
    "tag": "citation",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "key",
        "type": "text",
        "value": "smith2020"
      }
    ],
    "errors": [],
    "text": "[1]",
    "children": []
  },
  {
    "name": "reference_list",
    "tag": "reference_list",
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
    "text": "Smith, J. (2020). A book.",
    "children": [
      {
        "name": "reference_item",
        "tag": "reference_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "key",
            "type": "text",
            "value": "smith2020"
          },
          {
            "name": "url",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "Smith, J. (2020). A book.",
        "children": []
      }
    ]
  }
]
```
