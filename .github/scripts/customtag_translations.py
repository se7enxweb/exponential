#!/usr/bin/env python3
"""Checks that every label and help text of the custom tag library is translated.

The English source strings are each library tag's Label=, Description=, AttributeLabel[...]= and
AttributeOptionLabel[...]= in settings/content.ini (the strings expCustomTagTranslations::strings() lists), and the
texts its templates write themselves, {'...'|i18n( 'design/standard/content/datatype/customtag' )}, in
design/*/templates/content/datatype/view/ezxmltags/ (expCustomTagTranslations::templateStrings()). Their
translations live in the catalogue of the library, share/translations-customtags/<locale>/translation.ts, context
content/customtags (doc/eng-us/reference/custom-tag-definition.md, section 9). A string counts as translated when
the catalogue has it with a non-empty translation that is not marked unfinished or obsolete and keeps the source's
placeholders (%1, %2 ... and %name).

An option without AttributeOptionLabel[] is shown as its value in words (not_print: Not print). Those names are
counted on their own: only OPTION_NAME_LOCALES must have them, the other locales are named in one warning until the
translation pipeline has drafted them (until then their dialogs show the English name).

  customtag_translations.py [--require ger-DE,fre-FR | --require all] [--family media,data] [--tags a,b]
                            [--summary <file>] [--list-missing 20]

A pull request checks the tags whose sections it adds or changes (--tags, from customtag_select.py); every other
run checks the whole library.

Every admin locale (each directory of share/translations except untranslated and the source language eng-US) is
reported; a locale without a catalogue counts every string as missing. The locales of --require (default: the
environment variable CUSTOMTAG_TRANSLATIONS_REQUIRED, else "all": every locale, as the translation pipeline
exp:customtag:strings + exp:i18n:draft fills the catalogues) fail the check when a string is missing; a list such as
ger-DE requires only those, and the others are then counted as warnings.
Exit code 1 on a missing string in a required locale.
"""

import argparse
import glob
import os
import re
import sys
import xml.etree.ElementTree as ET

CONTENT_INI = 'settings/content.ini'
TRANSLATIONS = 'share/translations'
CATALOGUES = 'share/translations-customtags'
CONTEXT = 'content/customtags'
TEMPLATE_CONTEXT = 'design/standard/content/datatype/customtag'
TEMPLATES = 'design/*/templates/content/datatype/view/ezxmltags'
TEMPLATE_TEXT = re.compile(r"'((?:[^'\\]|\\.)*)'\s*\|\s*i18n\(\s*'(%s|%s)'" % (re.escape(CONTEXT), re.escape(TEMPLATE_CONTEXT)), re.S)
OPTION_NAME_LOCALES = {'ger-DE'}
NOT_LOCALES = {'untranslated', 'eng-US'}
PLACEHOLDER = re.compile(r'%(?:\d+|[A-Za-z_][A-Za-z0-9_]*)')


def sources(families, tags=None):
    """The English strings of the library tags and their templates, and the names of the options without a label:
    two dictionaries (context, text) => list of tag names."""
    out = {}
    option_names = {}
    templates = {}
    for path in sorted(glob.glob(TEMPLATES + '/**/*.tpl', recursive=True)):
        templates.setdefault(os.path.basename(path)[:-len('.tpl')], []).append(path)
    current = None
    entries = {}
    with open(CONTENT_INI, encoding='utf-8') as handle:
        for raw in handle:
            line = raw.strip()
            if not line or line.startswith('#'):
                continue
            match = re.match(r'^\[([^\]]+)\]$', line)
            if match:
                current = match.group(1).strip()
                entries.setdefault(current, [])
                continue
            if current and current != 'CustomTagSettings':
                entries[current].append(line)
    for name, lines in entries.items():
        values = dict(line.split('=', 1) for line in lines if '=' in line)
        if not values.get('Label', '').strip():
            continue
        if families and values.get('Family', 'general').strip().lower() not in families:
            continue
        if tags is not None and name not in tags:
            continue
        texts = [values['Label'].strip(), values.get('Description', '').strip()]
        texts += [line.split('=', 1)[1].strip() for line in lines
                  if (line.startswith('AttributeLabel[') or line.startswith('AttributeOptionLabel[')) and '=' in line]
        for text in texts:
            if text:
                out.setdefault((CONTEXT, text), []).append(name)
        for key, value in values.items():
            match = re.match(r'^AttributeOptions\[(.+)\]$', key.strip())
            if not match or values.get('AttributeType[%s]' % match.group(1), '').strip().lower() != 'select':
                continue
            for option in filter(None, (o.strip() for o in value.split(';'))):
                if not values.get('AttributeOptionLabel[%s/%s]' % (match.group(1), option), '').strip():
                    # as expCustomTagAttribute::inWords()
                    text = option.replace('_', ' ').replace('-', ' ').strip().lower()
                    option_names.setdefault((CONTEXT, text[:1].upper() + text[1:]), []).append(name)
        for path in templates.get(name, []):
            with open(path, encoding='utf-8') as handle:
                for text, context in TEMPLATE_TEXT.findall(handle.read()):
                    # as the template engine reads it: \\' is a quote and \\} a closing brace
                    names = out.setdefault((context, re.sub(r"\\(['{}])", r'\1', text)), [])
                    if name not in names:
                        names.append(name)
    return out, {text: names for text, names in option_names.items() if text not in out}


