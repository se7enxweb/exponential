---
title: Editing in place
audience: editor
category: editing
order: 31
summary: Change the title and intro of an article, blog post or category directly on the React site - sign in, click, type, drafts saved as you go, Publish or Discard - and what can only be edited in the administration.
keywords: editing in place, inline editing, edit on page, editor bar, title, intro, full_intro, draft, publish, discard, workflow, approval, signed in, conflict, another editor
type: help
---
# Editing in place

On a React site, a signed-in editor can change some fields of a page **on the page itself**.

## What you can edit in place

The **title** and the **intro** of the page you are looking at: articles, blog posts and categories. Every other
field, and every layout block, is edited in the administration.

## Steps

1. Sign in on the site itself: the user menu, **Sign in**.
2. Open a page you may edit. The editor bar appears.
3. Click the page's title or intro: it becomes editable. Type your change. **Escape** gives the field its text back.
4. A moment after you stop typing, the change is saved as a **draft**. Visitors still see the published page.
5. Click **Publish** to publish your drafts, or **Discard** to throw them away.

Publishing runs the content's workflows (approval and the like) as any publish from the administration does.

## Good to know

- **Another editor was faster.** The bar refuses to publish over a change someone else published in the meantime.
  Reload the page and edit again.
- **Your own session.** The editor works with your session and your rights; nothing on the page holds a key, and
  visitors never load the editor's code.
- **Who may.** Editors with the right to edit that content (`content/edit` on the item). The bar does not appear
  for anyone else.
- **When the change shows for visitors:** see [When your changes appear](when-your-changes-appear.md).

## If saving does not work

See [Editing in place does not save](inline-editing-does-not-save.md).
