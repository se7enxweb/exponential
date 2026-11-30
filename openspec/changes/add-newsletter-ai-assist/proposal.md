# Proposal

Redmine: to be created. Until then this change has no ticket number; the link will be
`https://pm.team.in-mv.com/issues/<n>` once the ticket exists.
Meant for upstream (se7enxweb). The code lands in the package `se7enxweb/cjw_newsletter`; this change is the plan.
Written for any Exponential installation.
No dependency. It uses the extension `expai` when it is installed and active, and reads the field marks of
`add-ai-field-provenance` when expai carries them; without expai every AI part is absent and nothing fails.

## Why

cjw_newsletter already tests subject lines: an A/B test sends a sample of the list each subject and the best one
goes to the rest. The test is only as good as the subjects an editor thinks of, and writing three good
alternatives under time pressure is exactly where editors give up and test nothing. The edition text has the same
problem one level down: tone and wording are adjusted by hand, and the last look before sending is a manual one —
a missing unsubscribe link, an image without alternative text, a link the link check already reported as broken or
a subject that is cut off on a phone are found by readers, not by the editor.

expai can propose and review text under the site's AI rules (master switch, model permissions, data policy, limits,
usage log). What is missing is the place where it meets the newsletter: the send form, where the subject variants are
entered and the edition is about to go out.

## What Changes

- **Subject proposals for the A/B test**: on the send form, an editor asks the AI for subject proposals for the
  edition. The proposals are listed, marked "AI — check", and none is used until the editor picks it: "Use" puts a
  proposal into an empty subject variant of the test. A subject the editor typed is never replaced. The A/B test then
  runs as it does today. A variant that came from a proposal unchanged is recorded as such and shown that way in the
  A/B report.
- **Copy check before sending**: the send form shows the result of a check of the edition as it will be sent:
  subject length, preheader length (when the skin marks a preheader), unsubscribe link present, configured legal
  texts present, images without alternative text, empty links, links the site's link check reported as broken,
  wording hints that often trigger spam filters (subject in capitals, many exclamation marks, images without text),
  and fields that still carry an unchecked AI mark. These checks need no AI and work without expai.
- **AI review on request**: an editor can ask the AI to review the edition's text for spelling, grammar, tone and
  spam-prone wording. The findings are shown as hints with a suggestion; nothing is written into the edition.
- **Warnings, not a gate**: every finding is a warning by default. An administrator may name checks that block the
  send; a test send is never blocked.
- **Tone on request**: the edition and its articles are content objects; expai's existing field actions (Rewrite,
  More formal, More casual) already work on their text fields in the edit form, under the "AI — check" mark of
  `add-ai-field-provenance`. The package adds one preset "Newsletter tone" for the edition and article text fields,
  whose instruction is the site's tone guide; the same guide steers the subject proposals and the review.
- **No subscriber data reaches the AI service**: what is sent is the edition's own content as rendered for the send,
  before any subscriber's values are put in — placeholders stay placeholders. No address, name, interest, statistic
  or list member is ever part of a request.

## Capabilities

### New Capabilities
- `newsletter/ai-subject-proposals`: asking for subject proposals, choosing them for the A/B test, recording which
  variants came from a proposal.
- `newsletter/copy-check`: the rule checks of an edition before sending, the AI review on request, which checks block.
- `newsletter/ai-tone`: the tone guide and the newsletter tone preset on the edition and article text fields.

### Modified Capabilities
- none in this repository's specs.

## Impact

- Package `se7enxweb/cjw_newsletter`: a send form part and a small script for the send page (admin4 and standard
  design), a JSON view for the two AI requests, an extension point handler (send form validation and storing), a
  rule checker, an adapter to expai, one column on the A/B variant table with the package's schema upgrade, settings
  in `cjw_newsletter.ini` and a settings file for expai, documentation.
- No change to expai, to the kernel or to this repository's code; the `composer.json` constraint is raised once the
  release exists, and the change is archived then.

## Out of scope

- Layout blocks for editions (composing an edition from Layout blocks needs mail-safe rendering of every block):
  `add-newsletter-layout-editions`, no ticket yet.
- Sending editions through expqueue (`add-newsletter-queue-delivery`) and the GraphQL subscription API
  (`add-newsletter-graphql`).
- Writing or changing the edition's own subject (variant A) from the send form: that is the edition's title, edited
  in the edit form, where expai's presets already offer "Suggest title".
- Using past A/B results or statistics in the request.
- A spell checker without AI, and live HTTP checks of links from the send form (the site's link check cronjob stays
  the source of "broken").
- A preheader field for editions; the check only measures one when a skin marks it.
