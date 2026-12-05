# User notifications: the user's guide

Exponential keeps a list of notifications for you: short messages that tell you something is waiting for you or has
happened, for example a task that waits for your decision. They appear in the **bell** in the header of the admin4
design and on a **list page**. This page is for editors and other users with an account. Administrators find the
channels, switches and retention in [User notifications: the administrator's guide](user-notifications-administrator.md).

This is a separate feature from the e-mail notifications about content you follow, which you set up under **My
notification settings**; see [Notifications: the user's guide](notifications.md).

You need a role that gives the policy `usernotification/use`. Without it you see no bell and no list page; ask your
administrator. The bell also needs the right to call the admin feeds (`ezjscore/call`, unlimited or limited to a function list that includes `usernotification`); without it the bell stays empty.

## The bell

The bell is the round button in the header, before the user menu. It shows a badge with the number of unread
notifications. The number is not drawn with the page but loaded when the page is drawn and each time you open the panel,
so it can be a moment late. Its name for a screen reader includes the count ("Notifications: 3 new", or just
"Notifications" when nothing is unread); the badge itself is hidden from screen readers so the number is not read twice.

Without JavaScript the bell is a plain link to the list page.

### The panel

Click the bell, or press Enter or Space on it, to open the panel. With the keyboard:

| Key | What it does |
|---|---|
| Arrow Down on the bell | opens the panel and moves to its first entry |
| Arrow Down, Arrow Up | next and previous entry |
| Home, End | first and last entry |
| Escape | closes the panel and returns the focus to the bell |

The panel shows the latest **unread** notifications, newest first (up to eight). Each entry has the title of the
notification and, below it, its type and date. The panel ends with a link to **All notifications**. When nothing is
unread it says "No new notifications".

### Opening an entry marks it read

An entry is a link to the view `usernotification/open`. Following it marks that notification as read and takes you to
the place it is about, for example the task. If the notification has no place to go to (see below), you land on the list
page instead. You cannot open another user's notification: its address answers "not found", the same as an unknown one.

Because the panel shows only unread notifications, an entry leaves the panel once you opened it.

## One-time browser notices

For some types (this needs JavaScript, like the bell count) a notice appears at the top of the next admin page you open after the notification arrived, below the
header. It is announced politely to screen readers and does not take the focus. Each notice is a link (when it has a
place to go to) or plain text, with a **Dismiss** button that removes it and moves the focus to the next notice, or to the
bell.

A notice is shown **once**: the page that shows it takes it, so it is not on the next page, and it is not shown again
after you dismissed it. At most three are shown at once (the administrator can change that). The notification itself
stays in the bell and the list; a notice that goes away only means you saw the notice.

## The list page

Open **All notifications** in the panel, or go to `/usernotification/list`. The page shows all your notifications, newest
first, with a page size like the other administration lists (10, 25 or 50, the setting you use there). Each row shows:

- a status, **New** (unread) or **Read**,
- the title (a link when the notification has a place to go to) and its type,
- the text and the date,
- the actions for that row.

### Filters

| Filter | Choices |
|---|---|
| Type | **All types**, or one of the notification types of the site |
| State | **All**, **Unread** or **Read** |
| From, To | a date range; the day in **To** is included in full |

Press **Apply filter**. The filter is part of the address (for example `/usernotification/list/(state)/unread`), so you
can bookmark it. A date that is not valid is ignored. Without a match the page says "No notifications found".

### Actions on a row

- **Mark as read** and **Mark as unread** change the state of that one notification.
- **Delete** removes that notification from your list, after a confirmation ("Delete this notification?"). It cannot be
  brought back. It affects only your own copy.

After each action the page returns to the same list with the same filters.

### Mark all as read

**Mark all as read** marks as read every unread notification that matches the **type** filter of the page. It
**ignores the State and the date range (From, To)**: if you filtered by a date or by **Read**, it still reaches your
notifications outside that range. With **All types** it marks everything you have. It only changes your own
notifications, and it does not delete anything.

## When the content is gone or you may no longer read it

A notification can be about content. When that content was deleted (or is in the trash), or you may no longer read it, the
notification stays in the list, its text says so ("The content no longer exists." or "You may no longer read this
content."), and it has no link. Opening it from the bell marks it read and shows the list page.

## What the workflow notifications mean

When the workflow extension (expworkflow) is active, it sends these notifications. The existing collaboration item and
its mail are unchanged; the notification is an addition.

| Notification | Meaning | Who gets it |
|---|---|---|
| Task waiting | Content entered a stage that waits for a decision of yours. The link opens the task. | the people assigned to the stage |
| Registration waiting | A new account waits for approval. The text names no person. | the people assigned to the approval stage |
| Timer expired | A timer moved an instance on out of a waiting stage. The text names the stage and the workflow. | the people assigned to the stage that was left |
| Request refused | A workflow refused something you asked for, for example a delete, because it reached its closed stage. The text names the operation and the content. | the person who asked |

A refusal that you see at once in the page you were working on is not sent again as a notification; one decided later,
without you being logged in, is.

Other extensions can add their own types; they appear in the **Type** filter.

## Why a notification may be missing

- **You have no `usernotification/use` policy.** Then there is no bell and no list page. After the role was changed, the
  header may need a cache clear before the bell appears.
- **The site did not subscribe the type to the stored list.** The administrator chooses per type which channels it uses
  (`system` stores it for the bell and list; `browser` shows the one-time notice). A type that goes only to e-mail or to
  the log never reaches your list.
- **E-mail was skipped.** The stored notification is still in your list. A mail is not sent when your account is
  disabled, has no e-mail address, has an address on a reserved test domain (such as `.invalid`, `.test`, `.example`,
  `.localhost`), or your e-mail preferences refuse that mail category.
- **You did it yourself.** The person who causes an event is not notified about it by default. A task that you submit
  yourself into a stage you review does not notify you.
- **The notification was cleaned up.** A daily cleanup deletes read notifications after 90 days and any notification after
  365 days, unless your administrator changed or switched off these values.
- **You deleted it.** Delete removes it for good.
- **A filter hides it.** Check the Type, State and date filters of the list page; **All types**, **All** and empty dates
  show everything.
- **The content is gone.** The notification is there but without a link (see above); it is not missing.
- **A browser notice was shown on another page or window** and you did not see it. The notification itself is still in the bell
  and the list.

## Related pages

- [User notifications: the administrator's guide](user-notifications-administrator.md)
- [Notifications: the user's guide](notifications.md), the e-mail notifications about content you follow
- [The admin4 design](admin4-design.md), the header items
