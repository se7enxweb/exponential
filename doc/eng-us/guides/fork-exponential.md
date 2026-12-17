# Forking the official Exponential repositories with fork-exponential

**fork-exponential** is a command line tool, written in PHP, that forks the official Exponential repositories
into an account or organization of your own, on GitHub, GitLab (gitlab.com or self-hosted), Gitea or Forgejo, keeps
those copies in sync with upstream and shows how far each one has moved. This guide explains why you might want such
forks, how to install the tool, how to make and maintain the forks, which token it needs and what the license asks
of you.

This page describes fork-exponential 0.5.0. The tool is under active development, so later releases may add
commands and options; its README and its documentation always list the current ones.

| Item | Value |
|---|---|
| Source and releases | https://github.com/se7enxweb/fork-exponential |
| Composer package | `se7enxweb/fork-exponential` (Packagist) |
| Single file | `fork-exponential.phar` in every GitHub release, with a `.sha256` checksum |
| Requirements | PHP 8.0 to 8.6 with the `curl` and `json` extensions; git 2.31 or later for the git engine; no other runtime dependency |
| Commands | `list`, `fork`, `sync`, `status`, `validate`, `doctor`, `completion`, `help`; `--dry-run` and `--json` on every command |
| Forges | GitHub and GitLab in any direction (gitlab.com or self-hosted); Gitea and Forgejo as targets (since 0.4.0) |
| Repository list | `data/official-repos.json`: 208 public repositories in 9 groups, 61 of them required by a working installation |
| License | GNU General Public License v2.0 or later |

## Contents

