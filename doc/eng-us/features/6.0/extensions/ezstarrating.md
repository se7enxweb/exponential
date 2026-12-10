# ezstarrating: star ratings for content

This page is for site builders who let visitors rate content. `ezstarrating` adds a **Star Rating** datatype
(`ezsrrating`). Add the attribute to a content class, and visitors can rate objects of that class from 1 to 5 stars.

- Each user may vote once per session.
- Ratings are stored in the table `ezstarrating_data` and recalculated into a per-object average.
- Templates can show the rating, and the extended attribute filter `ezsrRatingFilter` sorts and fetches by rating.
- It depends on `ezjscore`: the rating call is the ezjscore function `ezstarrating_rate`, with
  `ezstarrating_user_has_rated`.

## Set it up

1. Activate the extension (`ActiveExtensions[]=ezstarrating`) and regenerate autoloads:
   `php bin/php/ezpgenerateautoloads.php -e`.
2. Create the rating table from `extension/ezstarrating/sql/<engine>/` (mysql, postgresql, oracle; a SQLite schema
   was added in 6.0.3).
3. Grant the roles that may vote the policy module `ezjscore`, function `call`, limitation `ezstarrating_rate`.
4. Add a **Star Rating** attribute to the class to be rated.
5. Clear the caches and open an object of that class: the stars appear.

## What changed in the Exponential 6 releases

| Version | Date | Change |
|---|---|---|
| 6.0.3 | 27 September 2026 | See below. A SQLite schema for the rating tables was added. |
| 6.0.4 | | The description names Exponential. |
| 6.0.5 | 1 October 2026 | The star rating uses jQuery 4 (`.on()` and `.off()` instead of the click shorthand and `.unbind()`). |
| 6.0.6 | 2 October 2026 | The YUI 3 rating script is removed. `ezsrrating.tpl` loads `ezstarrating_jquery.js` whatever `ezjscore.ini [...] PreferredLibrary` says, and `ezstarrating_yui3.js` is gone. See [YUI removal](../../../bc/6.0/yui-removal.md). |
| 6.0.7, 6.0.8 | | Copyright notices; English and German translations for every string the admin showed untranslated. |
| 6.0.24 | 10 December 2026 | Star ratings in search results: no hReview aggregate microformat any more, a schema.org `AggregateRating` in JSON-LD only where it is valid. See below. |

About 6.0.3:

- The rating classes declared **protected constructors** over the public constructor of `eZPersistentObject`, which
  PHP 8 refuses when the class is loaded. They are public again; `ezsrRatingObjectTreeNode` calls the persistent
  object constructor, and the empty PHP 4 style constructors are gone.
- `ezsrRatingObject::stats()` kept its cache in a function static, which a persistent worker (Velocity) carries from
  one request to the next. It now lives in a static class property, so it stays bounded, shows new votes and never
  crosses databases.

## Star ratings in search results (structured data)

Up to 6.0.23 the rating view (`content/datatype/view/ezsrrating.tpl`, and the simple theme's copy up to 1.0.34) marked
the rating up as an hReview aggregate microformat (`hreview-aggregate`, `item`, `fn`, `rating`, `average`, `votes`).
Google reads it as a review snippet and reports, in Search Console under "Review snippets":

- **Item does not support reviews**: the microformat names no item type;
- **Missing field "rating"**;
- **Value in property "votes" must be positive**: every page whose rating has no votes yet.

Since 6.0.24 (simple theme 1.0.35) the views write no microformat. The rating is described to search engines only as
a schema.org `AggregateRating` in JSON-LD (`ratingValue`, `ratingCount`, `bestRating` 5, `worstRating` 1), nested in
the rated item, and only when:

1. `ezstarrating.ini [StructuredData] Enabled=true` (off as shipped);
2. the object's class is mapped to a schema.org type in `ItemTypes[<class identifier>]`;
3. that type is in `SupportedTypes[]`, the types Google shows review snippets for (Book, Course, Event, Game,
   LocalBusiness, MediaObject with its audio, image and video subtypes, Movie, MusicAlbum, MusicPlaylist,
   MusicRecording, Organization, Product, Recipe, SoftwareApplication, creative work series and seasons). WebPage,
   Article and BlogPosting are not supported;
4. the rating has at least one vote.

```ini
# settings/override/ezstarrating.ini.append.php
[StructuredData]
Enabled=true
ItemTypes[product]=Product
ItemTypes[song]=MusicRecording
```

A theme with its own rating view writes the same with
`{def $ezsr_ld = ezsr_structured_data( $attribute )}{if $ezsr_ld}<script type="application/ld+json">{$ezsr_ld}</script>{/if}`.
The scripts' ids are unchanged; the summary classes are now `ezsr-rating`, `ezsr-rating-summary`,
`ezsr-average-rating` and `ezsr-rating-count`. Do not map a class whose ratings are about your own business: Google
treats those as self-serving. After the change, clear the INI, template and content caches, then click "Validate
fix" in the Search Console report. Details: `extension/ezstarrating/doc/structured-data.md`. Tests:
`tests/tests/extension/ezstarrating/expStarRatingStructuredDataTest.php` (testsuite `ezstarrating`) and the
extension's own `tests/unit/StructuredDataTest.php`.

## Related pages

- [sevenx_themes_simple](sevenx_themes_simple.md): the simple theme's rating view loads the jQuery script
- [Backend ezjscore services](../../../bc/6.0/backend_ezjscore_services.md)
- [Velocity engines](../../../bc/6.0/velocity-engines.md)
- [Chronicle](../../../history/extensions/ezstarrating.md) and [release notes](../../../../changelogs/extensions/ezstarrating.md)
- [Change ledger](../../../history/ledger/ezstarrating.md)
- [Behaviour changes of the extensions](../../../bc/6.0/extensions-behaviour-changes.md)
- Months: [2026-09](../../../history/extensions/months/2026-09.md), [2026-10](../../../history/extensions/months/2026-10.md) (all extensions)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../../help/partners/partners-start-here.md) and [How to apply](../../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
