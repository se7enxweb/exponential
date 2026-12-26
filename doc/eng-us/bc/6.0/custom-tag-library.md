# Upgrading to 6.0.15: the custom tag library

Exponential 6.0.15 adds a custom tag library to rich text (XML block) fields: custom tags whose `content.ini` section
has a `Label` get typed and validated attributes, nesting rules, a template per output, schema.org data and search
text. The feature is described on [The custom tag library](../../features/6.0/custom-tag-library.md); this page lists
what an upgrade changes.

## In short

- **Stored content is not touched.** No XML is rewritten, by the upgrade or later. Every custom tag already in
  content renders as before.
- **The existing tags render byte for byte as before**: `factbox`, `quote`, `strike`, `sub`, `sup` and the online
  editor's `underline` and `pagebreak` are not library tags (their sections have no `Label`), and the kernel's tests
  compare their output with the output of 6.0.14.
- **A site's own custom tags are unchanged** as long as their sections have no `Label` key. A section that gets one
  becomes a library tag (see "Making an existing tag a library tag").
- **Three new tags** are added to `AvailableCustomTags[]`: `collapsible_section`, `callout` and `video_player`.
  `collapsible_section` and `callout` are in the default set (offered to editors), `video_player` too. A site that
  does not want them sets `DisabledLibraryTags[]` or `LibraryTagSet=none`; content that uses them still renders.
- **The cjw Jumper tag `Ausklappbarer_Textabschnitt`** renders through `collapsible_section` (an alias) on sites that
  do not define it themselves. A site with the Jumper extension active keeps its own tag.
- **A new cache** below `var/cache/customtags/` (cache item `customtags`, cleared with the INI cache).
- **A new module** `customtag` with the functions `use` and `trusted` (limitations Tag, Section and Subtree). Nothing needs them unless a
  site sets `LibraryRolePolicy=enabled` or uses a tag with `Trusted=true`.
- **REST and GraphQL**: `RichText` has a new field `customTags`; the OpenAPI documents and their schema hashes
  change accordingly (a generated client should be generated again to see the field; old clients keep working).
- **New input checks** apply only to new or changed library tags: a typed value that does not fit, a required value
  missing, a nesting rule broken, a tag not offered here, or a trusted tag stored without the permission is reported
  when the content is stored, with the tag's position. A library tag the text already holds is kept unchanged when
  it is saved again, with all its attributes, whoever saves it.
- **Is there a break?** No. Every API of 6.0.14 keeps its signature, its return values and its behavior for tags
  without a `Label`; the table below lists each one.

## Backward compatibility, point by point

| API point | Status | What 6.0.15 does |
| --- | --- | --- |
| Stored XML (`<custom name="…" custom:…>`, `align`, `class`, namespace) | unchanged | Never rewritten, read or saved. |
| `content.ini [CustomTagSettings] AvailableCustomTags[]`, `IsInline[]` | unchanged | Same meaning; three tags added to the kernel list. |
| `content.ini [<tag>] CustomAttributes[]`, `CustomAttributesDefaults[]` | unchanged | Same meaning; read by library tags too. |
| `content.ini [<tag>]` new keys (`Label`, `AttributeType[]` …) | extended | Only a section with `Label` is a library tag. |
| `eZXMLSchema::Schema['custom']['customAttributes']` (public property) | unchanged | Always a full array of every listed tag, at any number of tags (tested with 45,000: `isset()`, `foreach`, `count()` give what the 6.0.14 loop gave). Beyond 1,000 tags the array comes from a compiled cache. |
| `eZXMLSchema::customAttributes()`, `isInline()`, `check()` | unchanged | Same results. |
| `eZXMLInputParser` and its subclasses (`eZSimplifiedXMLInputParser`, `eZOEInputParser`) | extended | Tags without `Label`: the same output and messages as 6.0.14, including the refusal of undeclared attributes and unknown tags (compared on fixtures and on real stored content: 0 differences). Library tags: new checks and messages for new or changed tags. New public properties and methods (`setStoredCustomTagText()`, `CustomTagClassAttribute`, `CustomTagContext` …) are additions. |
| Saved attribute values of library tags | extended | A new or changed value is stored in its canonical form (`true`/`false`, plain decimals, `YYYY-MM-DD`); every older form is still read. |
| Object relations | extended | `node` and `image` attributes of library tags add embed relations, as embedded objects do. |
| `eZXHTMLXMLOutput` and the template variables of `ezxmltags/<tag>.tpl` | extended | Every variable of 6.0.14 is still set the same way (each attribute by name, unescaped; `$content`, `$align`); `$customtag` is new and set only for library tags. Tags without `Label` render byte for byte as before. |
| `ezxmltags/<tag>.tpl` overrides of sites | unchanged | Still win over the kernel template. |
| REST / GraphQL `RichText` | extended | A new field `customTags`; the HTML is the same. |
| Online editor (ezoe) dialog and TinyMCE plugin | extended | Typed fields for library tags; tag names are HTML-escaped and values outside a strict pattern never reach a style. |
| Roles | extended | New module `customtag`; nothing needs it unless a site switches `LibraryRolePolicy=enabled` or uses a `Trusted=true` tag. |
| Caches | extended | New cache below `var/cache/customtags/`, cleared with the INI cache. |
| Console | extended | New commands `exp:customtag:create`, `exp:customtag:scan` and `exp:customtag:strings`. |
| Translations | extended | The strings of library tags, and the texts their templates write (context `design/standard/content/datatype/customtag`), have their own catalogue, `share/translations-customtags/<locale>/translation.ts`; the administration's catalogues are unchanged. A translation in context `content/customtags` of a regular catalogue is still used when the tag catalogue lacks it. |

