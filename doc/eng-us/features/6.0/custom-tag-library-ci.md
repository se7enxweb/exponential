# The custom tag library in CI

The kernel's custom tag library (`settings/content.ini`, see [The custom tag library](custom-tag-library.md)) grows
to thousands of tags. Every tag has generated tests for every output, a gallery page that is checked for
accessibility, and labels that must be translated. Running all of that in the PHPUnit workflow for every change
would make every pull request wait for the whole library, so the library has a workflow of its own,
`.github/workflows/customtags.yml`, which tests only as much as a change needs.

## What runs when

| Job | Pull request | Push to `main`, nightly (03:23 UTC), manual run |
| --- | --- | --- |
| **select** | chooses the families the change touches | every family |
| **library (n/N)** | `expCustomTagLibraryRenderTest` for those families, sharded | the whole library, sharded |
| **WCAG 2.2 AA** | axe-core on a gallery page per chosen family, light and dark mode | every family |
| **translations** | the labels and help texts of the tags the change adds or changes (every tag's when a catalogue changed) | every tag |
| **45,000-tag smoke test** | only when a shared part changed | always |

A pull request that touches no custom tag runs only *select* and *translations*, in seconds. None of the jobs needs a
database. A manual run (**Actions**, **Custom tags**, **Run workflow**) takes a list of families, for example
`media,data`; empty means every family.

### How families are chosen

`.github/scripts/customtag_select.py` compares the pull request's merge commit with its base (`HEAD^1`, the base
branch) and maps each changed file to families:

| Changed file | Families tested |
| --- | --- |
| `settings/content.ini` | the family (`Family=`) of every tag section that was added, changed or removed |
| `ezxmltags/[email/ print/ feed/ api/]<tag>.tpl` | the family of `<tag>` |
| `ezxmltags/customtag/<family>_*.tpl` | `<family>` (a helper template of one family) |
| `stylesheets/customtags/<family>.css` | `<family>` |
| `javascript/customtags/<file>.js` | the families of the tags that list the file in `JavaScript[]` |
| `tests/tests/kernel/classes/customtags/expCustomTag<Family>...Test.php` | `<family>` |
| `kernel/classes/customtags/`, the base templates (`ezxmltags/customtag/*.tpl`), `customtags.css`, the rich text handlers, the library tests, this workflow, `phpunit.xml` | every family |

Run it by hand to see what a branch would test:

```bash
python3 .github/scripts/customtag_select.py --base origin/main
```

### Shards

The library job is a matrix of shards. Each shard runs the tags whose `crc32(name) % N` is its number, set with
`CUSTOMTAG_SHARD=<n>/<N>`; `CUSTOMTAG_FAMILY=<family>[,<family>...]` limits the run to families (empty or `all`:
every family). The selection plans about 500 tags per shard, at most 8 shards on a pull request and 16 otherwise. 250
tags take about 20 seconds in a shard, so the Composer install, not the tests, is most of a shard's time.

```bash
CUSTOMTAG_FAMILY=media CUSTOMTAG_SHARD=1/2 php vendor/bin/phpunit --group customtag-library \
  tests/tests/kernel/classes/customtags/expCustomTagLibraryRenderTest.php
```

The test classes are in the groups `customtag-library`, `customtag-gallery` and `customtag-scale`, which
`phpunit.xml` leaves out of the usual run; `--group` runs them.

## Accessibility: WCAG 2.2 AA in light and dark mode

`expCustomTagGalleryWriterTest` writes one page per family to `CUSTOMTAG_GALLERY_DIR`: every tag of the family,
rendered for the web with its defaults (the same values the render test uses), under its own heading. A tag with
item tags (`AllowedChildren[]`, such as a tab set or a list of hotspots) is shown with two of them, and an item tag
is shown inside its container, because a tab outside its tab set is not how a tag is used. The page frame
(`tests/customtags/gallery.css`) gives the tags the page background and text color of a design in light and dark
mode.

`tests/customtags/axe-gallery.mjs` serves nothing itself: the workflow starts PHP's built-in web server at the
installation's root, so the style sheets and scripts the tags link load as on a site. The script opens each page in
Chromium twice, with the light and with the dark color scheme (dark also sets `data-theme="dark"` on `<html>`, the
other switch `customtags.css` follows), with reduced motion, and runs axe-core with the rules tagged `wcag2a`,
`wcag2aa`, `wcag21a`, `wcag21aa` and `wcag22aa`. Each violation is reported with its tag, rule and element, as an
annotation, in the job summary and in `axe-report.json`; a script error on the page counts as a violation. The pages
and the report are kept as the artifact `customtag-gallery` for 14 days, so the gallery can be looked at after a
run.

