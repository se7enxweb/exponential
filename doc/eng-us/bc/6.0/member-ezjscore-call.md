# Upgrade note: the ezjscore/call policy of the Member role

The site packages gave the **Member** role the policy `ezjscore/call` with no limitation. This note says why that
is replaced by a policy limited to the front end's server functions, what a member can still call, and how an
installation that exists gets the change.

## Why

`ezjscore/call` is in `PolicyOmitList[]`: a server function group of `ezjscore.ini` without `Functions[]` answers
anyone, signed in or not. A group with `Functions[]` (`ezjsctemplate`, `ezajaxuploader`, `sqliimport`, `expai`,
`expworkflow`, `expajaxloadmore`, `ezstarrating` ...) asks for `ezjscore/call` with a `FunctionList` limitation that
names it. A policy with no limitation passes that check for every group. Every member therefore passed the checks of
groups meant for editors and administrators, and on a site where visitors register themselves (the default:
`DefaultUserPlacement` is the Members group, `VerifyUserType=email`) every visitor who registers is a member.

## What changes

- **The role named Member** gets `ezjscore/call` limited to `FunctionList`: `ezstarrating_rate`,
  `ezstarrating_user_has_rated` (the star rating) and `loadMore` (the "load more" lists of explayouts), the gated
  server functions a site's front end calls for a signed-in member. Its unlimited `ezjscore/call` policy is removed.
- Groups without `Functions[]` (`ezjsc`, `ezautosave`, `usernotification`, `ezoe`, the expservices groups ...) are not
  affected: they never asked for the policy.
- Only an `ezjscore/call` policy of the role **Member** with no limitation at all is replaced. A limited
  `ezjscore/call` policy, `ezjscore/*`, `*/*` and every other role (Administrator, Editor, Anonymous and a site's own
  roles) are left as they are.
- **New installations**: the setup wizard and the kickstarter check the role after the site package's roles
  (`expMemberEzjscoreCall::ensure()`, in `kernel/setup/steps/ezstep_create_sites.php`), whatever the package gave.
- **Installations that exist**: the upgrade step `6.0.15-member-ezjscore-call-function-list` makes the same change
  (`./console exp:upgrade:status`, `./console exp:upgrade --apply`, or `exp:migration:migrate --apply`, which applies
  the pending upgrade steps first). It is idempotent, changes nothing when the role is already limited, and is not
  applicable without a role Member. The role and user caches are expired.

## A site that needs more

A front end that lets members call another gated group (for example `ezjscnode` with `RequirePolicy=enabled`, or
`ezjsctags` for a tag field in a form members fill in) adds that name to the Member role's limited policy in
Administration > Roles. Do not give the role an unlimited `ezjscore/call` again.
