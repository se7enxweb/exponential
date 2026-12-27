# Table of contents (`table_of_contents`)

A block custom tag of the family layout, in the default set since 6.0.15. A list of the headings of the text, made on the server, with links to each. The list is made on the server from the headings of the text the tag stands in (data provider `expCustomTagHeadings`), down to `depth`, and links to the anchor the output gives each heading. It needs no JavaScript and is the same in every output. Headings inside the tag are left out. A text without headings shows the tag's own content instead, and with no content either the tag prints nothing. A `nav` landmark named "Contents"; the list is an ordered list of links.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[table_of_contents]
Label=Table of contents
Description=A list of the headings of the text, made on the server, with links to each.
Family=layout
Since=6.0.15
Icon=list-nested
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=depth
AttributeType[title]=text
AttributeMax[title]=80
AttributeLabel[title]=Title
AttributeType[depth]=select
AttributeDefault[depth]=three
AttributeOptions[depth]=two;three;four
AttributeLabel[depth]=Deepest heading level
Contains=block
DataProvider=expCustomTagHeadings
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="table_of_contents" custom:depth="three"></custom></paragraph><section><header>Install</header><paragraph>Get the package.</paragraph><section><header>Requirements</header><paragraph>PHP and a database.</paragraph></section></section><section><header>Configure</header><paragraph>Choose the settings.</paragraph></section>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph><custom name="table_of_contents" depth="three"></custom></paragraph><section><header>Install</header><paragraph>Get the package.</paragraph><section><header>Requirements</header><paragraph>PHP and a database.</paragraph></section></section><section><header>Configure</header><paragraph>Choose the settings.</paragraph></section>
```

An invalid value is refused; for example

```xml
<custom name="table_of_contents" depth="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'table_of_contents' at /section/paragraph[1]/custom[1]: The attribute 'depth' must be one of: two, three, four.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Table of contents**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 80 characters) | no |
| `depth` | select | drop-down list: two, three, four (default three) | no |

- `title`: Default: "Contents".
- `depth`: `two` lists the top headings, `three` adds the level below them, `four` one more.

The dialog shows these fields in this order; its screenshot (`images/table_of_contents-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<nav class="exp-tag exp-tag-table-of-contents exp-tag-table-of-contents--depth-three" data-exp-tag="table_of_contents" aria-labelledby="exp-tag-table_of_contents-1"><p class="exp-tag-table-of-contents__title" id="exp-tag-table_of_contents-1">Contents</p><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc1">Install</a><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-2"><a href="#eztoc1_1">Requirements</a></li></ol></li><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc2">Configure</a></li></ol></nav><a name="eztoc1" id="eztoc1"></a><h2>Install</h2><p>Get the package.</p><a name="eztoc1_1" id="eztoc1_1"></a><h3>Requirements</h3><p>PHP and a database.</p><a name="eztoc2" id="eztoc2"></a><h2>Configure</h2><p>Choose the settings.</p>
```

**E-mail**

```html
<nav class="exp-tag exp-tag-table-of-contents exp-tag-table-of-contents--depth-three" data-exp-tag="table_of_contents" aria-labelledby="exp-tag-table_of_contents-1"><p class="exp-tag-table-of-contents__title" id="exp-tag-table_of_contents-1">Contents</p><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc1">Install</a><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-2"><a href="#eztoc1_1">Requirements</a></li></ol></li><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc2">Configure</a></li></ol></nav><a name="eztoc1" id="eztoc1"></a><h2>Install</h2><p>Get the package.</p><a name="eztoc1_1" id="eztoc1_1"></a><h3>Requirements</h3><p>PHP and a database.</p><a name="eztoc2" id="eztoc2"></a><h2>Configure</h2><p>Choose the settings.</p>
```

**Print and PDF**

```html
<nav class="exp-tag exp-tag-table-of-contents exp-tag-table-of-contents--depth-three" data-exp-tag="table_of_contents" aria-labelledby="exp-tag-table_of_contents-1"><p class="exp-tag-table-of-contents__title" id="exp-tag-table_of_contents-1">Contents</p><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc1">Install</a><ol class="exp-tag-table-of-contents__list"><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-2"><a href="#eztoc1_1">Requirements</a></li></ol></li><li class="exp-tag-table-of-contents__item exp-tag-table-of-contents__item--level-1"><a href="#eztoc2">Configure</a></li></ol></nav><a name="eztoc1" id="eztoc1"></a><h2>Install</h2><p>Get the package.</p><a name="eztoc1_1" id="eztoc1_1"></a><h3>Requirements</h3><p>PHP and a database.</p><a name="eztoc2" id="eztoc2"></a><h2>Configure</h2><p>Choose the settings.</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "table_of_contents",
    "tag": "table_of_contents",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": null
      },
      {
        "name": "depth",
        "type": "select",
        "value": "three"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