1. [Why fork](#why-fork)
2. [Install](#install)
3. [Quick start](#quick-start)
4. [Choosing repositories](#choosing-repositories)
5. [Any direction: GitHub, GitLab, Gitea, Forgejo](#any-direction-github-gitlab-gitea-forgejo)
6. [The official repository groups](#the-official-repository-groups)
7. [Options](#options)
8. [Authentication and token scopes](#authentication-and-token-scopes)
9. [Keeping forks in sync](#keeping-forks-in-sync)
10. [Output and exit codes](#output-and-exit-codes)
11. [Licensing](#licensing)
12. [Related pages](#related-pages)

## Why fork

Exponential is spread over many repositories: the kernel, its kernel libraries, extensions, themes, clients, apps,
documentation and infrastructure. Copies of them under your own account are useful when you:

- **work in your own organization**: your team changes, reviews and releases code in repositories you control,
  with your own branch rules, CI and access, and sends fixes back upstream as pull requests;
- **keep mirrors**: a copy of everything a deployment needs, on GitHub or on your own GitLab, Gitea or Forgejo
  server, so that builds and installations keep working from repositories you control;
- **maintain Exponential for the long term**: a customer platform that has to be kept for many years needs its
  own copy of every package it runs on, kept current with upstream and with a clear view of what differs.

Forking dozens of repositories by hand is slow and easy to get wrong. fork-exponential knows the official list and
forks exactly the part you need in one command, then keeps it current with another.

## Install

With Composer, globally:

```bash
composer global require se7enxweb/fork-exponential
fork-exponential --version
```

As a single PHAR from the GitHub release:

```bash
curl -LO https://github.com/se7enxweb/fork-exponential/releases/latest/download/fork-exponential.phar
php fork-exponential.phar --version
```

From a clone (no `composer install` needed to run it):

```bash
git clone https://github.com/se7enxweb/fork-exponential.git
fork-exponential/bin/fork-exponential --version
```

## Quick start

```bash
export GITHUB_TOKEN=...            # or GH_TOKEN, or be signed in with `gh auth login`

fork-exponential list                                         # every official repository, by group
fork-exponential list --group=kernel --required               # what a working install needs from the kernel group
fork-exponential fork --required --target=my-org --dry-run    # see the plan, change nothing
fork-exponential fork --required --target=my-org              # make the forks
fork-exponential status --required --target=my-org            # commits ahead of and behind upstream
fork-exponential sync --required --target=my-org              # merge upstream into each fork's default branch
```

Replace `my-org` with your organization or your own user name. A dry run prints one line per repository, for
example:

```text
DRY  se7enxweb/expui - would fork to my-org/expui
PASS: fork 1 planned
```

## Choosing repositories

`fork`, `sync` and `status` act on a selection. Nothing is selected by default; forking everything has to be
asked for with `--all`.

- Name the repositories: `fork-exponential fork ezfind expui --target=my-org`
- By group: `--group=kernel,extensions`
- Only what a working installation needs: `--required` (combines with `--group`)
- Everything: `--all`
- Leave some out: `--exclude=a,b`

More examples:

```bash
# The kernel group and the extensions, but not ezoracle, into an organization
fork-exponential fork --group=kernel,extensions --exclude=ezoracle --target=my-org

# Everything into your own account, with an "exp-" prefix, default branches only
fork-exponential fork --all --target=my-user --prefix=exp- --default-branch-only
```

## Any direction: GitHub, GitLab, Gitea, Forgejo

Since 0.4.0 the source (where the originals are read from) and the target (where the copies go) can each be GitHub
or GitLab, gitlab.com or self-hosted; Gitea and Forgejo work as targets.

| Source to target | `fork` | `sync` |
|---|---|---|
| GitHub to GitHub | real fork | merge-upstream after a divergence check; git engine on request |
| GitHub to GitLab | project imported from GitHub, pull mirroring requested | mirror update (GitLab Premium/Ultimate), else the git engine |
| GitLab to GitLab, same host | GitLab fork | git engine |
| GitLab to GitLab, other host | imported project with pull mirroring | mirror update, else the git engine |
| GitLab to GitHub | new repository, filled with `git push` (all branches and tags) | git engine |
| GitHub or GitLab to Gitea/Forgejo | pull mirror | mirror update |

Options: `--source-forge=github|gitlab`, `--source-url=<https address>` (GitLab, default `https://gitlab.com`),
`--source-owner=<account or group>` (default `se7enxweb`); `--forge=github|gitlab|gitea|forgejo`,
`--forge-url=<https address>`, `--target=<account or group>`.

```bash
# GitHub -> self-hosted GitLab, then keep it current
GITLAB_TOKEN=... fork-exponential fork --required --forge=gitlab --forge-url=https://git.example.com --target=exponential
GITLAB_TOKEN=... fork-exponential sync --required --forge=gitlab --forge-url=https://git.example.com --target=exponential

# GitLab -> GitHub
fork-exponential fork --group=kernel --source-forge=gitlab --source-url=https://git.example.com --source-owner=exponential --target=my-org

# Two-way re-sync of your own pair: GitHub my-org and GitLab my-group, both ways
fork-exponential sync --all --source-owner=my-org --forge=gitlab --target=my-group --two-way
```

More on each forge: [docs/forges.md](https://github.com/se7enxweb/fork-exponential/blob/main/docs/forges.md).

## The official repository groups

The tool reads the official list from `data/official-repos.json`. It names every public repository of the
se7enxweb account that belongs to Exponential, with its group, description, default branch and whether a working
installation requires it. The list was built from the `require` section of the kernel's `composer.json`, the
Officially Supported list of Exponential packages, the list of official Exponential clients and the public,
non-archived repositories of the account. Private repositories are never listed.

| Group | Contents | Repositories | Required |
|---|---|---:|---:|
| `kernel` | the kernel and its kernel libraries | 24 | 20 |
| `extensions` | extensions | 76 | 35 |
| `themes` | themes and site packages | 9 | 5 |
| `clients` | clients and connectors | 65 | 0 |
| `apps` | apps | 3 | 0 |
| `tools` | tools | 3 | 0 |
| `docs` | documentation | 9 | 0 |
| `infrastructure` | infrastructure | 9 | 1 |
| `distributions` | ready-to-run starters and platform distributions | 10 | 0 |

The full list, repository by repository:
[docs/official-repositories.md](https://github.com/se7enxweb/fork-exponential/blob/main/docs/official-repositories.md).
`fork-exponential list --json` prints the same data for scripts, and `--data=<file>` uses another list in the same
format.

## Options

- `--target=<login>`: the organization or user account that receives the forks. A user target must be your own
  account; GitHub does not let you fork into another user's account.
- `--prefix=<p>`, `--suffix=<s>`: name the forks `<p><name><s>` instead of `<name>`.
- `--default-branch-only` (`fork`): copy only the default branch.
- `--dry-run`: read what exists and print the plan, change nothing. Works without a token (it then cannot check
  which forks already exist).
- `--json`: one JSON document on standard output, for scripts.
- `--data=<file>`: use another repository list in the same format; `fork-exponential validate` checks a list
  against its schema.
- `--concurrency=<n>`: how many reads run at once (1 to 32, default 8). Writes always run one at a time.
- `--max-wait=<seconds>`: the longest the tool waits for a GitHub rate limit to reset (default 300).
- `-i` (`--interactive`): pick groups from a menu and confirm before `fork` or `sync` changes anything; `-y`
  (`--yes`) skips the question.
- `-q`, `-v`, `-vv` and `--log-file=<file>`: less or more diagnostics on standard error, or as JSON lines in a
  file; tokens are never logged.

`fork` skips forks that already exist, so running it again is safe. `fork-exponential help <command>` shows the
usage of each command, and `fork-exponential completion bash|zsh|fish` prints a shell completion script.

## Authentication and token scopes

The token is read from `GITHUB_TOKEN`, then `GH_TOKEN`, then `gh auth token` (the GitHub CLI). It is only sent in
the `Authorization` header to `api.github.com`; the tool never prints or logs it. There is deliberately no
`--token` option, because command-line arguments are visible to other users of the machine.

- **Classic personal access token**: `public_repo` covers `fork`, `sync` and `status` for the public official
  repositories. Forking into an organization also needs permission to create repositories there.
- **Fine-grained token**: resource owner is the target account or organization; repository permissions
  *Administration: read and write* (creating forks), *Contents: read and write* (syncing) and *Metadata: read*.
- **GitHub CLI**: the default `gh auth login` scopes are enough.

Before `fork` changes anything it checks the token's scopes, and `fork-exponential doctor` shows the token kind,
account, scopes and remaining rate limit (never the token).

Other forges: a GitLab target reads `GITLAB_TOKEN` (scope `api`, plus `write_repository` for the git engine), a
GitLab source `GITLAB_SOURCE_TOKEN`, otherwise `glab`; Gitea reads `GITEA_TOKEN` and Forgejo `FORGEJO_TOKEN`. Every
token only goes to its own host, also for git, and never on the command line or in a URL.

`list` and `--dry-run` work without any token. Details:
[docs/authentication.md](https://github.com/se7enxweb/fork-exponential/blob/main/docs/authentication.md) and
[docs/security.md](https://github.com/se7enxweb/fork-exponential/blob/main/docs/security.md).

## Keeping forks in sync

`status` shows how many commits each copy is ahead of and behind upstream. `sync` brings each copy up to date. For
a GitHub fork it first checks for divergence and then uses GitHub's merge-upstream function; a fork that has
diverged is refused unless `--merge` is given, and a fork that is already current costs no write.

For every other pair, and on request (`--engine=git`), the git engine fetches the source and the copy and
classifies every branch as up to date, fast-forward, copy ahead or diverged. Only safe moves are pushed, always
with `--force-with-lease` against the commit just seen:

- a fast-forward is pushed to the copy, a missing branch is created and missing tags are copied;
- a copy that is ahead is left alone, unless `--two-way` pushes it back to the source (a pair you own, for example
  your GitHub copy and your GitLab copy);
- diverged history is never overwritten: that repository fails and the result says how many commits are only on
  each side; `--force-with-lease` replaces the copy's branch with the source's;
- every result says what moved, for example `main 1a2b3c4..5d6e7f8 (+5)`.

`--all-branches` syncs every branch of the source instead of the default branch, and `status --engine=git` counts
commits on both sides for any pair.

```bash
fork-exponential status --all --target=my-org
fork-exponential sync --all --target=my-org
```

To keep forks current automatically, run `sync` on a schedule, for example nightly in CI, and let the job fail
when a fork has a conflict:

```bash
fork-exponential sync --all --target=my-org --json > sync.json
```

## Output and exit codes

Every repository gets one line: `PASS`, `SKIP` (already forked, or no fork to sync), `DRY` (dry run) or `FAIL`,
followed by a `PASS:` or `FAIL:` summary line.

| Exit code | Meaning |
|---|---|
| 0 | Everything succeeded (or was skipped). |
| 1 | At least one repository failed; the others were processed. |
| 2 | Usage error: unknown command or option, group, repository name, or an invalid repository list. |
| 3 | No token, or the forge refused it. |
| 4 | The rate limit is used up for longer than `--max-wait`; the run stops and reports what it did. |
| 5 | The forge could not be reached, or kept failing after the retries. |
| 70 | Internal error: please report it. |

## Licensing

A fork is a copy of the repository with its full history, under the same license. Most of Exponential is licensed
under the GNU General Public License, version 2 or later; some repositories use another license, so check the
`LICENSE` file of each fork. For GPL code, forking is always allowed. If you distribute modified versions,
including shipping them to customers, you must:

- keep the license and the copyright notices;
- license your changes under the GPL as well;
- make the source available to everyone you distribute it to. A public fork on GitHub covers this point.

A fork is your project, not the official one. If you publish changes, say so in the fork's README so that users
know where to report issues.

## Related pages

- fork-exponential on GitHub: https://github.com/se7enxweb/fork-exponential
- The official repository list: https://github.com/se7enxweb/fork-exponential/blob/main/docs/official-repositories.md
- The eZpedia article on fork-exponential: https://ezpedia.exponential.earth/en/exp/fork-exponential
- Forking the official repositories on doc.exponential.earth: https://doc.exponential.earth/exponential/6/technical-manual/installation/forking-the-official-repositories
- [Contributing to Exponential Components](contributing-to-expcomponents.md)
