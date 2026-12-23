## 2026-12-23: ezjscore/call runs only the server functions a class declares, and the editing calls need their policy

### Fixed

- Fixed: ezjscore/call and the script packer run only a public static method the configured class declares itself
  (`ezjscServerRouter::staticHasFunction()`). A public static method inherited from a base class, and
  `getCacheTime()`, are no longer callable as server functions; the services of expservices stay the methods of
  their `$services` list. The REST bridge's inventory lists the same methods.
- Fixed: a stream (`ezjscore/call/<calls>/stream/<interval>`) needs a signed-in user (403 for anonymous visitors),
  runs its calls at most once a second (the interval was at least 50 ms) and stops after 29 seconds or as many rounds
  as fit into them (`ezjscServerRouter::STREAM_MIN_INTERVAL`, `STREAM_MAX_DURATION`).
- Fixed: the AJAX uploader stores an uploaded file only for the user's own draft of an object the user may edit
  (`ezpRelationListAjaxUploader::canEditTarget()`, asked by `canUpload()` before the file is stored).
- Updated: `[ezjscServer_ezajaxuploader] RequirePolicy=enabled` is the shipped value: the AJAX uploader needs
  *ezjscore / call* with the function list `ezajaxuploader`.
- Updated: `[ezjscServer_ezoe]` declares `Functions[]=ezoe` with `RequirePolicy=enabled`: the link and embed dialogs
  of the Online Editor (`ezoe::browse`, `ezoe::bookmarks`) need *ezjscore / call* with the function list `ezoe`
  (new in `[ezjscServer] FunctionList[]`). `ezoe::i18n` stays public through the new group setting
  `PublicFunctions[]` (functions of a group that `Functions[]` does not apply to).
- Added: the Editor role of a new installation, the upgrade step `6.0.15-editor-policies` and
  `bin/php/addeditorpolicies.php --apply` give the Editor role *ezjscore / call* with the function lists
  `ezjscnode`, `ezajaxuploader`, `ezoe`, `ezautosave` (and `ezjsctags`, `ezjsctagschildren` where eztags is installed)
  when neither it nor a role of the same users and groups holds them (`expEditorPolicies::callFunctionPlan()`).
- Upgrade note: the site packages' Editor and Member roles hold *ezjscore / call* without a limitation and keep
  working. Give *ezjscore / call* with `ezajaxuploader` and `ezoe` to every other role whose users upload from the edit
  form or use the Online Editor's link and embed dialogs without full access, or set `RequirePolicy=disabled` for
  `[ezjscServer_ezajaxuploader]` and `[ezjscServer_ezoe]` in `settings/override/ezjscore.ini.append.php` for a while.
  A server function class whose callers rely on an inherited public static method must declare the method itself.
  Guide: [Roles and policies, section 8](../../eng-us/guides/roles-and-policies.md#8-decide-who-may-register-and-who-may-read-node-data).
