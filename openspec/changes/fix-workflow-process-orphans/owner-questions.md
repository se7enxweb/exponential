# Owner questions

Q1. **Which ticket?** No Redmine ticket exists for the kernel defects. Recommendation: one new ticket in project exp
under #16702, opened by you with the PR (task 5.3). If unanswered: the night run implements without a number (code
carries none anyway, it is upstream code) and the AGENTS.md row uses the change key `fix-workflow-process-orphans`.

Q2. **Repair of versions already stranded:** the change only prevents new cases. Versions left pending earlier by the
admin Store have no process any more. Recommendation: the behaviour note's read-only query plus a decision per
version by an editor; no bulk repair CLI (D8). If unanswered: as recommended; a CLI can follow as its own change.

Q3. **Outcome "cancelled, version back to draft" rather than "failed"** (D3) changes what an author sees for a
publication whose approval event was removed: the draft comes back instead of hanging or being published. It matches
a denied approval. Recommendation: keep. If unanswered: as recommended.

Q4. **Scope of the side fix `fetchEventIndexed()`** (D7): the measured note "returns null above 1" holds only for the
MongoDB driver; on the SQL drivers it works. Recommendation: keep the one-line driver-neutral fix in this change with
a regression test that is green on SQL. If you prefer a pure fix change: drop task 4.1 and the last requirement of the
spec.

## Answers (01.12.2026)

- Q1: Redmine #16869 under #16702, opened together with the specification pull request.
- Q2-Q4: open; without an answer the recommendations apply.
