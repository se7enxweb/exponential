# Inline editing for signed-in editors

> Exponential React · developer and operations guide · [All pages](README.md)

On a page drawn by React, a signed-in editor can change the page's title and intro in place. The edits are drafts,
written with the editor's own session through the GraphQL API, and published only with the overlay's Publish button,
so the content's workflows run as for any publish. Visitors never download the editor.

## Who gets the editor

`ssr/src/client.tsx` loads the editor as a chunk of its own, only on a content page and only with the kernel's
signed-in cookie:

```ts
if (!page.module && /(?:^|;\s*)is_logged_in=true/.test(document.cookie)) {
  import('./edit/index.js').then((m) => m.startEditing(page)).catch((e: unknown) => console.warn('react_media: editing', e));
}
```

The page itself is the same public page every visitor gets (marked `private, no-store` for a visitor with a session).

## How startEditing() works

`ssr/src/edit/index.ts`:

1. **The form token.** It fetches the same address with `X-Exp-SSR: off` and the editor's cookies, and reads the
   session's token from the PHP page's `<meta name="csrf-token">`. No key is stored in the React page.
2. **The client.** `createClient()` of `@exponentialcms/client`, sending every request to
   `<origin><prefix>/graphql/query` with `credentials: 'include'` and `X-CSRF-Token: <token>`.
3. **Who am I.** `{ currentUser { anonymous } }`; an anonymous answer stops here.
4. **What is editable.** The title (`.full-page-title .exp_string-field`, field `title`, raw) and the intro
   (`.full-page-intro .exp_richtext-field` or the topic header's, field `full_intro`, text) get `data-exp-content`,
   `data-exp-field`, `data-exp-inline` and `data-exp-format`.
5. **The overlay.** `createEditSession({ writer: createWriter(client), reader: client })` of
   `@exponentialcms/layouts/edit` with `@exponentialcms/write`, and the `<exp-live-edit>` element with
   Publish and Discard; the page gets the class `exp-react-editing`.

## What the kernel checks

- The session end point answers only a signed-in session with the policy `graphql/query`.
- A mutation needs the session's form token (`X-CSRF-Token`).
- Content policies apply as in the administration: an editor without `content/edit` on the node gets an error.
- Publishing goes through the content's workflows.

## The request shield

The editor posts to `<prefix>/graphql/query` from the browser. A site with the request shield must allow that path
for `POST`, or the shield refuses it (`405`, rule `EXP-POST`) before the kernel sees it. A rule for a siteaccess with
the prefix `/react`, in the shield's rules file, with an expectation that checks it:

```text
# Inline editing on react_media: the editor of a signed-in user posts to the session end point of GraphQL.
# The kernel answers it only for a signed-in session with graphql/query and runs a mutation only with the form token.
[SITE-REACT-EDIT] allow POST /react/graphql/query   # react_media inline editing: signed-in sessions only
expect POST /react/graphql/query header Origin:https://www.example.com with pass   answered
```

After the rule, an anonymous `POST` reaches the kernel, which answers `403`; a signed-in session works. The rule is a
security decision: write it only for the prefix that needs it.

## Testing it

1. Create a throwaway editor account for the test; never use a shared administrator.
2. Sign in on the React siteaccess, open a full view, and check that the overlay appears and the title becomes
   editable.
3. Change the title; check that a new draft version exists for the test user.
4. Discard or remove the draft, then remove the test user.

## See also

- [Interactive parts after hydration](interactive-parts.md)
- [Pages drawn for one session](session-pages.md)
- [The request shield (kernel guide)](../../guides/request-shield.md)
- [Versions and editorial work (kernel API)](../versions-and-editorial.md)
