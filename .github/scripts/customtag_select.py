#!/usr/bin/env python3
"""Chooses what the custom tag library workflow (customtags.yml) tests.

A pull request tests only the families its change touches; any other run (main, the nightly schedule, a manual
run) tests the whole library. A change to the shared parts of the system (the registry, the base templates, the
shared style sheet, the rich text handlers, the tests themselves) also tests the whole library.

  customtag_select.py [--base <commit>] [--all] [--tags-per-shard 300] [--max-shards 8] [--github-output <file>]

Without --base (or with --all) every family is chosen. The answer is printed as JSON and, with --github-output,
written as the step outputs families, family_list, run, shards, tag_count, reason, translation_scope (all or tags)
and changed_tags (the tags whose sections the change adds or changes; their translations are checked; a change to
a translation catalogue checks every tag's).

Families come from the library tags' Family= in settings/content.ini (of the change and of the base, so a family
whose tags were removed is tested too). Files are mapped to families like this:

  settings/content.ini                                  the families of every tag section that changed
  design/*/templates/content/datatype/*/ezxmltags/[<output>/]<tag>.tpl   the family of <tag>
  design/*/templates/content/datatype/*/ezxmltags/customtag/<family>_*.tpl   <family> (a family's helper template)
  design/*/stylesheets/customtags/<family>.css          <family>
  tests/tests/kernel/classes/customtags/expCustomTag<Family>...Test.php   <family> (a family's own tests)
  design/*/javascript/customtags/<file>.js              the families of the tags that list the file, else all
  kernel/classes/customtags/, the base templates (ezxmltags/customtag/), customtags.css, the rich text handlers,
  the tests and this workflow                           all
"""

import argparse
import json
import math
import os
import re
import subprocess
import sys

CONTENT_INI = 'settings/content.ini'

# A change below one of these tests the whole library
SHARED = (
    'kernel/classes/customtags/',
    'kernel/customtag/',
    'kernel/classes/datatypes/ezxmltext/',
    'extension/ezoe/ezxmltext/',
    'tests/tests/kernel/classes/customtags/',
    'tests/tests/kernel/classes/xmltext/',
    'tests/customtags/',
    '.github/workflows/customtags.yml',
    '.github/scripts/customtag_',
    'phpunit.xml',
)
TEMPLATE = re.compile(r'^design/[^/]+/(?:override/)?templates/content/datatype/[^/]+/ezxmltags/(?:(email|print|feed|api|customtag)/)?([A-Za-z0-9_]+)\.tpl$')
FAMILY_CSS = re.compile(r'^design/[^/]+/stylesheets/customtags/([a-z0-9_]+)\.css$')
SHARED_CSS = re.compile(r'^design/[^/]+/stylesheets/customtags\.css$')
FAMILY_TEST = re.compile(r'^tests/tests/kernel/classes/customtags/expCustomTag([A-Z][a-z]+)[A-Za-z]*Test\.php$')
TRANSLATION = re.compile(r'^share/translations(?:-customtags)?/[^/]+/translation\.ts$')
SCRIPT = re.compile(r'^design/[^/]+/javascript/customtags/([A-Za-z0-9_.-]+\.js)$')


def sections(text):
    """content.ini as section name => list of its lines (comments and blank lines left out)."""
    out = {}
    current = None
    for raw in text.splitlines():
        line = raw.strip()
        if not line or line.startswith('#'):
            continue
        match = re.match(r'^\[([^\]]+)\]$', line)
        if match:
            current = match.group(1).strip()
            out.setdefault(current, [])
            continue
        if current is not None:
            out[current].append(line)
    return out


def value(lines, key):
    for line in lines:
        if line.startswith(key + '='):
            return line[len(key) + 1:].strip()
    return None


def library(blocks):
    """Library tags (a section with Label=) as name => family."""
    out = {}
    for name, lines in blocks.items():
        if name == 'CustomTagSettings':
            continue
        label = value(lines, 'Label')
        if label:
            out[name] = (value(lines, 'Family') or 'general').lower()
    return out


def git(*args):
    return subprocess.run(('git',) + args, check=True, capture_output=True, text=True).stdout


def read_base(base):
    try:
        return git('show', base + ':' + CONTENT_INI)
    except subprocess.CalledProcessError:
        return ''


def changed_tags(head_text, base_text):
    """The library tags whose section the change adds or changes (not those it removes)."""
    if base_text is None:
        return None
    head = sections(head_text)
    base = sections(base_text)
    return sorted(name for name in library(head) if head.get(name) != base.get(name))


