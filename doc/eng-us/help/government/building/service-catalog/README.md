---
title: Building a service catalog
audience: government, website-creator, project-manager, admin
category: public-sector
order: 10
summary: Index of the guides for building a catalog of public services in Exponential - a service class, plain-language pages, life events and topics, finding services, contact points, links to online transactions, upkeep and improvement.
keywords: service catalog, public services, service pages, life events, topics, A to Z, contact points, online transactions, content ownership, review dates
type: help
---
# Building a service catalog

This folder is for website creators, project managers and administrators who build the part of a public-sector site
that lists services: what people can apply for, report, book, pay or ask for. A service catalog is a set of
consistent service pages that people can find by topic, by life event, by name and by search, each pointing to where
the service is actually used. The guides show how to build that with Exponential's content classes, tags, relations
and search, and where the product stops.

## Contents

1. [The pages](#the-pages)
2. [Reading order](#reading-order)
3. [What Exponential provides and what it does not](#what-exponential-provides-and-what-it-does-not)

## The pages

| Page | The answer in one line |
|---|---|
| [Modeling services](modeling-services.md) | A Service class with required fields for eligibility, cost, how to apply, contact and review date |
| [The service page and plain language](service-page-and-plain-language.md) | A fixed page order and writing rules that make every service page answer the same questions |
| [Life events and topics](life-events-and-topics.md) | Tags for topics and life events, so one service appears wherever people look for it |
| [Finding services](finding-services.md) | Menus, an A to Z list, search and the words people use |
| [Contact points and offices](contact-points-and-offices.md) | One object per desk or office, related from every service it handles |
| [Linking to online transactions](linking-to-online-transactions.md) | Clear links to the systems where people apply or pay, and what not to build in the CMS |
| [Keeping services current](keeping-services-current.md) | Owners, review dates, overdue lists and a monthly routine |
| [Measuring and improving](measuring-and-improving.md) | Search statistics, feedback forms and analytics that respect privacy |

## Reading order

1. **Modeling services** and **The service page and plain language**: they define every page.
2. **Life events and topics** and **Finding services**: how people get there.
3. **Contact points and offices** and **Linking to online transactions**: what each page points to.
4. **Keeping services current** and **Measuring and improving**: the work after launch.

Up: [Building a public-sector site](../README.md), the index of all building guides, and [Governments: start here](../../government-start-here.md), the start of the Governments
section. The levels pages describe services for each kind of organization, for example
[Council meetings and local services](../../levels/municipal-and-local/council-meetings-and-local-services.md).

## What Exponential provides and what it does not

| Provided | Read |
|---|---|
| Content classes with required fields | [Content classes for websites](../../../creators/website-creators/content-classes-for-websites.md) |
| Tags with a tree and synonyms (eztags) | [Tagging with eztags](../../../creators/website-creators/tagging-with-eztags.md) |
| Relations and several locations per object | [Relations and reuse](../../../creators/website-creators/relations-and-reuse.md) |
| Built-in search, or exp_find with Solr | [Site search](../../../creators/website-creators/site-search.md) |
| Search statistics | **Setup > Search statistics** |
| Information collector forms | [Forms with the information collector](../../../creators/website-creators/forms-with-the-information-collector.md) |

| Not provided | Usual answer |
|---|---|
| Case management, payments, appointments | separate systems, linked from service pages |
| A structured service registry export (for example a national service directory format) | templates or an export script, developed for your format |
| Automatic review reminders by mail | a list of overdue pages in a template, checked on a schedule |

## Related pages

- [Levels of government](../../levels/README.md)
- [Planning your website](../../../creators/website-creators/planning-your-website.md)
- [Designing your content model](../../../creators/website-creators/designing-your-content-model.md)
- [Free documentation](../../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../../partners/partners-start-here.md) and [How to apply](../../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
