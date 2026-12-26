# Command-line command (`cli_command`)

Documents one command of a command-line tool: what to type, its options and what each does.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `terminal` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=cli_command` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `command` | Command | text | required; –200 |
| `synopsis` | Usage | text | –300 |
| `data` | Options: option=description | textarea | –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="cli_command" custom:command="exp:customtag:export" custom:synopsis="./console exp:customtag:export --labels" custom:data="--labels=Writes the labels of every language;--family=Writes the tags of one family only"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/cli_command.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
