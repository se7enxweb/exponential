---
title: Switch page types on and off
audience: website-creator, admin
category: website-creation
order: 51
summary: Choose which content classes React renders with enabledTypes in site.config.json - the classes it can render, the shipped list, how to switch one off or on, and how to make the change visible at once.
keywords: enabledTypes, page types, content classes, switch on, switch off, ng_article, ng_gallery, ng_contact_form, site.config.json, switched off, purge, rollout, one by one
type: help
---
# Switch page types on and off

`enabledTypes` in `ssr/site.config.json` lists the content classes React renders. A class that is not in the list
goes to PHP media (`X-Exp-SSR-Reason: switched off: <class>`). Without the key, React renders every class it can.

## The classes React can render

`ng_frontpage`, `ng_landing_page`, `ng_topic` (by their layout), `ng_article`, `ng_blog_post`, `ng_news`,
`ng_category`, `ng_recipe`, `ng_gallery`, `ng_contact_form`, and `ng_person` (a redirect to the site root, as media
does). All of them are in the shipped file of 0.0.1.6.

## Switch a class off

1. Remove it from `enabledTypes`:

   ```json
   "enabledTypes": ["ng_frontpage", "ng_article", "ng_blog_post", "ng_category", "ng_recipe",
                    "ng_landing_page", "ng_topic", "ng_person", "ng_news", "ng_contact_form"]
   ```

2. Save. The service reads the file again by itself.
3. Pages of that class already cached as React are served until they are rendered again. To switch them over at
   once, purge everything on the server:

   ```bash
   curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
   ```

## Switch a class on

Add it to the list and save. Compare a few pages of the class first:

```bash
./console exp:react:parity --url=https://www.example.com/react/<an address of that class>
```

## A good way to roll out

Start with the front page and articles, compare, add a class at a time. If one page of a class differs, hold that
page back ([hold back a page](hold-back-a-page.md)) instead of switching off the whole class.

## Related pages

- [The file site.config.json](site-config-json.md)
- [Pages React renders today](pages-react-renders-today.md)
