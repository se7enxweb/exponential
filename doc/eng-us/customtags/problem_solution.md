# Problem and solution (`problem_solution`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A troubleshooting entry: the problem, its cause and the fix.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[problem_solution]
Label=Problem and solution
Description=A troubleshooting entry: the problem, its cause and the fix.
Family=layout
Since=6.0.15
Icon=troubleshoot
CustomAttributes[]
CustomAttributes[]=problem
CustomAttributes[]=cause
AttributeType[problem]=text
AttributeRequired[problem]=true
AttributeMax[problem]=200
AttributeLabel[problem]=Problem
AttributeType[cause]=text
AttributeMax[cause]=300
AttributeLabel[cause]=Cause
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=problem
SearchText[]=cause
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="problem_solution" custom:problem="Problem"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="problem_solution" problem="Problem"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="problem_solution" problem="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 210 characters -->
```

gives

> Custom tag 'problem_solution' at /section/paragraph[1]/custom[1]: The attribute 'problem' must be at most 200 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Problem and solution**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `problem` | text | text field (Problem, at most 200 characters) | yes |
| `cause` | text | text field (Cause, at most 300 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/problem_solution-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-problem-solution" data-exp-tag="problem_solution" aria-labelledby="exp-tag-problem_solution-1"><p class="exp-tag-problem-solution__title" id="exp-tag-problem_solution-1">Problem</p><div class="exp-tag-problem-solution__body"><p class="exp-tag-problem-solution__label"><strong>Solution:</strong></p><p>Text</p></div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-problem-solution" data-exp-tag="problem_solution" aria-labelledby="exp-tag-problem_solution-1"><p class="exp-tag-problem-solution__title" id="exp-tag-problem_solution-1">Problem</p><div class="exp-tag-problem-solution__body"><p class="exp-tag-problem-solution__label"><strong>Solution:</strong></p><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-problem-solution" data-exp-tag="problem_solution" aria-labelledby="exp-tag-problem_solution-1"><p class="exp-tag-problem-solution__title" id="exp-tag-problem_solution-1">Problem</p><div class="exp-tag-problem-solution__body"><p class="exp-tag-problem-solution__label"><strong>Solution:</strong></p><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "problem_solution",
    "tag": "problem_solution",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "problem",
        "type": "text",
        "value": "Problem"
      },
      {
        "name": "cause",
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