One thing renders where it rendered nothing before: the Jumper extension's German tags on a site that does not
define them now render through `collapsible_section`. A site that defines them keeps its own output.

## Settings

New keys in `settings/content.ini`, section `[CustomTagSettings]`:

| Key | Default | Meaning |
| --- | --- | --- |
| `LibraryTagSet` | `default` | `default` (tags with `InDefaultSet=true`), `all` or `none`. |
| `EnabledLibraryTags[]`, `DisabledLibraryTags[]` | empty | Add tags to or remove them from the set. |
| `ClassAttributeLibraryTags[<class>/<attribute>]` | empty | `a;b`: only these library tags in that field. |
| `LibraryRolePolicy` | `disabled` | `enabled`: editors need `customtag/use` for library tags. |
| `OutputContext` | `web` | `email` in a newsletter siteaccess, `feed` where feeds render rich text. |
| `SafeUrlSchemes[]` | `https`, `http`, `mailto`, `tel` | The URL schemes a url attribute accepts. |
| `ColorTokens[]` | `accent`, `neutral`, `info`, `success`, `warning`, `danger` | The values of a color attribute. |
| `SharedStyleSheets[]` | `customtags.css` | Linked with any library tag on the web. |
| `AssetPackLevel` | `2` | The ezjscore packer level of tag scripts and style sheets. |
| `ConsentHandlers[]` | `video=expCustomTagConsentVideo` | The consent facade kinds. |
| `ConsentFrameHosts[]` | `www.youtube-nocookie.com`, `player.vimeo.com` | The only hosts a facade loads a frame from. |
| `AttributeTypeHandlers[]` | empty | Attribute types added by extensions. |

The keys of a tag section are listed in the [developer guide](../../guides/custom-tags-developer.md).

## The editors' custom tag catalog

**Custom tag** in the Online Editor (TinyMCE 3, TinyMCE 8, exp_oe_tiptap) opens the
[custom tag catalog](../../features/6.0/custom-tag-editors.md) instead of the classic dialog, and `/` at the start of
an empty paragraph opens it too. The markup it writes, and so the stored XML, is the same. A site that wants the classic
dialog back sets `ezoe.ini [EditorSettings] CustomTagCatalog=disabled`; `CustomTagSlashInsert=disabled` keeps the
catalog without slash insert. Editors need no new policy: the catalog's ezjscore calls (`expcustomtag::*`) check that
the user is signed in and may edit content.

## Making an existing tag a library tag

Adding `Label=` to a site's own tag section switches it to the library:

- its template gets `$customtag` next to the variables it always had (each stored attribute by its name, unescaped),
  so the template keeps working; move it to `$customtag.attr` for escaped, validated values;
- attributes without an `AttributeType[]` are `text`;
- the editor reports values that do not fit their types when a new or changed tag is stored; tags already in
  content are kept as they are when it is saved again;
- `align` and `class` stay attributes of the element and are never typed;
- before switching, list what the content really holds with `./console exp:customtag:scan --siteaccess=<site>`:
  every attribute with sample values and a guessed type, so the `AttributeType[]` lines fit the content;
- the tag is offered to editors only if it is in the set (`InDefaultSet=true`, `EnabledLibraryTags[]` or
  `LibraryTagSet=all`); stored content renders either way.

## Performance

Nothing changes for a site with a handful of tags. A site that lists more than 1,000 custom tags gets the rich text
schema's attribute list from a compiled cache file (about 2 to 3 ms per request with OPcache at 45,000 tags). A library of tens of thousands of tags needs OPcache
with room for the INI cache, and a `memory_limit` of 1 GB for the request that parses `content.ini` after a change;
the measurements are on the [feature page](../../features/6.0/custom-tag-library.md#performance).

## Checking an upgrade

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php vendor/bin/phpunit -c phpunit.xml tests/tests/kernel/classes/customtags
```

Open a page with a fact box or a quote and compare it with the page before the upgrade: the HTML is the same.
`./console exp:customtag:scan --siteaccess=<site> --unknown` lists tags in content the site does not define.
