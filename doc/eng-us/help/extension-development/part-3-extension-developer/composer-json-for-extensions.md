---
title: composer.json for an extension
audience: developer, app-creator
category: extension-development
order: 60
summary: The composer.json that installs an extension into extension/<name>: package type, installer, extension name, PHP and kernel requirements, license, authors, with two real examples.
keywords: composer.json, composer, packagist, exponential-extension, ezpublish-legacy-extension, exponential-extension-name, ezpublish-legacy-extension-name, installer, require, php version, license, authors, support, package name
type: help
---
# composer.json for an extension

Part 3, chapter 6. With a `composer.json`, your extension can be installed with `composer require` and published on
Packagist. This chapter explains the fields that matter for an extension, using two real files.

## A modern example

`se7enxweb/expqueue`'s `composer.json` (shortened):

```json
{
    "name": "se7enxweb/expqueue",
    "description": "The Exponential job queue: a generic, database-backed job queue ...",
    "type": "exponential-extension",
    "homepage": "https://github.com/se7enxweb/expqueue",
    "license": "GPL-2.0-or-later",
    "authors": [
        { "name": "7x", "homepage": "https://se7enx.com", "role": "Author" }
    ],
    "support": {
        "issues": "https://github.com/se7enxweb/expqueue/issues",
        "source": "https://github.com/se7enxweb/expqueue"
    },
    "require": {
        "php": ">=8.0",
        "ext-json": "*",
        "ext-mbstring": "*",
        "se7enxweb/exponential": "^6.0.14",
        "se7enxweb/exponential-legacy-installer": "^2.2.6"
    },
    "extra": {
        "exponential-extension-name": "expqueue"
    }
}
```

## The fields

| Field | What to write | Why |
|---|---|---|
| `name` | `<vendor>/<package>`, lower case | the Packagist name; usually the repository name |
| `type` | `exponential-extension` | tells the installer to put the package in `extension/` |
| `extra.exponential-extension-name` | the folder name | the installer names the folder after it; without it the package name is used |
| `require.php` | the PHP versions you tested | `>=8.0`, or a list such as `^8.0 \|\| ^8.1 \|\| ^8.2 \|\| ^8.3 \|\| ^8.4` |
| `require` of the installer | `"se7enxweb/exponential-legacy-installer": "^2.2.6"` | the Composer plugin that knows the extension type; 2.2.6 is the first version that knows `exponential-extension` (an older one would put the package in `vendor/`) |
| `require.se7enxweb/exponential` | the kernel versions your code needs, when it uses new kernel APIs | Composer refuses an installation with an older kernel |
| `require.ext-*` | PHP extensions you call | a clear error instead of a fatal at run time |
| `license` | an SPDX identifier: `GPL-2.0-or-later` | Packagist and tools read it |
| `authors` | everyone who wrote it, including original authors | credit; see below |
| `support` | issues and source links | where users report problems |
| `suggest` | optional packages with a reason | shown by Composer on install |

Do not put `version` into `composer.json` unless you keep it in step with every tag: Packagist takes versions from
tags. If you keep one, bump it with `ezinfo.php` and `extension.xml`
([Bumping ezinfo.php and extension.xml](../part-7-releasing/bumping-ezinfo-and-extension-xml.md)).

## The type `exponential-extension` and the older `ezpublish-legacy-extension`

From `se7enxweb/exponential-legacy-installer` 2.2.6 on, the extension type is `exponential-extension` and the folder
key is `extra.exponential-extension-name`. The setup wizards write both from Exponential 6.0.15 on, and the
se7enxweb extensions were republished with them.

> **Note: the old type and key keep working.** This is not a break in compatibility. The installer still accepts
> the original type `ezpublish-legacy-extension` and the original key `extra.ezpublish-legacy-extension-name`, so
> every package published with them installs exactly as before, into the same folder. When a package carries both
> keys, `exponential-extension-name` wins. The only requirement of the new type is the installer: with an installer
> older than 2.2.6, a package of type `exponential-extension` is not recognized and lands in `vendor/`.

To switch an extension you maintain:

1. Set `"type": "exponential-extension"`.
2. Require `"se7enxweb/exponential-legacy-installer": "^2.2.6"`; drop a requirement of
   `ezsystems/ezpublish-legacy-installer` or `se7enxweb/ezpublish-legacy-installer` (2.2.6 replaces both).
3. Add `"exponential-extension-name": "<folder>"` under `extra`, with exactly the folder name the extension has today.
   You may keep `ezpublish-legacy-extension-name` next to it with the same value; the se7enxweb packages do.
4. Run `composer validate`, install the package in a test installation and check that it lands in the same
   `extension/<folder>`, then tag a new release. Never change the tag of a release already published.

Nothing forces the switch: an extension that keeps the old type keeps installing.

## Crediting the original author

`se7enxweb/expchangeclass` is a fork; its `composer.json` keeps the original author:

```json
"authors": [
    { "name": "7x", "homepage": "https://se7enx.com" },
    { "name": "<original author>", "role": "Original author of eZChangeclass" }
]
```

(The real file names the person; this page leaves names of individuals out.) Do the same when you fork:
[Attribution and copyright notices](../part-5-extend-fork-contribute/attribution-and-copyright-notices.md).

## Check it

```bash
composer validate extension/mysite_hello/composer.json
```

`composer validate` reports missing or invalid fields; fix every error, and read the warnings.

## Installing it from a repository before Packagist

While the package is not on Packagist, a project can install it from Git by adding a repository to its own
`composer.json`:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/your-organization/mysite_hello" }
]
```

then `composer require your-organization/mysite_hello:dev-main`. Publishing on Packagist is
[Composer and Packagist](../part-7-releasing/composer-and-packagist.md).

> **Warning**
> Never run `composer update` on a live site to try a new extension. Try it on your development installation, commit
> `composer.lock`, and deploy that.

## Related pages

- Previous: [Extension load order](extension-load-order.md)
- Next: [Settings in an extension](settings-in-an-extension.md)
- [Finding ideas on Packagist](../part-1-from-user-to-developer/finding-ideas-on-packagist.md)
- [getcomposer.org: the composer.json schema](https://getcomposer.org/doc/04-schema.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
