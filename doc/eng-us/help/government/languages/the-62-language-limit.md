---
title: The 62 language limit
audience: government, admin, project-manager
category: public-sector
order: 290
summary: An Exponential installation has 62 places for content languages on 64-bit PHP (30 on 32-bit PHP), and on the main branch more languages when this is switched on. Why, what counts and what does not, how to free a place, how to have more, and what it means for public bodies with many languages or many sites in one installation.
keywords: language limit, 62 languages, more than 62 languages, exp:language:extra, maxCount, language mask, 64-bit PHP, content languages, many languages, multisite, capacity planning
type: help
---
# The 62 language limit

This page is for administrators and project managers who plan an installation with many languages, for example a
national portal or many sites sharing one installation. The facts come from
[Languages in Exponential, section 11](../../../languages.md#11-the-limit-of-62-content-languages).

![The counter of content languages: how many are in use and how many more can be added](../../images/government/gov-languages-limit.webp)

## Contents

1. [The limit](#the-limit)
2. [What counts](#what-counts)
3. [Freeing a place](#freeing-a-place)
4. [More than 62 languages](#more-than-62-languages)
5. [Planning](#planning)

## The limit

**Exponential 6.0.15 (main branch): no fixed maximum number of content languages.** 62 of them can be the main language
of content; every further one is a language for translations. The further ones are switched on once:
`./console exp:language:extra`.

**Exponential 6.0.14 and older:** at most 62 content languages (30 on 32-bit PHP).

**Exponential Platform:** more than 62 content languages from core 6.0.0.9, 5.1.7 and 4.6.33.10 on. 62 of them can be the
main language of content; the further ones are for translations. On line 5 this is only for Exponential Platform Legacy 5.
Older versions and all other lines: at most 62.

| Product and version | Content languages in total | Of these possible as main language | How to switch on |
|---|---|---|---|
| Exponential 6.0.15 (main branch) | **No fixed maximum** | 62 | The first 62: nothing to do. Every further one: once, `./console exp:language:extra` |
| Exponential 6.0.14 and older | At most 62 (30 on 32-bit PHP) | All of them | Nothing to do |
| Exponential Platform on core 6, from 6.0.0.9 | **No fixed maximum** | 62 | The first 62: nothing to do. Every further one: once, in the Exponential on the same database ([section 13](../../../guides/content-languages.md#13-more-than-62-languages)) |
| Exponential Platform on core 4.6, from 4.6.33.10 | **More than 62** | 62 | The same |
| Exponential Platform Legacy 5, core from 5.1.7 | **More than 62** | 62 | The same, in its own Exponential |
| Exponential Platform: older versions, Nexus 1.3 and all other lines | At most 62 | All of them | Nothing to do. Do not switch on further ones in a shared database |

62 languages have a place (30 on 32-bit PHP; `eZContentLanguage::maxCount()`). Each of them
is one bit of an integer, the language mask that objects, versions and classes carry; bit 0 is the "always
available" flag and the sign bit is not used. **Setup > Languages** shows how many languages are in use and how many
more can be added; the add form refuses a language beyond the limit and says how to free a place.

The 62 places stay as they are, because custom code, extensions and reports read the mask. Exponential's main branch can
have further languages next to them when this is switched on: see [More than 62 languages](#more-than-62-languages).

## What counts

| Counts | Does not count |
|---|---|
| content languages added in Setup > Languages | the locale files in `share/locale/` (368 ship) |
| a language added and never used | interface translations |
| the test language Lorem Ipsum while it is added | a locale chosen only as a siteaccess `Locale` for formats |

## Freeing a place

Remove a content language that no object and no class has a translation in (see "Removing a translation safely");
its bit becomes free and the next language added gets the lowest free bit. Remove the test language when your test
is done.

## More than 62 languages

On the main branch an installation can have more than 62 content languages. This is **off by default**, and nothing
changes for a site with up to 62 languages. When it is switched on, a further language takes a free place if there is
one, and is otherwise a language *without a place*.

| A language without a place | |
|---|---|
| Content | is translated into it and never created in it |
| Main language | never: the main language of an object, a class, an object state or a tag has one of the 62 places |
| Always available | never, because that is the main language |
| When a place becomes free later | it keeps being a language without a place |
| Everything else | is the same: siteaccesses, the editor, versions, addresses, permissions limited to languages, workflow events, packages |

So give the 62 places to the languages your content is written in.

`./console exp:language:extra` shows the state and what stands against switching on; the same switch is on **Setup >
Languages**. Make a backup first. Switching on takes two steps, at least 6 minutes apart, and asks you to confirm that
no other software on the same database could lose translations. An older Exponential would lose them: do not switch on
while one uses the database.

**With Exponential Platform on the same database.** The Platform saves in these languages from core 6.0.0.9, 4.6.33.10 and,
in Platform Legacy 5, 5.1.7 on. Some versions before these refuse to save, and older ones lose the translations. Section 13
of the guide names them; do not switch on while a Platform that it does not name uses the database.

Every step, the costs and what never to do: [section 13 of Content
languages](../../../guides/content-languages.md#13-more-than-62-languages).

## Planning

| Situation | Consideration |
|---|---|
| A country with a few official languages | far below the limit |
| Many sites in one installation, each with its own languages | count the union of all languages; regional variants (`fre-FR`, `fre-CA`, `fre-BE`) each take a bit |
| A portal publishing in very many languages | consider whether regional variants are needed; then more than 62 languages (main branch), or separate installations |

Prefer one content language per language unless a variant really differs in content; formats of a country can come
from the siteaccess's `Locale` without a separate content language.

## Related pages

- [Languages in Exponential](../../../languages.md#11-the-limit-of-62-content-languages)
- [Content languages](../../../guides/content-languages.md)
- [Adding a content language](adding-a-content-language.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
