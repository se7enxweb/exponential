## ADDED Requirements

### Requirement: Single-server behaviour unchanged without configuration

Without the multi-node settings, every place listed in the inventory SHALL behave as before this change.

#### Scenario: Existing installation

- **GIVEN** an installation that does not set the shared state settings
- **WHEN** it is updated
- **THEN** limits, caches, jobs and uploads use the same files and APCu entries as before, and no new table is read

### Requirement: Limits count across all servers

In multi-node mode, every rate limit, failure counter and replay protection SHALL count requests of all servers
together.

#### Scenario: Password grant on three servers

- **GIVEN** a failure limit of 10 per window and three servers
- **WHEN** a client sends wrong passwords for one login name to the servers in turn
- **THEN** the eleventh attempt in the window is refused, whichever server receives it

#### Scenario: API key rate limit without APCu

- **GIVEN** an API key with a limit of 60 requests per minute and servers without APCu
- **WHEN** 61 requests arrive in one minute, spread over the servers
- **THEN** the 61st is refused

#### Scenario: Replayed signed request

- **WHEN** a signed trigger request accepted by one server is sent again to another within its lifetime
- **THEN** the second server refuses it

### Requirement: Rights changes reach every server's caches

In multi-node mode, revoking an API key, changing a user's roles or rights, or changing a role SHALL take effect on
every server for every cache that answers before the rights check, within the time the setting documents for one
server.

#### Scenario: Revoked API key

- **GIVEN** an API key whose answers are cached on all servers
- **WHEN** the key is revoked on one server
- **THEN** the next request with that key is refused on every server

#### Scenario: Role change and the HTTP cache

- **GIVEN** a user whose pages are cached for an editor role
- **WHEN** the editor role is removed from the user on one server
- **THEN** no server serves that user a page cached for the editor role

### Requirement: Invalidation reaches every server

In multi-node mode, publishing, clearing a cache or purging a tag on one server SHALL invalidate the corresponding
entries of every server's local caches.

#### Scenario: GraphQL answer after publish

- **GIVEN** an anonymous GraphQL answer cached on all servers
- **WHEN** the object it shows is published on one server
- **THEN** every server answers with the new content on the next request

#### Scenario: HTTP cache purge without a shared directory

- **GIVEN** the HTTP cache on three servers and no shared state directory
- **WHEN** a node is published on one server
- **THEN** no server serves the old page for it afterwards

#### Scenario: SQL query cache in shared mode

- **WHEN** one server writes a table that a cached query read
- **THEN** no server returns that cached result afterwards

### Requirement: Multi-request operations work on any server

In multi-node mode, an operation that spans several requests (resumable upload, import wizard, WebDAV lock, content
job, admin-started run and its status page) SHALL work when its requests are handled by different servers.

#### Scenario: Resumable upload

- **WHEN** the upload is signed on server A, its bytes are sent to server B and it is committed on server C
- **THEN** the upload succeeds

#### Scenario: Content job status

- **WHEN** a content job runs on one server and its status page is opened on another
- **THEN** the status page shows the job's progress and, when it is done, its result and export

#### Scenario: Admin-started run

- **GIVEN** a cronjob started with "run now" on server A
- **WHEN** the admin opens the status on server B and presses "run now" again
- **THEN** server B shows the running job and does not start a second one

### Requirement: Events are seen by every consumer

In multi-node mode, content events SHALL be recorded once for the installation, with positions that are valid on
every server, and webhook delivery SHALL see the events of all servers.

#### Scenario: Webhook for a change on another server

- **GIVEN** webhook delivery runs on server A
- **WHEN** an object is published on server B
- **THEN** the webhook is delivered once

#### Scenario: Subscription resumes on another server

- **WHEN** a subscription client reconnects to another server with its last event id
- **THEN** it receives the events after that id and none twice

### Requirement: Flags and locks hold for the installation

In multi-node mode, a paused cronjob part SHALL be paused on every server, and the notification run, the upgrade and
the migration run SHALL run at most once at a time for the installation.

#### Scenario: Pause during a release

- **WHEN** a cronjob part is paused on one server
- **THEN** no server runs that part until it is resumed

#### Scenario: Notification run twice

- **WHEN** cron starts the notification run on one server while an admin starts it on another
- **THEN** one run sends, the other reports that a run is in progress

### Requirement: Shared secrets are the same on every server

A secret the installation generates for itself (order receipt links, request classifier salt) SHALL be the same on
every server in multi-node mode.

#### Scenario: Receipt link

- **WHEN** a receipt link created on one server is opened on another
- **THEN** it is accepted

### Requirement: Configuration changes go through deploy

In multi-node mode, admin functions that write settings or code into the installation directory SHALL refuse with a
message that names the deploy as the way to change them.

#### Scenario: Menu settings saved in the admin

- **WHEN** an administrator saves the classic menu settings on a multi-node installation
- **THEN** nothing is written and the page says that settings change through deploy

### Requirement: New local state is classified

The test suite SHALL fail when code writes below the var directory or uses APCu at a place that is not listed with a
category.

#### Scenario: New writer

- **WHEN** a class adds a `file_put_contents()` below the cache directory without an inventory entry
- **THEN** the guard test fails and names the file
