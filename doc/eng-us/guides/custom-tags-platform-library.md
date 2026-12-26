# Custom tags on Exponential Platform: the Platform library and the kernel library

Exponential Platform (DXP, Platform Legacy and Nexus, from 2.5 to v6) has its own custom tag library: the bundle
[`se7enxweb/exponential-platform-custom-tags-bundle`](https://github.com/se7enxweb/exponential-platform-custom-tags-bundle),
with its own definitions (library yaml), Twig templates, Online Editor configuration and XLIFF translations. The
kernel's library (`content.ini`, the legacy Online Editor and the admin4 editor) is described in the
[developer guide](custom-tags-developer.md).

Neither library reads the other's configuration at runtime. They share tag ids, attribute names, attribute types and
the root markup (`class="exp-tag exp-tag-<id>" data-exp-tag="<id>"`), so content converted from ezxmltext to
Platform rich text renders the same on both sides. Three commands keep them in step.

## The manifest: `exp:customtag:export`

```bash
./console exp:customtag:export --output=manifest.json
./console exp:customtag:export --output=share/customtags/manifest.json
./console exp:customtag:export --check=share/customtags/manifest.json
```

writes every library tag of the siteaccess as one JSON document (schema `exponential-custom-tags-manifest/1`):

| Key per tag | From `content.ini` |
| --- | --- |
| `id`, `label`, `description`, `family`, `since`, `icon` | the section name, `Label`, `Description`, `Family`, `Since`, `Icon` |
| `inline` | `IsInline[<tag>]` |
| `in_default_set` | `InDefaultSet` |
| `aliases`, `attribute_aliases` | `Aliases[]`, `AttributeAliases[]` |
| `attributes` | `CustomAttributes[]` with `AttributeType`, `AttributeRequired`, `AttributeDefault`, `AttributeMin`, `AttributeMax`, `AttributeOptions`, `AttributePattern`, `AttributeSchemes`, `AttributeLabel` |
| `contains`, `allowed_children` | `Contains`, `AllowedChildren[]` |
| `trusted`, `interactive`, `consent`, `schema_type`, `javascript`, `outputs` | `Trusted`, `Interactive`, `Consent`, `SchemaType`, `JavaScript[]`, `Outputs[]` |

`--labels` adds the translated labels of every language that has them: the custom tag catalogue
`share/translations-customtags/<locale>/translation.ts` first, `share/translations/<locale>/translation.ts` as its
fallback (context `content/customtags`; only finished translations; option labels from `AttributeOptionLabel[]`). The document has no timestamp: the same library always
gives the same bytes. `share/customtags/manifest.json` is the manifest of the library the kernel ships, without
labels (they are in the catalogues, and every language's would make it many megabytes); the kernel's
tests fail when it is out of date (`--check` says the same on the console).

## Drafts on the Platform side

In a Platform project, or in the bundle's own repository:

```bash
bin/console exponential:custom-tags:draft --manifest=manifest.json --output=var/custom-tags-drafts
```

proposes library yaml, a Twig template and XLIFF labels for every kernel tag the Platform library does not have yet.
The Platform library owns its definitions: a person reviews the drafts and moves them in. Trusted tags (raw HTML) are
never drafted; Platform rich text does not offer raw HTML.

## Parity: `exp:customtag:parity`

```bash
bin/console exponential:custom-tags:list --json > platform-library.json        # in the Platform project
./console exp:customtag:parity --against=platform-library.json                 # in Exponential
./console exp:customtag:parity --against=platform-library.json --exceptions=parity-exceptions.yaml
```

compares the two libraries with the rules the bundle's `exponential:custom-tags:parity` uses: the same tag ids and
aliases, the same inline flag, the same attribute names, compatible types (`text` and `textarea` count as the same),
the same options and required flags. Each tag is PASS, FAIL or SKIP (an exception with a reason); the exit code is 1
when any tag differs. The bundle's CI runs its side against `share/customtags/manifest.json` of this repository.

## How the types are stored on Platform

| Kernel type | Platform rich text type |
| --- | --- |
| `text`, `textarea`, `date`, `html` | string |
| `number`, `node`, `image` | number |
| `boolean` | boolean |
| `select`, `color` | choice |
| `url` | link (`eznode://N` becomes `ezlocation://N` when content is converted) |

The Platform library checks min, max, patterns, URL schemes, options, dates and nesting itself, as the kernel does.

## Releases

Every Platform line release comes out before the kernel release that brings this library (6.0.15), and none of them
requires that kernel version: Platform Legacy and Nexus keep a kernel constraint that already allows it, and the
Platform library works without it. When 6.0.15 is installed in a Platform Legacy or Nexus project, both libraries run
side by side: the kernel's in the Exponential administration, the Platform library in the Symfony administration.

## See also

- [Custom tags: the developer guide](custom-tags-developer.md)
- [Custom tag definition reference](../reference/custom-tag-definition.md)
- [The custom tag library](../features/6.0/custom-tag-library.md)
