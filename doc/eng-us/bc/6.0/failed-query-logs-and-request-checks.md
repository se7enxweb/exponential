# Failed-query logs without values, and request checks

Read this page if you read `error.log` or catch database exceptions: a failed statement is now logged with the shape of
the query but not with the values it carried, and the database's own error message reaches `errorMessage()`, the
exception and the exception handler's log line without the values it repeats. Before, a statement that failed (for
example a duplicate login) stood in `error.log` with every string and number, and under PHP's default report mode the
server's answer, value included, reached the log through the exception handler.

## In short

| | |
|---|---|
| What changed | `eZDBInterface::failedQueryMessage()` masks the statement (`statementWithoutValues()`) and the reason (`reasonWithoutValues()`); MySQLi, PostgreSQL, SQLite3 and PDO set the masked reason as `errorMessage()` and as the message of the `eZDBException` they raise. |
| Who is affected | Anyone who parses failed-query lines in `error.log` for values, or matches a database error text for a value. Matching an error number or a key name keeps working. |
| How to check | `grep -n "reasonWithoutValues\|statementWithoutValues" lib/ezdb/classes/*.php` |
| How to fix | Read the values from the application, not from the log. Nothing to change in templates or settings. |

## Database errors

### What the log line carries

`eZDBInterface::statementWithoutValues( $sql, $backslashEscapes = true )` replaces strings, numbers, hex and bit
strings, dollar-quoted strings and comments with `?`. Backtick identifiers stay. Text that cannot be masked reliably
is not returned at all (`[statement not logged]`).

`eZDBInterface::reasonWithoutValues( $reason )` replaces the values a server repeats in its message: the duplicate
entry, the offending literal, the statement excerpt after `near`, the failing row, byte runs. Names of keys, columns
and tables stay, because they are schema and the administrator needs them:

| Server message | Logged as |
|---|---|
| `Duplicate entry '<value>' for key 'login'` | `Duplicate entry ? for key 'login'` |
| `Incorrect integer value: '<value>' for column 'c' at row 1` | `Incorrect integer value: ? for column 'c' at row 1` |
| SQLite `near "<token>": syntax error` | `near ?: syntax error` |
| PostgreSQL `invalid input syntax for type integer: "<value>"` | `invalid input syntax for type integer: ?` |

`eZDBInterface::readsBackslashEscapes()` tells the masking whether the connection reads a backslash inside a string as
an escape (MySQL default, PostgreSQL escape strings) or literally; a connection that cannot answer counts as yes.

### What `errorMessage()` and the exception carry

At every query failure path that calls `failedQueryMessage()`, the driver sets its `ErrorMessage` to the masked reason first,
so `errorMessage()` and the message of the `eZDBException` carry it too:

- `lib/ezdb/classes/ezmysqlidb.php`: also in standard report mode, where `mysqli_query()` throws on its own. The
  `mysqli_sql_exception` is caught, its message is replaced by the masked reason and the same object is rethrown, so
  type, code and SQLSTATE stay and callers that catch it behave as before.
- `lib/ezdb/classes/ezpostgresqldb.php`: standard mode no longer raises the PHP warning that repeats the server
  message; the failure is logged once, masked.
- `lib/ezdb/classes/ezsqlite3db.php` and `lib/ezdb/classes/exppdodb.php`: masked at all failure paths, the notice
  about a skipped write carries the masked statement.

Code that matches the error number (1062) or the words "Duplicate entry" keeps working; both stay in the masked text.

### What stays as it was

`reportQuery()` (slow-query and SQL debug output) is unchanged: the people who switch it on want to read the
statements, and it reaches no log file by default. The SQLite busy message has no values and passes unchanged.

## Information collection

`Collectinformation::collectorNode()` in `kernel/private/classes/views/content/collectinformation.php` decides which
node the collection view works with. A posted `ContentNodeID` is used only when it is a location of the collected
object and the visitor can read it. Otherwise the view uses the object's main node, then its first readable location;
an object without a readable location answers "not available". Before, any posted node was used for the template
choice, the mail variables and the redirect, and a node that does not exist ended the request in a fatal error.

A form that posts a node that is no readable location of its object now behaves as if it had posted the object's own
location. The collected data was always stored for the object, not for the node, so nothing stored changes.

## Link check origins

The link check (`expLinkCheck`) no longer trusts the whole host of a `SiteURL[]` address, only its origin: scheme,
host and port (`expLinkCheck::origin()`; `http://site.example` and `http://site.example:80` are one origin). A
redirect that stays within that origin is followed as before. A redirect to another port or another scheme of the same
host is resolved and refused when it points to a private network, like any other address; before, it was requested
without that check, so a content link could make the server reach a service on another port of its own host.

How to fix: when such a target is meant to be tested, add its host to `AllowedPrivateHosts[]` in
`cronjob.ini [linkCheckSettings]`; that allows the host on any port.

## Package definition cache

`eZPackage::fetchFromCache()` applies the same token check to a cached package definition as the package file gets
(version, release and type). A cache written before that check existed could carry markup in those values into the
package views. `eZPackage::CACHE_CODE_DATE` is raised, so every package cache is rebuilt once on first use; nothing
needs to be done by hand.

## Access denied page

The node's `checkAccess()` with the access-list flag now returns the access list when access is denied, as
`eZContentObject::checkAccess()` does; before, it returned `0`, so the list never reached the error page. With a policy limited to
the owner (`Owner` or `ParentOwner`), the list carries the `Required` entry. `ShowAccessDeniedReason` decides as
before: the reason of each policy is shown only when it is `enabled`, and the page no longer fails on an owner policy.

## Where to check

| Claim | Command |
|---|---|
| Helpers | `grep -n "function statementWithoutValues\|function reasonWithoutValues\|function readsBackslashEscapes" lib/ezdb/classes/ezdbinterface.php` |
| Every failure path masks | `grep -n "reasonWithoutValues" lib/ezdb/classes/*.php` |
| Link check origin | `grep -n "function origin" kernel/classes/explinkcheck.php` |
| Package cache | `grep -n "CACHE_CODE_DATE" kernel/classes/ezpackage.php` |
| Access list | `grep -n "checkAccessWithoutMemberGuard" kernel/classes/ezcontentobjecttreenode.php; ls tests/tests/kernel/error/ErrorAccessDeniedReasonTest.php` |
| Tests | `vendor/bin/phpunit --no-coverage --filter 'eZDBInterfaceHelpersTest\|eZSQLite3FailedQueryLogTest\|expPDODBTest' --testsuite lib` |
