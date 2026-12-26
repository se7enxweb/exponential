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
- **A new module** `customtag` with the functions `use` and `trusted` (limitation: Tag). Nothing needs them unless a
  site sets `LibraryRolePolicy=enabled` or uses a tag with `Trusted=true`.
- **REST and GraphQL**: `RichText` has a new field `customTags`; the OpenAPI documents and their schema hashes
  change accordingly (a generated client should be generated again to see the field; old clients keep working).
- **New input checks** apply only to library tags: a typed value that does not fit, a required value missing, a
  nesting rule broken, or a trusted tag stored without the permission is reported when the content is stored.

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

The keys of a tag section are listed in the [developer guide](../../guides/custom-tags-developer.md).

## Making an existing tag a library tag

Adding `Label=` to a site's own tag section switches it to the library:

- its template gets `$customtag` next to the variables it always had (each stored attribute by its name, unescaped),
  so the template keeps working; move it to `$customtag.attr` for escaped, validated values;
- attributes without an `AttributeType[]` are `text`;
- the editor reports values that do not fit their types when content is stored;
- the tag is offered to editors only if it is in the set (`InDefaultSet=true`, `EnabledLibraryTags[]` or
  `LibraryTagSet=all`); stored content renders either way.

## Performance

Nothing changes for a site with a handful of tags. A site that lists more than 1,000 custom tags gets a rich text
schema that reads a tag's attributes only when the tag is used. A library of tens of thousands of tags needs OPcache
with room for the INI cache, and a `memory_limit` of 1 GB for the request that parses `content.ini` after a change;
the measurements are on the [feature page](../../features/6.0/custom-tag-library.md#performance).

## Checking an upgrade

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php vendor/bin/phpunit -c phpunit.xml tests/tests/kernel/classes/customtags
```

Open a page with a fact box or a quote and compare it with the page before the upgrade: the HTML is the same.
