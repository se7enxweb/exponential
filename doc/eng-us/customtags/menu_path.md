# Menu path (`menu_path`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A path through menus or tabs of a program, such as Setup > Custom tags. Separate the parts with ">"; each part is shown as a program label.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[menu_path]
Label=Menu path
Description=A path through menus or tabs of a program, such as Setup > Custom tags.
Family=layout
Since=6.0.15
Icon=list
CustomAttributes[]
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="menu_path">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="menu_path">Text</custom> B</paragraph>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="menu_path" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Menu path**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-menu-path" data-exp-tag="menu_path">Text</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-menu-path" data-exp-tag="menu_path">Text</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-menu-path" data-exp-tag="menu_path">Text</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "menu_path",
    "tag": "menu_path",
    "library": true,
    "inline": true,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
