---
title: "Objection: \"Why not another CMS?\""
audience: advocate
category: advocacy
order: 34
summary: How an advocate answers "why not use a more popular CMS?" fairly - compare checkable properties, never describe the other product, ask about needs, name where Exponential is not the right fit - with questions and reply templates.
keywords: objection, comparison, other CMS, alternatives, competitors, why Exponential, fair comparison, needs, fit, not the right fit, respect
type: help
---
# Objection: "Why not another CMS?"

This page is for advocates who are asked "why not just use a more popular CMS?" The fair answer is never "because the
other one is bad". It is "here is what Exponential does, here is how you check it, and here is where it is not the
right fit". The rules come from [Comparing Exponential factually](../business/comparing-exponential-factually.md#the-rules-of-a-fair-comparison).

## Contents

1. [The rules](#the-rules)
2. [Ask about needs first](#ask-about-needs-first)
3. [Where Exponential fits well](#where-exponential-fits-well)
4. [Where it is not the right fit](#where-it-is-not-the-right-fit)
5. [Reply templates](#reply-templates)
6. [Do not say](#do-not-say)

## The rules

1. **Compare properties, not reputations.** A license file, a release history, a list of databases.
2. **Every claim has a source.**
3. **Never describe another product.** What another product does is for the person to find in that product's own
   documentation.
4. **Date your figures.**
5. **Volunteer the limits.**

## Ask about needs first

The best answer starts with questions:

1. "What content do you manage, and does it have a structure (products, events, people) or is it mostly pages?"
2. "How many sites and languages?"
3. "Who edits, and do they need approvals and versions?"
4. "What skills and hosting do you have?"
5. "How long must the site live?"

Then match the answers to Exponential's documented strengths, or say honestly that it is not the best fit.

## Where Exponential fits well

| Need | Exponential's property | Source |
|---|---|---|
| Structured content of many types | A fully customizable content model, defined in the administration | [The content model and editing content](../../guides/content-model-and-editing.md) |
| Several sites and many languages from one installation | Siteaccesses, translations per item, right to left | [Feature highlights](../business/feature-highlights-for-customers.md#several-sites-from-one-installation) |
| Editorial control | Drafts, versions, approval workflows, an audit trail | [Feature highlights](../business/feature-highlights-for-customers.md#structured-content-approval-and-versions) |
| A shop in the same system | The built-in shop | [Store dashboard](../../features/6.0/store-dashboard.md) |
| Freedom of hosting | Six databases, operating systems in tiers | [Talking points: hosting](talking-points-hosting-databases-and-freedom.md) |
| Long life and no lock-in | GPL code with a public history since 2002 | [Talking points: longevity](talking-points-longevity-and-history.md) |

## Where it is not the right fit

Say these yourself. Each is documented in
[Where Exponential is not the right fit](../business/comparing-exponential-factually.md#where-exponential-is-not-the-right-fit):

- Microsoft SQL Server is required on a release before 6.0.15 (it is supported from 6.0.15).
- A Symfony-only project without the legacy kernel: then Exponential Platform DXP is the family member.
- Shared hosting that forbids long-running processes: Velocity usually cannot run there.
- More than 62 content languages in one installation on a release: they are on the main branch, off by default
  ([section 13 of Content languages](../../guides/content-languages.md#13-more-than-62-languages)).
- A fully translated administration in a language that is not complete today.
- A published SLA document: the project publishes none; contracts come from providers.

## Reply templates

```text
NEUTRAL
Depends what you need. Exponential is strongest when content has structure (many content types),
when you run several sites or languages from one install, and when editors need versions and approvals.
If you mostly need a simple blog, other tools may suit you better. What are you building?

AFTER THEY DESCRIBE THEIR NEEDS
For <their need>, Exponential has <property> (<link>). You can try it in a few minutes on SQLite:
<link to Install in one command>. Compare it with the other options on the same checklist.

WHEN IT IS NOT A FIT
Honestly, for <their need> Exponential isn't the best fit: <documented limit> (<link>). Good luck with
the project - and if your needs change, the forums are open.
```

A comparison grid to fill in together is on
[Comparing Exponential factually](../business/comparing-exponential-factually.md#a-comparison-grid-to-fill-in).

## Do not say

- Anything negative about another product, its company or its users.
- "Exponential does everything X does."
- "X is insecure / slow / dying."
- Popularity figures about any product.

## Related pages

- [Respecting other projects and companies](respecting-other-projects-and-companies.md)
- [Comparing Exponential factually](../business/comparing-exponential-factually.md)
- [Answering objections as an advocate](answering-objections-as-an-advocate.md)
- [Free documentation](../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../partners/partners-start-here.md) and [How to apply](../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
