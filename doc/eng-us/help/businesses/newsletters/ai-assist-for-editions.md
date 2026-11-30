---
title: Copy check and AI assist for editions
audience: businesses, editor, admin, sales-marketing
category: business-solutions
order: 55
summary: What cjw_newsletter 5.1.0 adds to the send form of an edition - a copy check with warnings before sending, subject proposals and a text review from the site's AI service, the Newsletter tone action in the edit form - who may use it, what is and is not sent to the AI service, and how an administrator sets it up.
keywords: copy check, AI assist, expai, Exponential Intelligence, subject proposals, A/B subject test, AI review, spelling, tone, spam, newsletter tone, tone guide, BlockingChecks, CopyCheckSettings, AiAssistSettings, AI — check, usage log, privacy, unsubscribe link, alt text, broken links
type: help
---
# Copy check and AI assist for editions

Is the unsubscribe link in? Is the subject too long? Could the AI service suggest a better one? The send form of an
edition answers these questions before anything goes out. This page is for editors who send editions and for the
administrator who sets the feature up. It needs **cjw_newsletter 5.1.0** or later. The AI parts also need the
extension [expai](../../ai-agents/expai/README.md) (Exponential Intelligence).

## Contents

1. [What you see on the send form](#what-you-see-on-the-send-form)
2. [The copy check](#the-copy-check)
3. [Warnings, not a gate](#warnings-not-a-gate)
4. [Subject proposals](#subject-proposals)
5. [Review the text](#review-the-text)
6. [Newsletter tone in the edit form](#newsletter-tone-in-the-edit-form)
7. [What is sent to the AI service](#what-is-sent-to-the-ai-service)
8. [Who may use the AI parts](#who-may-use-the-ai-parts)
9. [Settings for the administrator](#settings-for-the-administrator)
10. [Before you send](#before-you-send)

## What you see on the send form

The send form of an edition (`newsletter/send/<edition node>`) has a **Copy check** card:

- the **copy check**: warnings about the edition as it will be sent. It needs no AI and works on every site;
- **Propose subjects**: subject proposals for the A/B subject test, from the site's AI service;
- **Review the text**: hints about spelling, grammar, tone, spam-prone and unclear wording, from the AI service.

Without expai, or with expai switched off, the AI buttons are not shown and nothing fails. The copy check still runs.

## The copy check

The copy check looks at the edition as it will be sent, in each output format of the list (HTML and text), in the
list's main language. Each warning names the check, the output format and the place. With no warning, the form says
that the copy check found nothing.

| It warns when | Setting (`[CopyCheckSettings]`) |
|---|---|
| No unsubscribe link is in the mail | |
| A required text, such as your imprint, is missing | `RequiredText[]` |
| The subject is longer than recommended | `SubjectRecommendedLength=60` |
| The subject is mostly capitals | `CapitalsShare=0.6` |
| The subject has too many exclamation marks | `MaxExclamationMarks=1` |
| The preheader is missing, empty or too long | `PreheaderClass=`, `PreheaderRecommendedLength=100` |
| An image has no `alt` attribute (`alt=""` for a decorative image is fine) | |
| A link is empty or `#` | |
| A link is broken, as the site's link check last found | |
| A link was not checked yet (a note, not a warning) | |
| The HTML mail is mostly images with little text | `MinTextCharacters=200` |
| A text field still carries the mark **AI — check** | |

"Broken" means what the site's link check cronjob found at its last run, with the time of that run. The send form
itself makes no HTTP requests. Conditional parts of an edition are checked all at once, the safe side before sending.

## Warnings, not a gate

Every warning is a warning: it does not stop the send. An administrator can name checks whose warnings stop a send,
for example the unsubscribe link:

```ini
[CopyCheckSettings]
BlockingChecks[]=unsubscribe_link
```

The send form then refuses to make the send and names the finding. The check ids are in the package's
[ai-assist.md](https://github.com/se7enxweb/cjw_newsletter/blob/5.1.0/doc/ai-assist.md#copy-check).

> **Note**
> A test send is never stopped by the copy check, and the AI review never stops a send.

## Subject proposals

**Propose subjects** asks the AI service for subject lines, five by default. Each proposal is marked **AI — check**.
None is used by itself.

- **Use** puts a proposal into the first empty subject variant (B, C ...) of the A/B subject test and switches the test
  on. A subject you typed is never replaced. Variant A, the edition's own subject, is never touched.
- When every variant holds text, **Use** is not available. Empty a variant first.
- A proposal you use unchanged shows as **AI proposal** in the A/B report. A proposal you edited counts as your own.

How the A/B test chooses a winner does not change
([Writing and sending editions](writing-and-sending-editions.md#ab-subject-tests)).

## Review the text

**Review the text** sends the edition's text in the language you choose and lists hints: spelling, grammar, tone,
spam-prone wording and unclear wording. Each hint shows the passage and a suggestion.

Nothing is changed in the edition and nothing is stored. You decide what to fix, in the edit form.

## Newsletter tone in the edit form

The text fields of editions and articles get the expai action **Newsletter tone** in the edit form. Like every expai
action it only fills the form. Nothing is stored until you store the draft.

Text written this way carries the mark **AI — check** until a person edits it or marks it as checked
([Drafts and human review](../../ai-agents/expai/drafts-and-human-review.md)). The copy check warns about such fields.

The site has **one tone guide**. The administrator sets it once, and the subject proposals and the review use the same
text:

```ini
# settings/override/expai.ini.append.php
[FieldAction_preset_newsletter_tone]
Instruction=Informal, addressing the reader directly. Keep every fact, link and placeholder as it is.
```

The shipped guide is neutral: friendly, clear, direct.

## What is sent to the AI service

Sent:

- the edition's own content as rendered for the send, **before** any subscriber's data is filled in: the subject and
  the text version, with placeholders such as `[[first_name]]` or `[[unsubscribe_url]]` left as they are;
- the list's name, the language and the site's tone guide.

Never sent: an address, a name or any other field of a subscriber, a subscription, an interest, a segment, a statistic
or a list member.

Long editions are cut at `[AiAssistSettings] MaxInputCharacters` (20000 characters by default); the review then says
that it covered only the start. expai's data policy decides whether the edition may go to the model's provider at all.
When it may not, the form says "The AI service may not be used for this edition".

Every request is in expai's usage log as `newsletter:subjects` or `newsletter:review`, with the edition
([The dashboard and the log](../../ai-agents/expai/dashboard-and-log.md)).

## Who may use the AI parts

The AI buttons appear only when all of these are true:

1. expai is installed and active.
2. expai's master switch is on for the siteaccess (`expai.ini [AISettings] Enabled=true`; off by default)
   ([The master switch and the veto hook](../../ai-agents/expai/master-switch-and-veto.md)).
3. `cjw_newsletter.ini [AiAssistSettings] Enabled=enabled` (the default).
4. The editor holds `newsletter/send`, `expai/write` and the permission for the model
   ([Permissions for AI features](../../ai-agents/expai/permissions-for-ai-features.md)).

## Settings for the administrator

Set them in `settings/override/cjw_newsletter.ini.append.php`:

```ini
[AiAssistSettings]
# disabled: never offer the AI parts, even where expai is on
Enabled=enabled
# an expai model alias; empty: the model expai uses for the editor
ExpaiModel=
# subject proposals asked for at a time (1 to 20)
ProposalCount=5
MaxInputCharacters=20000

[CopyCheckSettings]
# disabled: no copy check
Enabled=enabled
RequiredText[]=Example Ltd., 1 Example Street
BlockingChecks[]
```

`Enabled=enabled` relies on expai's own switch, which is off by default. If you want the newsletter to opt in
separately, set `[AiAssistSettings] Enabled=disabled` and enable it only where you want it.

Recurring sends made by a schedule do not pass the send form and are not checked.

## Before you send

- [ ] The copy check shows no warning you have not read.
- [ ] The unsubscribe link and your required texts are in the mail.
- [ ] Every proposal or AI text you kept has been read by a person; no field still shows **AI — check**.
- [ ] A test send to your test group looks right ([Writing and sending editions](writing-and-sending-editions.md#testing-before-anyone-else-sees-it)).

## Related pages

- [Newsletters for businesses](README.md)
- [Writing and sending editions](writing-and-sending-editions.md)
- [Exponential Intelligence (expai)](../../ai-agents/expai/README.md)
- [Permissions for AI features](../../ai-agents/expai/permissions-for-ai-features.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
