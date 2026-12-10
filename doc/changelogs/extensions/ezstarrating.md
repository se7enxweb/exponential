# ezstarrating (star ratings): release notes

Read this page before you install or update `ezstarrating`, or to find out which release brought a change.

What each release of `ezstarrating` contains, assembled from its commits. Each line links its commit. Version bumps, merge commits and funding or package metadata that deliver nothing to a user are counted, not listed. The extension is described on its [feature page](../../eng-us/features/6.0/extensions/ezstarrating.md); the story is in the [chronicle](../../eng-us/history/extensions/ezstarrating.md).

## v6.0.24 (2026-12-10)

**Fixed**

- The rating view no longer marks the rating up as an hReview aggregate microformat (Google Search Console: "Item does not support reviews", "Missing field rating", "Value in property votes must be positive"); a rating is described only as a schema.org AggregateRating in JSON-LD, when `ezstarrating.ini [StructuredData]` maps the class to a type Google supports reviews for and the rating has votes, off as shipped ([`37dbb0a`](https://github.com/se7enxweb/ezstarrating/commit/37dbb0a)) Upgrade note.

1 version, merge or metadata commit not listed.

## v6.0.8 (2026-10-02)

**Updated**

- English and German translations for every string the admin showed untranslated ([`edc1ec0`](https://github.com/se7enxweb/ezstarrating/commit/edc1ec0))

1 version, merge or metadata commit not listed.

## v6.0.7 (2026-10-02)

**Updated**

- The copyright notices name 1998 - 2026 7x & Exponential Foundation first, above the eZ Systems notices ([`57ecf29`](https://github.com/se7enxweb/ezstarrating/commit/57ecf29))

1 version, merge or metadata commit not listed.

## v6.0.6 (2026-10-02)

**Removed**

- The YUI 3 rating script; the rating runs on jQuery alone ([`055e15d`](https://github.com/se7enxweb/ezstarrating/commit/055e15d)) Upgrade note.

## v6.0.5 (2026-10-01)

**Updated**

- Updated the star rating for jQuery 4, so that rating and its click handler use .on() and .off() instead of the deprecated click shorthand and .unbind(). ([`ae6ef2c`](https://github.com/se7enxweb/ezstarrating/commit/ae6ef2c)) Upgrade note.

1 version, merge or metadata commit not listed.

## v6.0.4 (2026-09-30)

**Updated**

- The description calls the product Exponential ([`4874340`](https://github.com/se7enxweb/ezstarrating/commit/4874340))

1 version, merge or metadata commit not listed.

## v6.0.3 (2026-09-27)

**Added**

- SQLite schema for the star rating tables ([`7374103`](https://github.com/se7enxweb/ezstarrating/commit/7374103))

**Updated**

- Constructors are public as the parent class requires, and the rating stats cache resets between requests ([`f9b991a`](https://github.com/se7enxweb/ezstarrating/commit/f9b991a))
- The extension states its version, license and website ([`7d12e86`](https://github.com/se7enxweb/ezstarrating/commit/7d12e86))

1 version, merge or metadata commit not listed.

## v6.0.2 (2024-01-29)

**Updated**

- Update composer.json switched package vendor name ([`24aecf1`](https://github.com/se7enxweb/ezstarrating/commit/24aecf1))

## v6.0.1 (2024-01-29)

**Updated**

- Update composer.json switched package name ([`9d48709`](https://github.com/se7enxweb/ezstarrating/commit/9d48709))

2 version, merge or metadata commits not listed.

## 6.0 (2023-12-23)

**Updated**

- Update composer.json switched package vendor ([`ee6f3d5`](https://github.com/se7enxweb/ezstarrating/commit/ee6f3d5))

## v5.3.3 (2018-09-17)

No commit of this repository is tagged only with this release in the ledger window (see the chronicle).

## v5.3.2 (2017-11-21)

No commit of this repository is tagged only with this release in the ledger window (see the chronicle).

## v5.3.1 (2014-05-20)

No commit of this repository is tagged only with this release in the ledger window (see the chronicle).

## v5.3.0 (2014-05-17)

No commit of this repository is tagged only with this release in the ledger window (see the chronicle).

## 1.3.0 (2011-03-24)

No commit of this repository is tagged only with this release in the ledger window (see the chronicle).

## 1.2.0 (2010-09-30)

No commit of this repository is tagged only with this release in the ledger window (see the chronicle).

## 1.0.0 (2009-09-30)

No commit of this repository is tagged only with this release in the ledger window (see the chronicle).

## Related pages

- [Feature page](../../eng-us/features/6.0/extensions/ezstarrating.md)
- [Chronicle](../../eng-us/history/extensions/ezstarrating.md)
- [Change ledger](../../eng-us/history/ledger/ezstarrating.md)
- [Behaviour changes of the extensions](../../eng-us/bc/6.0/extensions-behaviour-changes.md)
- Months: [2023-12](../../eng-us/history/extensions/months/2023-12.md), [2024-01](../../eng-us/history/extensions/months/2024-01.md), [2026-03](../../eng-us/history/extensions/months/2026-03.md), [2026-09](../../eng-us/history/extensions/months/2026-09.md), [2026-10](../../eng-us/history/extensions/months/2026-10.md)