By hand:

```bash
CUSTOMTAG_GALLERY_DIR=var/tmp/customtag-gallery php vendor/bin/phpunit --group customtag-gallery \
  tests/tests/kernel/classes/customtags/expCustomTagGalleryWriterTest.php
npm install --prefix tests/customtags --no-save playwright axe-core
tests/customtags/node_modules/.bin/playwright install chromium-headless-shell
php -S 127.0.0.1:8099 -t . &
node tests/customtags/axe-gallery.mjs --base http://127.0.0.1:8099/var/tmp/customtag-gallery \
  --index var/tmp/customtag-gallery/index.json
```

Playwright and axe-core are tools of the check only. They are installed next to the script for the run and are no
dependency of the kernel.

## Translations

Every library tag's `Label`, `Description`, `AttributeLabel[]` and `AttributeOptionLabel[]` are English source
strings, translated in the context `content/customtags` of the library's own catalogue,
`share/translations-customtags/<locale>/translation.ts`
(see [the definition reference](../../reference/custom-tag-definition.md#9-translations)). The texts a tag's templates
write themselves are in the same file, in the context `design/standard/content/datatype/customtag`, and count too.
`.github/scripts/customtag_translations.py` counts, for every admin locale (each directory of
`share/translations` except `untranslated` and the source language `eng-US`), the strings that have a translation
which is neither empty nor marked unfinished or obsolete and which keeps the source's placeholders (`%1`, `%name`);
a locale without a catalogue counts every string as missing.

The name of an option without `AttributeOptionLabel[]` (its value in words, `not_print`: "Not print") is a string of the
library too. The check counts these names on their own: German must have every one of them, the other locales that lack
some are counted in one warning, and their dialogs show the English name until the names are drafted.

Every admin locale is required (decision: a tag counts as done only with its labels and help in all of them). The
machine-drafted translation pipeline fills the catalogues: `./console exp:customtag:strings --family=<family>` writes
the strings, `./console exp:i18n:draft translate --catalogue=share/translations-customtags` drafts them into every
locale. The repository variable `CUSTOMTAG_TRANSLATIONS_REQUIRED` can relax the check to a list of locales (for
example `ger-DE`); the others are then counted in the job summary and as one warning:

```bash
python3 .github/scripts/customtag_translations.py                        # every locale, as CI
python3 .github/scripts/customtag_translations.py --tags callout,video_player --list-missing 50
gh variable set CUSTOMTAG_TRANSLATIONS_REQUIRED --body ger-DE -R se7enxweb/exponential   # relax (not the default)
```

## The 45,000-tag smoke test

`expCustomTagLibraryScaleTest` builds 45,000 synthetic library tag sections (a label, a description, a family and
four typed attributes each), compiles them, writes the cache and reads it back the way a page view does. It checks
the design, not one machine's speed: the budgets are several times what a quiet server measures (see
[the performance figures](custom-tag-library.md#performance)), so a slow runner passes and a change that makes a step
grow with the library fails.

| Check | Budget |
| --- | --- |
| Compile 45,000 tags: 512 shards | under 30 s and 1 GB |
| Write the cache: index under 1 MB, no shard over 1 MB or three times the average | under 30 s |
| A page view: a fresh registry resolves 100 tags and an alias, the offered set from the index alone, at most one shard read per tag | under 5 s |
| The settings: the 25 MB `content.ini` parsed by `eZINI` without a cache (`CUSTOMTAG_SCALE_INI=1`) | under 40 s |

The job runs it without OPcache and with `memory_limit=2G`, the worst case of the first request after a settings
change, and writes each step's time and memory to the job summary (`CUSTOMTAG_SCALE_REPORT`).
`CUSTOMTAG_SCALE_TAGS=3000` makes a quick run by hand:

```bash
CUSTOMTAG_SCALE_TAGS=3000 CUSTOMTAG_SCALE_INI=1 php -d memory_limit=2G vendor/bin/phpunit \
  --group customtag-scale tests/tests/kernel/classes/customtags/expCustomTagLibraryScaleTest.php
```

## Time

The jobs run side by side, each on its own runner. With 1,000 tags a pull request that changes one family takes one
library shard, the gallery check and the translations, a few minutes in all and well under the slowest job of the
PHPUnit workflow. The nightly run tests the whole library and is where a change that no pull request could see shows
up (a design token used by every family, a new kernel version of a shared template).

## See also

- [The custom tag library](custom-tag-library.md)
- [Custom tag definition reference](../../reference/custom-tag-definition.md)
- [Quality checks](quality-checks.md)
