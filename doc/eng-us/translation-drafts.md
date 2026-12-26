---
summary: How ./console exp:i18n:draft brings new interface strings (custom tag labels and help, a site's own strings) into every administration language at once, drafted by a machine engine with the shared glossary or by a translator from a worklist, and checked by the rules of every catalogue before anything is written.
---
# Translation drafts: new strings in every language

Exponential's administration speaks more than 150 languages. When new strings arrive, such as the labels, attribute
names and help texts of a batch of custom tags or the strings of a site's own templates, they have to reach every one of
those catalogues before they count as done. Doing that by hand for each language does not scale. The command
`./console exp:i18n:draft` does it in one run:

1. It reads the new strings: their context, their English source and an optional comment for translators.
2. It finds what each catalogue is missing.
3. It drafts the missing translations with a machine engine, giving the engine the rules and the glossary terms that
   appear in the strings. A translator can also fill in a worklist instead.
4. It checks every draft against the rules of the catalogues, and gives a draft that fails one more try with the
   problems named.
5. It writes what passes into each catalogue, the untranslated template and the English catalogues included.

Nothing needs a database. Running it again changes nothing, and `--dry-run` writes nothing.

## Contents

1. [Quick start](#quick-start)
2. [The input](#the-input)
3. [The actions](#the-actions)
4. [The glossary](#the-glossary)
5. [The checks](#the-checks)
6. [The engines](#the-engines)
7. [Worklists for translators](#worklists-for-translators)
8. [Your own strings and extensions](#your-own-strings-and-extensions)
9. [Settings](#settings)
10. [In a pipeline](#in-a-pipeline)
11. [Traps](#traps)
12. [See also](#see-also)

## Quick start

```bash
# what is missing, catalogue by catalogue
./console exp:i18n:draft status --input=var/tmp/new-strings.json

# draft, check and write them into every catalogue (expai's model)
./console exp:i18n:draft translate --input=var/tmp/new-strings.json

# the gate: exit 1 while one catalogue misses a string or has a translation that breaks a rule
./console exp:i18n:draft status --input=var/tmp/new-strings.json --check

# then let the administration read the new catalogues
php bin/php/ezcache.php --clear-tag=i18n --allow-root-user
```

## The input

A JSON list, one entry a string:

```json
[
  { "context": "design/standard/customtags/media", "source": "YouTube video" },
  { "context": "design/standard/customtags/media", "source": "Tone", "comment": "attribute label: the color scheme of the box" },
  { "context": "design/standard/customtags", "source": "Apply the preset %name to this tag?" }
]
```

Or a TSV file, one line a string: context, a tab, the source, and optionally a tab and the comment. Write a line break
in a source as `\n`; a line that starts with `#` is a comment.

- **The context** is the one the code translates with (`ezpI18n::tr( 'design/standard/customtags/media', 'YouTube video' )`,
  `{'YouTube video'|i18n( 'design/standard/customtags/media' )}`). A message is found by context, source and comment
  together, exactly as written.
- **The comment** tells the translator which meaning is meant (see "Words that need their context" in
  `share/translations/TRANSLATING.md`). Two strings with the same source and different comments are two messages.
- The same string twice in the input counts once.

## The actions

| Action | What it does |
|---|---|
| `status` | Per catalogue, how many strings are missing or have a translation that breaks a rule. With `--check`: exit 1 when there is one. |
| `translate` | Drafts the missing strings with the engine, checks them and writes them. With `--out=<directory>` it keeps every draft as a worklist too. |
| `export --out=<directory>` | Writes one worklist `<locale>.json` per catalogue with the strings it is missing, for a translator or another tool. |
| `import --from=<directory>` | Reads filled worklists, checks them and writes what passes. |

Options for every action:

- `--input=<file>`: the strings (required).
- `--catalogue=<directory>`: the translation directory, relative to the installation. The default is
  `share/translations`; an extension's is `extension/<name>/translations`.
- `--locale=ger-DE,fre-FR`: only these catalogues.
- `--dry-run`: check and count, write nothing.
- `--replace`: change finished translations too. By default a finished translation that passes the checks stays
  as it is, so a translation a person corrected is never overwritten.

With `translate`: `--engine`, `--model`, `--batch` and `--jobs` (see [Settings](#settings)).

Every catalogue gets the strings in its own way:

- **The untranslated template** (`untranslated/translation.ts`) gets every string unfinished, as `ezlupdate` would
  add it. This makes the strings count in the coverage figures of the languages pages and the translation waves.
- **English catalogues** (`eng-US`, `eng-AU` and the other `eng-*`) get the source itself.
- **Every other catalogue** gets its translation, once the translation passes the checks.

## The glossary

Two glossaries bind every draft:

- **`share/translations/glossary.json`** is shared by every language. Its `keep` list holds the terms no language
  translates (Exponential, Exponential Layouts, schema.org, JSON, CSV, URL, YouTube...), each with its reason. Its
  `terms` list holds the shared terms of custom tags (custom tag, attribute, family, preset, consent, facade, catalog,
  embed, fallback...), each with a note that says what it means.
- **The glossary of each language's `GUIDE.md`** (`share/translations/<code>/GUIDE.md`, the table in its section
  "Glossary": English, translation, note) gives the word that language uses. It binds the kernel, every extension
  and the help, and it takes precedence over a note of the shared glossary.

Only the terms that appear in the strings being translated go to the engine or into a worklist, so a request stays
small. A term that is not yet in a language's guide is translated by its note. To settle a word for good, add it
to the guide first, then run `translate --replace` for the strings that use it.

## The checks

A draft is written only if it keeps the rules of `share/translations/TRANSLATING.md`. They are the same rules the
quality test `expTranslationQualityTest` applies to the shipped catalogues:

| Check | Fails when |
|---|---|
| empty | the translation is empty or only whitespace |
| placeholders | `%1`, `%name` or `%name%` are not exactly the source's (a placeholder glued to a word, `%namewa`, is a different one) |
| tags | the HTML tags differ from the source's (`<b>`, `<a href="...">` with its attributes) |
| entities | the entities differ (`&nbsp;`, `&amp;`) |
| whitespace | the leading or trailing whitespace differs |
| line breaks, backslashes | their number differs |
| identical to the English source | the translation is the source itself, unless the language is English, the source has no words besides placeholders, markup and kept terms, or the source is in the allowlist `tests/tests/lib/ezi18n/translation-identical-allowlist.json` for every language (`*`) or for this one |
| kept term missing | a term of the glossary's `keep` list is in the source but not in the translation |
| too long | more than 4 times the source's characters (60 characters for a source shorter than 12) |
| too short | less than 12 % of the source's characters, for a source of 20 characters or more |

A draft that fails gets one more try, with its problems named to the engine. If it fails again, it is left out and
reported with its catalogue, context, source and problems. Run `translate` again, or fill it in by hand through a
worklist. When the English text is right in a language (Nigerian Pidgin keeps "Price table"), add the source with its
reason to that language's list in the allowlist; do not weaken a check.

## The engines

**expai** (the default) uses the model provider of Exponential Intelligence, as `expai.ini` sets it up (provider,
model and key). The strings of one catalogue go to the model in batches (40 by default) as a numbered list, with the
language, the rules, the glossary terms that appear in them, and each string's context and comment. The answer is a
JSON object with the number of each string and its translation. Without the expai extension, or without a configured
model, the engine says it is not ready. Then use `export` and `import`.

**custom**: any class that implements `expI18nDraftEngine` (`ready()`, `describe()`, `translate( $worklist, $feedback )`),
named in `i18n.ini [TranslationDraftSettings] EngineClass`. Its constructor receives the settings of that group. This
is how a site connects a translation service of its own. The engine does not need to check its drafts; the command
checks them.

The catalogues are shared out over several processes (`--jobs`, 4 by default). Each catalogue is written by exactly
one process, so two jobs never write the same file.

## Worklists for translators

`export --out=var/tmp/drafts` writes one file per catalogue:

```json
{
  "locale": "ger-DE",
  "language": "German",
  "native_name": "Deutsch",
  "directory": "share/translations",
  "rules": "share/translations/TRANSLATING.md; the form of address, typography and glossary: share/translations/ger-DE/GUIDE.md",
  "glossary": { "keep": [ "YouTube" ], "terms": { "consent": "the visitor's agreement before third-party content is loaded" } },
  "strings": [
    { "context": "design/standard/customtags/media", "source": "YouTube video", "comment": "", "translation": "" }
  ]
}
```

Fill in each `translation`, leave the rest unchanged, and run
`import --input=<the same input> --from=var/tmp/drafts`. Only strings of the input are taken, and each is checked as a
machine draft would be. A file `translate --out` keeps has the same form, so a machine draft can be read and
corrected before it is imported with `--replace`.

## Your own strings and extensions

The command is not limited to the kernel. A site or an extension translates its own strings the same way:

```bash
# an extension's catalogues (extension/<name>/translations/<code>/translation.ts)
./console exp:i18n:draft translate --input=extension/mytags/doc/strings.json --catalogue=extension/mytags/translations
```

The catalogues it writes are the ones that already exist in that directory. Create a language's catalogue first
(copy the extension's `untranslated/translation.ts` and change the `language` attribute of `<TS>`), then the command
fills it. The glossary of each language's `GUIDE.md` is read from the extension's directory when the extension has
one, and from `share/translations/<code>/GUIDE.md` otherwise. The shared glossary is the kernel's.

## Settings

`settings/i18n.ini`, group `[TranslationDraftSettings]`:

| Setting | Default | Meaning |
|---|---|---|
| `Engine` | `expai` | `expai` or `custom` |
| `EngineClass` | | with `custom`: the class implementing `expI18nDraftEngine` |
| `Model` | | the expai model alias; empty: expai's default model (`--model` on the command line) |
| `BatchSize` | `40` | strings per request (`--batch`) |
| `MaxTokens` | `16000` | the most tokens of an answer |
| `Jobs` | `4` | catalogues drafted at the same time (`--jobs`) |

The command reads expai's settings in the siteaccess where expai is active: `-s admin` if expai is switched on for
the administration only.

## In a pipeline

A batch of new strings (a family of custom tags, say) goes through three steps:

```bash
./console exp:i18n:draft translate -s admin --input=var/tmp/batch.json      # draft, check, write
./console exp:i18n:draft status --input=var/tmp/batch.json --check          # the gate: exit 0 only when complete
vendor/bin/phpunit --no-coverage tests/tests/lib/ezi18n/expTranslationQualityTest.php
```

Exit codes: 0 everything in every catalogue, 1 strings missing or failing a rule (the lines above name them), 2 a
usage error (no input, an unknown catalogue, an engine that is not ready).

## Traps

- **Clear the translation cache.** The administration reads a changed catalogue only after
  `php bin/php/ezcache.php --clear-tag=i18n --allow-root-user`.
- **Sources are found exactly.** A source changed by one character is a new message; the old one stays until
  `ezlupdate` marks it obsolete. Change the source in the code and in the input together.
- **`ezlupdate` and strings that are not in templates.** `ezlupdate <code>` marks a message obsolete when it finds the
  source in no template or PHP file. A string translated only from an INI setting (a custom tag's label) has to be
  found by the code that collects the strings, or it is marked obsolete on the next run.
- **The manifest.** `share/filelist.md5` lists every shipped catalogue with its checksum. Leave it out of your
  commits; the Manifest workflow refreshes it on main.
- **Cost.** Each catalogue costs one request per batch: 156 catalogues and 40 strings a request means 156 requests for
  up to 40 strings. Use `status` first, and `--locale` to try a few languages before all of them.

## See also

- [Languages in Exponential](languages.md), section 8: adding or completing an administration translation
- [Translation waves](translation-waves.md): the measured plan for every language
- `share/translations/TRANSLATING.md`: the rules of every catalogue
