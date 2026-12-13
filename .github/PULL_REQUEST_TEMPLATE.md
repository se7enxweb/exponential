## What this pull request changes

<!-- What it changes and why. Link the issue it fixes, if there is one. -->

## Checklist

- [ ] **I have signed the Contributor Licensing Agreement (CLA) of the Exponential Foundation and 7x**, or my employer has, and it has been sent to the Exponential Foundation and 7x.
      **I understand that by signing and submitting, I assign the copyright in this contribution to the Exponential Foundation and 7x, which become its owners, and give up control over it:** The Exponential Foundation and 7x may
      use, change, relicense and distribute it in any way, also commercially and under other licenses, without asking
      or paying me, and I cannot withdraw it or set conditions on it.
      A contribution to the core kernel (this repository, se7enxweb/exponential) is merged only once the signed CLA
      has been received. You sign once for all future contributions. How to sign:
      [Copyright assignment (CLA)](../CONTRIBUTING.md#copyright-assignment-cla) and the
      [CLA page](https://share.se7enx.com/community-project/contributor-licensing-agreement-cla).
      Your own custom extensions, site packages and themes are not affected.
- [ ] I am prepared for many review rounds: 7x reviews a pull request in many more rounds than usual, sometimes
      hundreds of revisions, until it is simple to accept ([Code reviews](../CONTRIBUTING.md#code-reviews)).
- [ ] Squashed and rebased onto main (`git fetch origin`, `git rebase -i origin/main`, `git push --force-with-lease`
      to this branch only; see [Code reviews](../CONTRIBUTING.md#code-reviews)).
- [ ] Commit subjects start with `Added: `, `Updated: `, `Fixed: `, `Removed: ` or `Renamed: `.
- [ ] `share/filelist.md5` is left alone: the Manifest workflow refreshes it on `main` after the merge.
- [ ] The changelog section is a file of its own, `doc/changelogs/6.0/unreleased/<branch-name>.md`; the release's
      changelog (`doc/changelogs/6.0/6.0.15.md`) is left alone: the Manifest workflow folds the file into it on `main`
      after the merge ([Changelog fragments](../doc/eng-us/features/6.0/quality-checks.md#changelog-fragments)).
- [ ] The tests pass, and the documentation is updated where the behavior changed.
- [ ] Administration templates carry no `<style>` block or `style=""` attribute
      ([Styling the administration](../doc/eng-us/bc/6.0/admin4-styling.md)).

See [CONTRIBUTING.md](../CONTRIBUTING.md) for the whole procedure.
