# Porting a page type, step by step

> Exponential React · developer and operations guide · [All pages](README.md)

This page walks through one complete port, using the recipe class `ng_recipe` as it is in the source today. Follow
the same steps for your own class; until the last step nothing changes for visitors, because a class React does not
know is declined (`X-Exp-SSR: pass`) and PHP media answers.

## 0. See how the page answers today

```bash
curl -sI https://www.example.com/react/recipes/power-up-smoothie | grep -i '^x-exp'
curl -sI http://127.0.0.1:7390/react/recipes/power-up-smoothie | grep -i '^x-exp-ssr-reason'
# X-Exp-SSR-Reason: not ported: ng_recipe        (no component yet)
# X-Exp-SSR-Reason: switched off: ng_recipe      (component there, class not in enabledTypes)
```

The first request goes through the front, the second asks the service on the node directly.

## 1. Read media's template

`extension/sevenx_themes_media/design/media/override/templates/node/view/full/full_ng_recipe.tpl` and what it
includes, for the recipe `content/parts/full_recipe_info.tpl`. Note every field (`serving_calories`, `serving_fat`,
`serving_carbohydrates`, `serving_protein`, `preparation_time`), every class name (`full-recipe-info`,
`recipe-calories`, `recipe-serving-info`, `recipe-time`) and the text it writes (`cal`, `Preparation time`, `min`).

## 2. Ask for the fields in pageQuery()

`pageQuery()` in `ssr/src/data.ts` holds one inline fragment per class. The recipe's:

```ts
... on ng_recipe { title main_topic { keyword url } tags { keyword url } authors { name urlAlias }
  image { alt url(alias: "i1320") } full_intro { html } body { html }
  serving_calories serving_fat serving_carbohydrates serving_protein preparation_time }
```

A query that names a field the class does not have fails as a whole. Test against the real class definition with
the GraphQL API on for the siteaccess. Fields only some installations have go into a query of their own with a
fallback, as `pageExtras()` does for `teaser_intro` and `sponsored_content_disclosure`.

## 3. Shape the data in toFull()

`toFull()` returns `null` for a class without an entry in `FULL_VIEWS`, and otherwise fills the shared fields of
`FullData` (`title`, `mainTopic`, `authors`, `date`, `image`, `introHtml`, `bodyHtml`, `tags`, `shareUrl`). A field of
your own becomes an optional property, filled for your class only:

```ts
recipe: cls === 'ng_recipe'
  ? { calories: num(node['serving_calories']), fat: num(node['serving_fat']), carbs: num(node['serving_carbohydrates']),
      protein: num(node['serving_protein']), preparationTime: num(node['preparation_time']) }
  : null,
```

## 4. Write the component and register it

In `ssr/src/content/full.tsx`:

```tsx
function Recipe({ full }: { full: FullData }): ReactElement {
  return (
    <article className="view-type view-type-full ng-recipe">
      <FullHeader full={full} name={full.title} />
      {full.image && <FullImage full={full} name={full.title} />}
      <div className="container container-narrow">
        <FullBody full={full} />
        <RecipeInfo full={full} />
      </div>
    </article>
  );
}

export const FULL_VIEWS = { /* ... */ ng_recipe: Recipe };
```

`RecipeInfo` writes `full_recipe_info.tpl`'s markup with the same `exp_integer-field` spans media's datatype
templates write.

## 5. Check the page's layout

`loadPage()` reads the layout in parallel. If a block is not in `RENDERED_BLOCKS`, the page still declines with
`block not ported: <definition>/<view type>`. Port the block first ([Porting a block](porting-a-block.md)).

## 6. Build and test

```bash
cd extension/sevenx_themes_react/ssr
npm run typecheck && npm test && npm run build
```

Add a test to `ssr/test/` for each new pure helper in `lib.ts` (tests import `dist/lib.js`).

## 7. Run a test service and compare

```bash
EXP_SSR_LISTEN=127.0.0.1:7399 EXP_SSR_SITE_URL=https://www.example.com EXP_SSR_PATH_PREFIX=/react \
  EXP_SSR_CACHE_DIR=var/react-ssr-cache-test EXP_SSR_WARM=off node dist/server.js &
./console exp:react:parity --url=https://www.example.com/react/recipes/power-up-smoothie \
  --ssr=http://127.0.0.1:7399 --min=99 --screens=var/parity-screens
```

`EXP_SSR_WARM=off` keeps the test service from crawling the site. Read the `only in media:` lines, fix, rebuild,
repeat. Then run the rest of the gate ([The parity gate](parity-gate.md)).

## 8. Switch on and deploy

Add the class to `enabledTypes` in `ssr/site.config.json`, put the new `ssr/dist` on every node and restart the
service. To keep one known-bad address with PHP meanwhile, add it to `holdAliases` with a reason:

```json
"holdAliases": { "recipes/old-smoothie": "its image field differs from media until the content is fixed" }
```

Rolling back is removing the class from `enabledTypes`; purge so cached React copies are rendered again:
`curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'`.

## See also

- [Porting a page type: the method](porting-overview.md)
- [Full views](full-views.md)
- [The parity gate](parity-gate.md)
- [Parity: the normalized DOM diff](parity-dom-diff.md)
- [Porting an Exponential Layouts block](porting-a-block.md)
