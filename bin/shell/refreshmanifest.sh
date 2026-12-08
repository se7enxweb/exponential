#!/usr/bin/env sh
# @description Refresh share/filelist.md5 for the files changed since the manifest last changed, check it, and optionally commit and push it
# @long-description The step the Manifest workflow (.github/workflows/manifest.yml) runs on main after every merge, and the dry run of that step for anyone who wants to see what it would change. It runs php bin/php/checkmanifest.php --refresh (rewrite the checksums of listed files, drop the lines of removed files, list the files added since the last manifest commit that the manifest covers) and then checkmanifest.php --all, which must pass.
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

if [ "$mode" = push ]; then
    git config user.name 'github-actions[bot]'
    git config user.email '41898282+github-actions[bot]@users.noreply.github.com'
fi

attempt=1
while :; do
    if [ -n "${BASE:-}" ]; then
        "$PHP" bin/php/checkmanifest.php --refresh --base="$BASE" || exit 1
    else
        "$PHP" bin/php/checkmanifest.php --refresh || exit 1
    fi
    "$PHP" bin/php/checkmanifest.php --all || exit 1

    if git diff --quiet -- "$MANIFEST"; then
        echo "refreshmanifest: $MANIFEST is current, nothing to commit"
        exit 0
    fi
    if [ "$mode" = dry ]; then
        git --no-pager diff --stat -- "$MANIFEST"
        echo "refreshmanifest: dry run, $MANIFEST refreshed in the working tree only (git diff $MANIFEST; git checkout -- $MANIFEST to undo)"
        exit 0
    fi

    short=$(git rev-parse --short HEAD)
    git commit -q -m "Updated: share/filelist.md5 for the files changed in $short" -- "$MANIFEST" || exit 1
    git --no-pager log -1 --format='refreshmanifest: committed %h %s'
    if [ "$mode" = commit ]; then
        exit 0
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