def choose(head_text, base_text, changed):
    head = sections(head_text)
    head_library = library(head)
    if base_text is None:
        return set(head_library.values()), True, 'every family (not a pull request)'
    base = sections(base_text)
    base_library = library(base)
    family_of = dict(base_library)
    family_of.update(head_library)
    families = set()
    reasons = []

    for path in changed:
        match = FAMILY_TEST.match(path)
        if match and match.group(1).lower() in set(family_of.values()):
            families.add(match.group(1).lower())
            reasons.append(path)
            continue
        if path.startswith(SHARED) or SHARED_CSS.match(path):
            return set(family_of.values()), True, 'every family (a shared part changed: %s)' % path
        if path == CONTENT_INI:
            for name in set(head) | set(base):
                if head.get(name) != base.get(name):
                    if name == 'CustomTagSettings':
                        continue
                    if name in family_of:
                        families.add(family_of[name])
            reasons.append(path)
            continue
        match = TEMPLATE.match(path)
        if match:
            if match.group(1) == 'customtag':
                # a helper template of one family (customtag/<family>_*.tpl), else a base template of every tag
                prefix = match.group(2).split('_', 1)[0]
                if '_' in match.group(2) and prefix in set(family_of.values()):
                    families.add(prefix)
                    reasons.append(path)
                    continue
                return set(family_of.values()), True, 'every family (a base template changed: %s)' % path
            if match.group(2) in family_of:
                families.add(family_of[match.group(2)])
                reasons.append(path)
            continue
        match = FAMILY_CSS.match(path)
        if match:
            if match.group(1) in set(family_of.values()):
                families.add(match.group(1))
                reasons.append(path)
                continue
            return set(family_of.values()), True, 'every family (a style sheet of no family changed: %s)' % path
        match = SCRIPT.match(path)
        if match:
            users = [name for name, lines in head.items() if name in family_of
                     and any(line.startswith('JavaScript[') and match.group(1) in line for line in lines)]
            if not users:
                return set(family_of.values()), True, 'every family (a shared script changed: %s)' % path
            families.update(family_of[name] for name in users)
            reasons.append(path)
    if not reasons:
        return families, False, 'no custom tag change'
    reasons = sorted(set(reasons))
    return families, False, 'the families of %d changed file(s), e.g. %s' % (len(reasons), ', '.join(reasons[:3]))


def main():
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('--base', help='the commit the change is compared with (a pull request\'s base)')
    parser.add_argument('--all', action='store_true', help='choose every family')
    parser.add_argument('--tags-per-shard', type=int, default=300)
    parser.add_argument('--max-shards', type=int, default=8)
    parser.add_argument('--github-output', help='the file of $GITHUB_OUTPUT')
    args = parser.parse_args()

    with open(CONTENT_INI, encoding='utf-8') as handle:
        head_text = handle.read()
    if args.all or not args.base:
        families, everything, reason = choose(head_text, None, [])
        tags = None
    else:
        changed = [line for line in git('diff', '--name-only', args.base, 'HEAD').splitlines() if line]
        base_text = read_base(args.base)
        families, everything, reason = choose(head_text, base_text, changed)
        tags = changed_tags(head_text, base_text) if CONTENT_INI in changed else []
        if any(TRANSLATION.match(path) for path in changed):
            tags = None   # a catalogue changed: check every tag's strings (seconds)

    head_library = library(sections(head_text))
    tag_count = sum(1 for family in head_library.values() if family in families)
    shard_count = max(1, min(args.max_shards, math.ceil(tag_count / max(1, args.tags_per_shard))))
    answer = {
        'families': 'all' if everything else ','.join(sorted(families)),
        'family_list': sorted(families),
        'run': tag_count > 0,
        'shards': ['%d/%d' % (n, shard_count) for n in range(1, shard_count + 1)],
        'tag_count': tag_count,
        'reason': reason,
        # the tags whose translations the change must bring: None = the whole library (not a pull request)
        'changed_tags': tags,
    }
    print(json.dumps(answer, indent=2))
    if args.github_output:
        with open(args.github_output, 'a', encoding='utf-8') as out:
            for key in ('families', 'reason'):
                out.write('%s=%s\n' % (key, answer[key]))
            out.write('family_list=%s\n' % json.dumps(answer['family_list']))
            out.write('shards=%s\n' % json.dumps(answer['shards']))
            out.write('run=%s\n' % ('true' if answer['run'] else 'false'))
            out.write('tag_count=%d\n' % tag_count)
            out.write('translation_scope=%s\n' % ('all' if tags is None else 'tags'))
            out.write('changed_tags=%s\n' % ('' if tags is None else ','.join(tags)))
    return 0


if __name__ == '__main__':
    sys.exit(main())
