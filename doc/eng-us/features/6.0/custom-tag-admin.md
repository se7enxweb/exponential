# Setup > Custom tags: the catalog, live previews, switching, usage and presets

Since 6.0.15. Setup > Custom tags (`customtag/catalog`) is the administration of the
[custom tag library](custom-tag-library.md). You browse every library tag by family, preview it in the design of a
siteaccess in light and dark mode, switch it on or off for a siteaccess, a class attribute or a role, see which tags
the content uses, and manage presets. Every change goes into `content.ini` through the INI editor: the page writes
the same settings you would write by hand.

The page is in the Setup menu, in the group "System" after Cache and Image aliases. Its policy is `customtag/manage`.

## The catalog

`customtag/catalog` lists the library tags of the chosen settings, 100 per page:

- **Settings of**: settings/override (every siteaccess) or one siteaccess. The state column shows whether editors of
  that siteaccess are offered the tag for new content. The first siteaccess that is not an admin siteaccess is
  chosen when you open the page.
- **Families**: one tab per family (layout and text, media, data and content, commerce and marketing, and any
  family an extension adds), with its count.
- **Search**: every word must be in the id, the label, the description or an alias of the tag.
- **State**: switched on, switched off, in the default set, used in content, not used. "Used" needs a usage scan.

Each row has a button that switches the tag on or off for the chosen settings. A tag that is not a library tag
(a tag whose section has no `Label`) is not listed and never switched here; it is offered as before.

The filters are view parameters, as on every admin page: `customtag/catalog/(family)/media/(state)/off/(scope)/siteaccess:site`.

### Choices for the site

Under the list you choose for the same settings:

- `LibraryTagSet`: the curated default set (`default`), every library tag (`all`) or no library tag (`none`).
- `LibraryRolePolicy`: when it is on, editors are offered only the library tags their roles grant with
  `customtag/use` (limited by the `Tag` limitation).

## One tag

`customtag/tag/<tag>` shows the definition of the tag (family, version, placement, what it may contain, outputs,
aliases, consent facade, schema.org type, trusted) and its attributes with their types and defaults.

### Live preview

The preview renders a sample text with the tag through the templates and style sheets of a siteaccess's design, as
`content/versionview` previews a version, in two frames: light and dark (`data-theme="dark"` on the frame's page, which
the shared tag style sheet `customtags.css` and admin4's tokens follow). The form holds a field per attribute (a select
for `select` and `boolean`, a number field, a date field, a text field) and the text inside the tag. A moment after
each change both frames show the new values. A value the attribute refuses is replaced by a valid sample, and the
frame names the attribute and the reason. Nothing is stored.

The samples are the tag's `AttributeExample[]` values, else its defaults, else a value of the type; an optional address,
node or image without an example stays empty. Node 2, the content root, stands for a sample picture or file, `www.example.org` addresses
of the data tags for sample rows, and a list that finds no content on the site shows three sample items. No sample is
read from another server. The preview of the online editor uses the same samples for required attributes that have no
value yet.

Without JavaScript the button "Show the preview" sends the form to the light frame. The frame's own address is
`customtag/preview/<tag>/(siteaccess)/<siteaccess>/(theme)/dark`; it accepts the fields `Attributes[<name>]` and
`Text` by POST.

### Switching on and off

- **For the chosen settings**: switching on takes the tag off `DisabledLibraryTags[]`, or adds it to
  `EnabledLibraryTags[]` when the mode alone does not offer it (a tag outside the default set). Switching off does
  the opposite. The page writes the fewest entries. With `LibraryTagSet=none` no tag can be switched on alone; choose
  the default set or every tag first.
- **For a class attribute**: choose `<class>/<attribute>` from the rich text attributes of the classes. "Do not offer
  here" writes `ClassAttributeLibraryTags[<class>/<attribute>]` with the other tags the site offers (an attribute
  without a list is offered every tag). "Allow here" adds the tag to an existing list.
- **For a role**: roles are stored in the database, not in `content.ini`. The page lists every role whose policies
  grant `customtag/use` (or every function of the module, or every module), shows whether its `Tag` limitation
  includes this tag, and links to the role. Assign or change the policy in Roles and policies; switch
  `LibraryRolePolicy` on under the catalog.

Stored content is never touched. A tag that is switched off still renders and stays editable where it is used.

## Writing settings: the INI editor and "Verify it's you"

