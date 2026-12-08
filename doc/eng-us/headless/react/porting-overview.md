# Porting a page type: the method

> Exponential React · developer and operations guide · [All pages](README.md)

Every page type `react_media` draws today was moved from the PHP `media` design the same way: read the template,
fetch exactly the fields it reads, write a component with the same markup, switch it on, and prove parity before a
visitor sees it. This page explains the method and why it is safe to work on a live site; the
[step-by-step page](porting-step-by-step.md) is the hands-on recipe.

## The principle: one source of truth, two renderers

`media` stays the reference. `react_media` has no templates of its own (`design/react_media` is empty on purpose), so
every page the SSR service does not draw comes from `media` through the design chain. A port therefore never
removes anything: it adds a second renderer for one page type and switches it on when it matches.

| Stage | What changes for visitors |
|---|---|
| Component written, not in `FULL_VIEWS` | nothing: `not ported: <class>`, PHP answers |
| In `FULL_VIEWS`, class not in `enabledTypes` | nothing: `switched off: <class>`, PHP answers |
| In `enabledTypes`, one address in `holdAliases` | that address stays with PHP (`held back: <reason>`) |
| Switched on, parity green | React answers (`X-Exp-Render: react-ssr`) |

Because the switches in `ssr/site.config.json` are read again whenever the file changes, switching a page type on
or off needs no restart; only a new build does.

## The order that works

1. **Know the page.** Find media's full view (`override/templates/node/view/full/full_<class>.tpl`) and every
   template it includes. Write down the fields read, the class names written, the order of elements.
2. **Ask the API.** Add the fields to the class's fragment in `pageQuery()` (`ssr/src/data.ts`); extra queries
   (children, gallery images, form fields) run only for that class.
3. **Shape the data.** `toFull()` maps the raw node into `FullData` (`ssr/src/types.ts`).
4. **Write the component.** Compose it in `ssr/src/content/full.tsx` from `FullHeader`, `FullImage`, `FullBody`
   and friends, and register it in `FULL_VIEWS`.
5. **Check the layout.** The page's layout must contain only blocks listed in `RENDERED_BLOCKS` (`ssr/src/lib.ts`);
   otherwise the page declines with `block not ported: ...` ([Porting a block](porting-a-block.md)).
6. **Build and test.** `npm run typecheck && npm test && npm run build` in `ssr/`.
7. **Prove parity.** DOM, head, screenshots in light and dark, JavaScript off, hydration
   ([The parity gate](parity-gate.md)).
8. **Switch on and deploy.** Add the class to `enabledTypes`, put the new `ssr/dist` on every node and restart the
   service.

## Rules that keep a port honest

- **Same markup, not just the same look.** Parity compares elements, significant attributes and text, so class
  names, attribute values and text must match media's output. The stylesheets are media's, unchanged.
- **No half pages.** A page is drawn completely as media draws it, or left to PHP completely. `loadPage()` and
  `layoutDeclineReason()` enforce this; never render a placeholder for something you cannot draw.
- **Decline early.** Throw `NotMine` with a clear reason as soon as you know a page is not yours; the reason shows
  up in `X-Exp-SSR-Reason` and the log.
- **The first render is a pure function of the data.** No `Date.now()`, `Math.random()`, `window` or cookies while
  rendering ([Hydration checks](parity-hydration-checks.md)).
- **Posts go to the kernel.** Forms keep media's action, method and field names ([Forms](forms-post-to-kernel.md)).

## What a finished port leaves behind

- the component in `FULL_VIEWS` and its fields in `pageQuery()`;
- unit tests in `ssr/test/` for any new pure helper in `lib.ts`;
- the class in `enabledTypes` of the shipped `site.config.json`;
- a gate record: the pages compared, their similarities and the verdict ([Recording results](parity-defect-classes.md)).

## See also

- [Porting a page type, step by step](porting-step-by-step.md)
- [From media's templates to React components](template-to-component-map.md)
- [Full views](full-views.md)
- [The parity gate](parity-gate.md)
- [View resolve (kernel)](../view-resolve.md)