def catalogue(locale):
    """The translations of both contexts in one locale: (context, source) => translation ('' when not usable)."""
    path = os.path.join(CATALOGUES, locale, 'translation.ts')
    out = {}
    if not os.path.isfile(path):
        return out
    try:
        root = ET.parse(path).getroot()
    except ET.ParseError as error:
        print('::error file=%s::%s' % (path, error))
        return out
    for context in root.iter('context'):
        name = (context.findtext('name') or '').strip()
        if name not in (CONTEXT, TEMPLATE_CONTEXT):
            continue
        for message in context.iter('message'):
            source = message.findtext('source') or ''
            translation = message.find('translation')
            text = ''
            if translation is not None and translation.get('type') not in ('unfinished', 'obsolete', 'vanished'):
                text = (translation.text or '').strip()
            if text or (name, source) not in out:
                out[(name, source)] = text
    return out


def main():
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('--require', default=os.environ.get('CUSTOMTAG_TRANSLATIONS_REQUIRED') or 'all')
    parser.add_argument('--family', default='')
    parser.add_argument('--tags', help='only these tags (comma separated; a pull request checks the tags it changes)')
    parser.add_argument('--summary')
    parser.add_argument('--list-missing', type=int, default=20)
    args = parser.parse_args()

    families = {f.strip().lower() for f in args.family.split(',') if f.strip() and f.strip().lower() != 'all'}
    tags = None if args.tags is None else {t.strip() for t in args.tags.split(',') if t.strip()}
    strings, option_names = sources(families, tags)
    locales = sorted(d for d in os.listdir(TRANSLATIONS)
                     if os.path.isdir(os.path.join(TRANSLATIONS, d)) and d not in NOT_LOCALES)
    required = set(locales) if args.require.strip() == 'all' else {l.strip() for l in args.require.split(',') if l.strip()}
    unknown = required - set(locales)
    if unknown:
        print('::error::unknown locale(s) in --require: ' + ', '.join(sorted(unknown)))
        return 2

    failed = False
    rows = []
    without_options = []
    for locale in locales:
        have = catalogue(locale)
        open_options = [text for text in sorted(option_names) if not have.get(text)]
        if open_options and locale in required & OPTION_NAME_LOCALES:
            failed = True
            print('FAIL %s: %d of %d option names without a label are not translated' % (locale, len(open_options), len(option_names)))
            for text in open_options[:args.list_missing]:
                print('  %s (%s)' % (text[1], ', '.join(option_names[text][:3])))
                if os.environ.get('GITHUB_ACTIONS'):
                    print('::error title=Custom tag option name %s::%s (%s)' % (locale, text[1], ', '.join(option_names[text][:3])))
        elif open_options:
            without_options.append(locale)
        missing = []
        broken = []
        for text in sorted(strings):
            translation = have.get(text, '')
            if not translation:
                missing.append(text)
            elif sorted(PLACEHOLDER.findall(text[1])) != sorted(PLACEHOLDER.findall(translation)):
                broken.append(text)
        done = len(strings) - len(missing) - len(broken)
        rows.append((locale, done, len(missing), len(broken)))
        if locale in required and (missing or broken):
            failed = True
            print('FAIL %s: %d of %d strings translated, %d missing, %d with other placeholders' % (locale, done, len(strings), len(missing), len(broken)))
            for text in (missing + broken)[:args.list_missing]:
                print('  %s (%s)' % (text[1], ', '.join(strings[text][:3])))
                if os.environ.get('GITHUB_ACTIONS'):
                    print('::error title=Custom tag translation %s::%s (%s)' % (locale, text[1], ', '.join(strings[text][:3])))
    translated_everywhere = sum(1 for row in rows if row[2] == 0 and row[3] == 0)
    print('%d strings of %d library tag(s); %d of %d admin locales complete; required: %s'
          % (len(strings), len({n for names in strings.values() for n in names}), translated_everywhere, len(locales),
             'all' if required == set(locales) else ', '.join(sorted(required))))
    if without_options:
        print('%s%d option names without a label: %d admin locale(s) lack some of them (not required)'
              % ('::warning title=Custom tag option names::' if os.environ.get('GITHUB_ACTIONS') else '', len(option_names), len(without_options)))
    incomplete = [row for row in rows if row[0] not in required and (row[2] or row[3])]
    if incomplete and os.environ.get('GITHUB_ACTIONS'):
        print('::warning title=Custom tag translations::%d admin locale(s) not complete yet (not required)' % len(incomplete))

    if args.summary:
        with open(args.summary, 'a', encoding='utf-8') as out:
            out.write('### Custom tags: translations (contexts %s, %s)\n\n' % (CONTEXT, TEMPLATE_CONTEXT))
            out.write('%d strings; %d of %d admin locales complete; required: %s\n\n'
                      % (len(strings), translated_everywhere, len(locales), ', '.join(sorted(required)) if required != set(locales) else 'all'))
            out.write('| Locale | Translated | Missing | Placeholders differ | Required |\n| --- | ---: | ---: | ---: | --- |\n')
            for locale, done, missing, broken in sorted(rows, key=lambda r: (r[0] not in required, r[2] + r[3] == 0, r[0])):
                if locale in required or missing or broken or len(rows) <= 40:
                    out.write('| %s | %d | %d | %d | %s |\n' % (locale, done, missing, broken, 'yes' if locale in required else ''))
    return 1 if failed else 0


if __name__ == '__main__':
    sys.exit(main())
