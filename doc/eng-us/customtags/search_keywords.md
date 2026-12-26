# Search keywords (`search_keywords`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Extra words under which the search finds the page; they are not shown.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[search_keywords]
Label=Search keywords
Description=Extra words under which the search finds the page; they are not shown.
Family=layout
Since=6.0.15
Icon=search
CustomAttributes[]
CustomAttributes[]=keywords
AttributeType[keywords]=text
AttributeRequired[keywords]=true
AttributeDefault[keywords]=keyword
AttributeMax[keywords]=500
AttributeLabel[keywords]=Keywords
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=keywords
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="search_keywords" custom:keywords="keyword"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="search_keywords" keywords="keyword"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="search_keywords" keywords="xxxxxxxxxxxx...">x</custom>  <!-- 510 characters -->
```

gives

> Custom tag 'search_keywords' at /section/paragraph[1]/custom[1]: The attribute 'keywords' must be at most 500 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Search keywords**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `keywords` | text | text field (Keywords, at most 500 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/search_keywords-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-search-keywords" data-exp-tag="search_keywords" hidden></span>
 B</p>
```

**E-mail**

```html
<p>A 

 B</p>
```

**Print and PDF**

```html
<p>A 

 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "search_keywords",
    "tag": "search_keywords",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "keywords",
        "type": "text",
        "value": "keyword"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
