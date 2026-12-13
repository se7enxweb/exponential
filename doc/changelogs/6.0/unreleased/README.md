# Changelog fragments of pull requests

A pull request does not edit the release's changelog (`doc/changelogs/6.0/6.0.15.md`, the file of the highest
version in `doc/changelogs/6.0/`). It adds its section as a file of its own in this directory instead:
`doc/changelogs/6.0/unreleased/<branch-name>.md`, holding exactly the section it would have appended:

```markdown
## <date>: <what changed, as one sentence>

### Fixed

- Fixed: ...
```

Every pull request used to append to the same last line of the changelog, so each merge left all the others in
conflict. A new file never conflicts.

After the merge, the Manifest workflow on `main` runs `./console exp:changelog fold`: it appends every fragment to the
release's changelog in the order `main` received them, one blank line apart, removes the fragments and commits the
result on its own. `./console exp:changelog list` shows the fragments waiting and where they go.

This README and files starting with `.` are never folded. The help viewer does not show this directory.
See [the quality checks](../../../eng-us/features/6.0/quality-checks.md#changelog-fragments).
