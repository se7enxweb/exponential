#!/usr/bin/env sh
# @description Refresh share/filelist.md5 for the files changed since the manifest last changed, check it, and optionally commit and push it
# @long-description The step the Manifest workflow (.github/workflows/manifest.yml) runs on main after every merge, and the dry run of that step for anyone who wants to see what it would change. It runs php bin/php/checkmanifest.php --refresh (rewrite the checksums of listed files, drop the lines of removed files, list the files added since the last manifest commit that the manifest covers) and then checkmanifest.php --all, which must pass. With WAVES=1 it regenerates and commits the translation waves pages first.
#
# Usage:
#   sh bin/shell/refreshmanifest.sh            dry run: refresh the working tree's manifest, check it and
#                                              show the change; nothing is committed
#   sh bin/shell/refreshmanifest.sh --commit   also commit share/filelist.md5 on its own (main, before a release)
#   sh bin/shell/refreshmanifest.sh --push     CI only (GITHUB_ACTIONS=true): commit as github-actions[bot] and
#                                              push to origin main; when the push is rejected because main moved
#                                              on, start again from the newest main (3 attempts)
#
# Environment: BASE=<rev> lists the files added in <rev>..HEAD instead of those added since the last commit that
# changed the manifest; PHP (default php), REMOTE (default origin), BRANCH (default main).
# CHANGELOG=1 first folds the changelog fragments of merged pull requests (doc/changelogs/<series>/unreleased/*.md) into
# the release's changelog (php bin/php/console exp:changelog fold, no database) and, unless dry, commits that on its
# own as "Updated: changelog fragments folded for the changes in <short sha>"; a dry run only lists them.
# WAVES=1 first regenerates the translation waves pages (php bin/php/console exp:i18n waves, no database; needs the
# Composer dependencies) and, unless dry, commits them on their own as "Updated: translation waves for the changes in
# <short sha>", so the manifest refreshed after it carries their new checksums. The Manifest workflow sets it.
#
# Exit status: 0 the manifest is current (changed or not), 1 the refresh, the check, the commit or the push failed.
#
# Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved. Licensed under the GNU General Public License v2.0 (or any later version).

set -u
cd "$(git rev-parse --show-toplevel)" || exit 1

PHP=${PHP:-php}
REMOTE=${REMOTE:-origin}
BRANCH=${BRANCH:-main}
MANIFEST=share/filelist.md5
WAVES_PAGES='doc/eng-us/translation-waves.md doc/ger-de/uebersetzungswellen.md'
CHANGELOGS=doc/changelogs

mode=dry
case "${1:-}" in
    '') ;;
    --commit) mode=commit ;;
    --push) mode=push ;;
    *) echo "Usage: sh bin/shell/refreshmanifest.sh [--commit | --push]" >&2; exit 1 ;;
esac

if [ "$mode" = push ] && [ "${GITHUB_ACTIONS:-}" != true ]; then
    echo "refreshmanifest: --push resets the checkout to $REMOTE/$BRANCH and runs in CI only; use --commit locally" >&2
    exit 1
fi
if [ "$mode" != dry ] && ! git diff --quiet -- "$MANIFEST"; then
    echo "refreshmanifest: $MANIFEST has uncommitted changes; commit or drop them first" >&2
    exit 1
fi
# shellcheck disable=SC2086
if [ "${WAVES:-}" = 1 ] && [ "$mode" != dry ] && ! git diff --quiet -- $WAVES_PAGES; then
    echo "refreshmanifest: the translation waves pages have uncommitted changes; commit or drop them first" >&2
    exit 1
fi

if [ "${CHANGELOG:-}" = 1 ] && [ "$mode" != dry ] && [ -n "$(git status --porcelain -- "$CHANGELOGS")" ]; then
    echo "refreshmanifest: $CHANGELOGS has uncommitted changes; commit or drop them first" >&2
    exit 1
fi

if [ "$mode" = push ]; then
    git config user.name 'github-actions[bot]'
    git config user.email '41898282+github-actions[bot]@users.noreply.github.com'
fi

attempt=1
while :; do
    # the commit both messages name: the newest main, before this run commits anything on top of it
    short=$(git rev-parse --short HEAD)

    # The changelog fragments first: the waves pages and the manifest below must see the folded changelog
    if [ "${CHANGELOG:-}" = 1 ]; then
        if [ "$mode" = dry ]; then
            "$PHP" bin/php/console exp:changelog fold --dry-run --allow-root-user || exit 1
        else
            "$PHP" bin/php/console exp:changelog fold --allow-root-user || exit 1
            if [ -n "$(git status --porcelain -- "$CHANGELOGS")" ]; then
                git add -A -- "$CHANGELOGS" || exit 1
                git commit -q -m "Updated: changelog fragments folded for the changes in $short" -- "$CHANGELOGS" || exit 1
                git --no-pager log -1 --format='refreshmanifest: committed %h %s'
            else
                echo "refreshmanifest: no changelog fragments to fold"
            fi
        fi
    fi

    # The translation waves first: the manifest refreshed below must carry the checksums of the regenerated pages
    if [ "${WAVES:-}" = 1 ]; then
        "$PHP" bin/php/console exp:i18n waves --allow-root-user || exit 1
        # shellcheck disable=SC2086
        if git diff --quiet -- $WAVES_PAGES; then
            echo "refreshmanifest: the translation waves pages are current"
        elif [ "$mode" = dry ]; then
            # shellcheck disable=SC2086
            git --no-pager diff --stat -- $WAVES_PAGES
        else
            # shellcheck disable=SC2086
            git commit -q -m "Updated: translation waves for the changes in $short" -- $WAVES_PAGES || exit 1
            git --no-pager log -1 --format='refreshmanifest: committed %h %s'
        fi
    fi

    if [ -n "${BASE:-}" ]; then
        "$PHP" bin/php/checkmanifest.php --refresh --base="$BASE" || exit 1
    else
        "$PHP" bin/php/checkmanifest.php --refresh || exit 1
    fi
    "$PHP" bin/php/checkmanifest.php --all || exit 1

    if git diff --quiet -- "$MANIFEST"; then
        echo "refreshmanifest: $MANIFEST is current, nothing to commit"
        # a translation waves commit made above still has to reach the remote
        if [ "$mode" != push ] || [ "$(git rev-parse HEAD)" = "$(git rev-parse "$REMOTE/$BRANCH")" ]; then
            exit 0
        fi
    elif [ "$mode" = dry ]; then
        git --no-pager diff --stat -- "$MANIFEST"
        echo "refreshmanifest: dry run, $MANIFEST refreshed in the working tree only (git diff $MANIFEST; git checkout -- $MANIFEST to undo)"
        exit 0
    else
        git commit -q -m "Updated: share/filelist.md5 for the files changed in $short" -- "$MANIFEST" || exit 1
        git --no-pager log -1 --format='refreshmanifest: committed %h %s'
        if [ "$mode" = commit ]; then
            exit 0
        fi
    fi

    if git push "$REMOTE" "HEAD:refs/heads/$BRANCH"; then
        exit 0
    fi
    if [ "$attempt" -ge 3 ]; then
        echo "refreshmanifest: the push to $REMOTE $BRANCH failed $attempt times" >&2
        exit 1
    fi
    attempt=$((attempt + 1))
    echo "refreshmanifest: the push was rejected; refreshing again on top of the newest $BRANCH (attempt $attempt)"
    git fetch -q "$REMOTE" "$BRANCH" || exit 1
    git reset -q --hard FETCH_HEAD || exit 1
done