Every change is written with `expIniEditor` (the editor of `./console exp:ini`) into
`settings/siteaccess/<siteaccess>/content.ini.append.php` or `settings/override/content.ini.append.php`:
line by line (only the touched lines change), with a backup in `var/backup/ini/`, atomically, keeping owner and
mode. The message after the change shows the lines written. The INI cache is cleared and the compiled tag cache is
rebuilt on the next request (its signature contains the times of the settings files).

Before anything is written the page asks [Verify it's you](../../guides/verify-its-you.md) (the group `system`),
unless you confirmed it in the last minutes. Browsing, previews and the usage scan never ask.
With `site.ini [ConfigurationSettings] ManagedByDeployment=enabled` nothing is written and the message says why.

## Usage report

`customtag/usage` shows the last scan of the content:

- uses and objects per tag, with links to the first 20 objects from the tag's page;
- **unknown tags**: names `content.ini` does not define. They render as plain text: an extension that was removed,
  or a name that changed. Add an alias (`Aliases[]` in the tag's section) or the definition;
- **aliases**: old names that render through a library tag (for example the cjw Jumper ids);
- **used but switched off**: library tags in content that editors are no longer offered.

"Scan now" reads the current version of every rich text (`ezxmltext`) attribute, in batches of 500, and keeps the
report in the cache directory (`customtags-usage.json`). The same scan on the command line:

```
./console exp:customtag:scan --usage             # the usage report as a table
./console exp:customtag:scan --usage --json      # the usage report as JSON (schema exp-customtag-usage/1)
./console exp:customtag:scan --save              # also keep it for the admin page
./console exp:customtag:scan --fail-on-unknown   # exit 1 when an unknown tag is used (a check after an upgrade)
```

The scan is read only. It uses the settings of the siteaccess it runs for (`--siteaccess=<name>`). Without `--usage`,
`--save` or `--fail-on-unknown` the command lists the attributes and sample values of each tag instead, see
[the developer guide](../../guides/custom-tags-developer.md#finding-what-content-uses).

## Presets

A preset is a named set of attribute values of one library tag, such as a warning callout or a student testimonial.
Under the decision "one tag, one purpose" a variant is a preset, never a new tag. A preset is one section of
`content.ini`:

```ini
[CustomTagPreset_warning_callout]
Tag=callout
Label=Warning
Description=A callout for things that can go wrong.
AttributeValues[]
AttributeValues[variant]=warning
```

`customtag/presets` lists the presets of the chosen settings, with what is wrong with each one (an unknown tag, a
tag that is not a library tag, an unknown attribute, a value its attribute refuses), and adds, replaces or removes
them through the INI editor. Values are typed as `name=value`, one per line, and are checked against the tag's
attributes. Editors offer the presets of a tag next to the tag; the stored text keeps the tag and its values, never
the preset's id, so removing a preset changes no text. In PHP, `expCustomTagPresets::forTag( $tag )` returns the
usable presets of a tag.

## Policies

| Policy | What it allows |
|---|---|
| `customtag/manage` | Setup > Custom tags: the catalog, previews, switching, the usage report and presets |
| `customtag/use` (limitation `Tag`) | with `LibraryRolePolicy=enabled`: the library tags an editor is offered |
| `customtag/trusted` (limitation `Tag`) | storing a trusted tag (raw HTML) |

Only the Administrator role has them in a new installation.

## For developers

- Logic without a database: `expCustomTagAdmin` (rows, filters, `switchLists()`, `classAttributeList()`,
  `applyChange()`, sample values and XML of the preview), `expCustomTagPresets`, `expCustomTagUsage`. Tests:
  `tests/tests/kernel/classes/customtags/expCustomTagAdminTest.php`.
- Views: `kernel/customtag/` (catalog, tag, preview, usage, presets), code in
  `kernel/private/classes/views/customtag/`.
- Templates: `design/admin4/templates/customtag/` and the same files in `design/admin/templates/customtag/`; the
  preview page is `design/standard/templates/customtag/preview.tpl` with `stylesheets/customtags-preview.css`.
  Styles only from the shared components and `stylesheets/modules/setup.css` (`.a4-setup-customtag-*`), no inline
  CSS; the preview script is `javascript/page/customtag_preview.js` (vanilla JavaScript).

## See also

- [The custom tag library](custom-tag-library.md)
- [Custom tag definition reference](../../reference/custom-tag-definition.md)
- [Custom tags for developers](../../guides/custom-tags-developer.md)
