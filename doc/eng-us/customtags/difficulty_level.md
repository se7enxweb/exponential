# Difficulty level (`difficulty_level`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Marks how hard a guide or exercise is: beginner, intermediate, advanced or expert.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[difficulty_level]
Label=Difficulty level
Description=Marks how hard a guide or exercise is: beginner, intermediate, advanced or expert.
Family=layout
Since=6.0.15
Icon=level
CustomAttributes[]
CustomAttributes[]=level
AttributeType[level]=select
AttributeDefault[level]=beginner
AttributeOptions[level]=beginner;intermediate;advanced;expert
AttributeLabel[level]=Level
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="difficulty_level" custom:level="beginner"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="difficulty_level" level="beginner"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="difficulty_level" level="purple">x</custom>
```

gives

> Custom tag 'difficulty_level' at /section/paragraph[1]/custom[1]: The attribute 'level' must be one of: beginner, intermediate, advanced, expert.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Difficulty level**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `level` | select | drop-down list: beginner, intermediate, advanced, expert (default beginner) | no |

The dialog shows these fields in this order; its screenshot (`images/difficulty_level-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-difficulty-level exp-tag-difficulty-level--level-beginner" data-exp-tag="difficulty_level">Beginner</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-difficulty-level exp-tag-difficulty-level--level-beginner" data-exp-tag="difficulty_level">Beginner</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-difficulty-level exp-tag-difficulty-level--level-beginner" data-exp-tag="difficulty_level">Beginner</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "difficulty_level",
    "tag": "difficulty_level",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "level",
        "type": "select",
        "value": "beginner"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
