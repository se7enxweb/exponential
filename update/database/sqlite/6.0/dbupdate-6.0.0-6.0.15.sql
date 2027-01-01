--
-- Exponential 6.0.0 to 6.0.15, SQLite.
--
-- Each ALTER adds one column: SQLite takes only one per statement, and cannot
-- drop one again, so run these once.
--
-- No statement widens ezuser.password_hash here, unlike the MySQL and
-- PostgreSQL files: SQLite does not enforce the length of a VARCHAR, so a
-- 60 character bcrypt hash fits whatever the column says, and an SQLite
-- database was never a 5.x one; it was installed by 6.0 with varchar(255).
-- The same goes for ezcontentclass_attribute.data_text1, which has 255 characters now.
-- For the same reason it needs neither ezcontentobject_trash.trashed nor the
-- sequence renames of the MySQL and PostgreSQL files: the SQLite schema has
-- had the column since its first version, and SQLite has no sequences.
--

UPDATE ezsite_data SET value='6.0.15stable' WHERE name='ezpublish-version';
UPDATE ezsite_data SET value='1' WHERE name='ezpublish-release';

--
-- ezcontentobject_trash.trashed_by and trashed_via: who moved an object to
-- the trash (the user's content object id, 0 when not known) and from where
-- ("web <siteaccess>" or "cli <script>").
--
-- The kernel writes both when content goes to the trash, in the same row and
-- transaction as the rest of it. Until they exist it stores the row without them
-- and keeps writing the old file, so the order of code and update does not
-- matter. They replace <VarDir>/trash/trashed.json, which was local to
-- one web server and outside the database's transactions and backups.
-- update/common/scripts/6.0/movetrashrecords.php copies what that file holds
-- into the columns afterwards.
--

ALTER TABLE ezcontentobject_trash ADD COLUMN trashed_by integer NOT NULL DEFAULT 0;
ALTER TABLE ezcontentobject_trash ADD COLUMN trashed_via varchar(100) NOT NULL DEFAULT '';

--
-- ezprest_authcode: PKCE (RFC 7636) for the OAuth authorization code flow.
-- oauth/authorize stores the code_challenge and code_challenge_method of the request with the code; the token end
-- point checks the code_verifier against them. Without these columns no authorization code can be issued.
-- Run once; a second run stops at "duplicate column name", which means the columns are there.
--
ALTER TABLE ezprest_authcode ADD COLUMN code_challenge varchar(128) DEFAULT NULL;
ALTER TABLE ezprest_authcode ADD COLUMN code_challenge_method varchar(10) DEFAULT NULL;

--
-- OAuth for public and native applications (6.0.15, doc/eng-us/headless/oauth-for-apps.md):
-- ezprest_clients.redirect_uris, the redirect URIs of a client, one per line (endpoint_uri keeps the first);
-- ezprest_authcode.redirect_uri, the redirect_uri a code was issued for, which the token request must repeat;
-- ezprest_token_rotated, the SHA-256 hashes of refresh tokens that were rotated, so their reuse is detected.
-- Without them the OAuth server issues no code and the oauthadmin pages cannot store a client.
-- Run once; a second run stops at "duplicate column name", which means the columns are there.
--
ALTER TABLE ezprest_clients ADD COLUMN redirect_uris longtext;
ALTER TABLE ezprest_authcode ADD COLUMN redirect_uri longtext;
CREATE TABLE IF NOT EXISTS ezprest_token_rotated (
  client_id varchar(200) NOT NULL DEFAULT '',
  expirytime integer NOT NULL DEFAULT '0',
  id varchar(200) NOT NULL DEFAULT '',
  user_id integer NOT NULL DEFAULT '0',
  PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS idx_ezprest_token_rotated_token_rotated_expirytime ON ezprest_token_rotated ( expirytime );
--
-- OpenID Connect (6.0.15, doc/eng-us/headless/openid-connect.md): ezprest_authcode.oidc_nonce, the nonce of the
-- authorization request that the ID token repeats; ezprest_authcode.oidc_auth_time and ezprest_token.oidc_auth_time,
-- when the user signed in (the auth_time claim, carried to every refresh). Without them no authorization code and
-- no token can be stored.
-- Run once; a second run stops at "duplicate column name", which means the columns are there.
--
ALTER TABLE ezprest_authcode ADD COLUMN oidc_auth_time integer NOT NULL DEFAULT '0';
ALTER TABLE ezprest_authcode ADD COLUMN oidc_nonce varchar(255) DEFAULT NULL;
ALTER TABLE ezprest_token ADD COLUMN oidc_auth_time integer NOT NULL DEFAULT '0';

--
-- An index on ezcontentobject_trash.trashed_by: the trash view counts the
-- items per user and filters by user. On a trash of 100,000 rows the list of
-- users took 100 ms without it and 16 ms with it. Created only when missing.
--

CREATE INDEX IF NOT EXISTS ezcontentobject_trash__ezcobj_trash_trashed_by ON ezcontentobject_trash ( trashed_by );

--
-- An index on ezcontentobject.modified: Dashboard > Recent content lists the
-- objects by their modification date, a page at a time, and on a large
-- database that read must be indexed. Created only when missing, under the
-- name a new installation gives it.
--

CREATE INDEX IF NOT EXISTS idx_ezcontentobject_ezcontentobject_modified ON ezcontentobject ( modified );

--
-- The pdf export carries its own footer wording.
--
-- Every page of every export used to read "Exponential PDF export", because
-- those words were written into content/pdf/footer.tpl and there was no way to
-- change them short of overriding the template. The wording now belongs to the
-- export and is set on its own edit page: show_footer says whether the footer
-- carries a line of text at all, footer_text says what it reads. Left empty
-- with the box still ticked, the wording that shipped is used, so an export
-- that predates this change looks exactly as it did.
--

ALTER TABLE ezpdf_export ADD COLUMN show_footer integer NOT NULL DEFAULT 1;
ALTER TABLE ezpdf_export ADD COLUMN footer_text varchar(255) NOT NULL DEFAULT '';

--
-- OPML exports.
--
-- An RSS export can now be written as OPML, which is a list of feeds rather
-- than a list of articles. Such an export has no content source and no class
-- mapping; what it has instead is a set of outlines, one per row below, each
-- naming another export on this installation or a content node. The address is
-- worked out when the document is written, so renaming a feed cannot leave a
-- dead entry behind.
--
-- opml_head carries the OPML head fields - owner, docs, expansion and window
-- state - as json. One column rather than a dozen, because they are written
-- once, read once and never searched on, and an installation with no OPML
-- export never fills it in.
--

ALTER TABLE ezrss_export ADD COLUMN opml_head longtext;

CREATE TABLE `ezrss_export_opml_item` (
  `id` integer NOT NULL PRIMARY KEY AUTOINCREMENT
,  `rssexport_id` integer NOT NULL DEFAULT '0'
,  `parent_id` integer NOT NULL DEFAULT '0'
,  `priority` integer NOT NULL DEFAULT '0'
,  `target_export_id` integer NOT NULL DEFAULT '0'
,  `source_node_id` integer NOT NULL DEFAULT '0'
,  `subnodes` integer NOT NULL DEFAULT '0'
,  `outline_type` varchar(50) DEFAULT 'rss'
,  `outline_text` varchar(255) DEFAULT NULL
,  `title` varchar(255) DEFAULT NULL
,  `description` varchar(255) DEFAULT NULL
,  `category` varchar(255) DEFAULT NULL
,  `language` varchar(50) DEFAULT NULL
,  `xml_url` varchar(255) DEFAULT NULL
,  `html_url` varchar(255) DEFAULT NULL
,  `url` varchar(255) DEFAULT NULL
,  `is_comment` integer NOT NULL DEFAULT '0'
,  `is_breakpoint` integer NOT NULL DEFAULT '0'
,  `created` integer NOT NULL DEFAULT '0'
,  `status` integer NOT NULL DEFAULT '0'
);

CREATE INDEX "idx_ezrss_export_opml_item_ezrss_export_opml_rsseid" ON "ezrss_export_opml_item" (`rssexport_id`);

--
-- podcast_head carries the channel level fields an Apple Podcasts feed needs
-- and no other format has anywhere to put: author, owner name and email,
-- artwork, category and subcategory, explicit, and whether the show is
-- episodic or serial. Json in one column, for the same reason opml_head is:
-- written once, read once, never searched on, and empty on any installation
-- with no podcast.
--

ALTER TABLE ezrss_export ADD COLUMN podcast_head longtext;

--
-- ezorder.siteaccess: the siteaccess (store or site) an order was placed in
-- (doc/eng-us/features/6.0/order-siteaccess.md). The shop records it when the
-- basket becomes an order; the order view and the order lists show it and
-- filter by it. Orders placed before keep '' and are shown as unknown: which
-- siteaccess they came from is not recorded; bin/php/expbackfillordersiteaccess.php
-- infers it from the content tree where it can (dry run unless --apply).
-- Until the column is there the kernel stores and reads orders without it.
-- Run once; a second run stops at "duplicate column name", which means the column is there.
--
ALTER TABLE ezorder ADD COLUMN siteaccess varchar(255) NOT NULL DEFAULT '';

--
-- The order statuses of a whole order lifecycle.
--
-- An installation shipped with three statuses, Pending, Processing and
-- Delivered, so a shop that takes payment, ships parcels or handles returns
-- had to create its own before it could say where an order stood. These are
-- the steps most shops need, as internal statuses (below 1000) that cannot be
-- removed by mistake: payment (Awaiting payment, Paid, Payment failed),
-- fulfilment (On hold, Backordered, Packed, Shipped, Ready for pickup), the
-- end of an order (Completed, Cancelled) and what can follow it (Return
-- requested, Returned, Partially refunded, Refunded).
--
-- A status is only added when no row has its status_id yet, and its id is left
-- to the database, so a custom status that already uses one of those ids keeps
-- it.
--

INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Awaiting payment', 4 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 4);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Paid', 5 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 5);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Payment failed', 6 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 6);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'On hold', 7 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 7);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Backordered', 8 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 8);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Packed', 9 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 9);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Shipped', 10 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 10);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Ready for pickup', 11 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 11);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Completed', 12 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 12);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Cancelled', 13 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 13);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Return requested', 14 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 14);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Returned', 15 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 15);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Partially refunded', 16 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 16);
INSERT INTO ezorder_status (is_active, name, status_id)
  SELECT 1, 'Refunded', 17 WHERE NOT EXISTS (SELECT 1 FROM ezorder_status WHERE status_id = 17);


--
-- The audit index (doc/eng-us/bc/6.0/audit.md, "The index"): one row per audit record (expaudit_event), how far
-- each live channel file has been indexed (expaudit_cursor) and each file's verification state (expaudit_file).
-- The JSON lines files under var/<site>/log/audit/ are the record; these tables are a copy for the console,
-- filled by the auditindex cronjob part and rebuilt from the files at any time. New in 6.0.15.
-- update/common/scripts/6.0/createaudittables.php does the same on any engine (Oracle and MongoDB too)
-- and skips tables that exist.
--
CREATE TABLE expaudit_cursor (
  byte_offset bigint(20) NOT NULL DEFAULT '0',
  channel varchar(32) NOT NULL DEFAULT '',
  file_name varchar(64) NOT NULL DEFAULT '',
  last_hash varchar(80) DEFAULT NULL,
  last_seq INTEGER(11) NOT NULL DEFAULT '0',
  updated_ms bigint(20) NOT NULL DEFAULT '0',
  PRIMARY KEY ( channel, file_name )
);
CREATE TABLE expaudit_event (
  channel varchar(32) NOT NULL DEFAULT '',
  depth INTEGER(4) NOT NULL DEFAULT '0',
  domain_name varchar(16) NOT NULL DEFAULT '',
  engine varchar(16) DEFAULT NULL,
  file_name varchar(64) NOT NULL DEFAULT '',
  id char(26) NOT NULL DEFAULT '',
  imported INTEGER(4) NOT NULL DEFAULT '0',
  ip varchar(64) DEFAULT NULL,
  job_id varchar(32) DEFAULT NULL,
  login varchar(150) DEFAULT NULL,
  module_view varchar(128) DEFAULT NULL,
  name varchar(128) NOT NULL DEFAULT '',
  object_id varchar(64) DEFAULT NULL,
  object_name varchar(255) DEFAULT NULL,
  object_type varchar(32) DEFAULT NULL,
  parent_id char(26) DEFAULT NULL,
  pseudonymised INTEGER(4) NOT NULL DEFAULT '0',
  reason varchar(32) DEFAULT NULL,
  record longtext DEFAULT NULL,
  request_id varchar(40) DEFAULT NULL,
  result varchar(8) DEFAULT NULL,
  run_id varchar(40) DEFAULT NULL,
  search_text longtext DEFAULT NULL,
  seq INTEGER(11) NOT NULL DEFAULT '0',
  session_h varchar(24) DEFAULT NULL,
  severity INTEGER(4) NOT NULL DEFAULT '0',
  siteaccess varchar(64) DEFAULT NULL,
  target_id varchar(64) DEFAULT NULL,
  target_type varchar(32) DEFAULT NULL,
  time_ms bigint(20) NOT NULL DEFAULT '0',
  ua varchar(128) DEFAULT NULL,
  user_id INTEGER(11) DEFAULT NULL,
  verb varchar(32) DEFAULT NULL,
  PRIMARY KEY ( id )
);
CREATE  INDEX expaudit_event_domain ON expaudit_event  ( domain_name, severity, time_ms );
CREATE  UNIQUE INDEX expaudit_event_file_seq ON expaudit_event  ( channel, file_name, seq );
CREATE  INDEX expaudit_event_ip ON expaudit_event  ( ip, time_ms );
CREATE  INDEX expaudit_event_job ON expaudit_event  ( job_id );
CREATE  INDEX expaudit_event_name ON expaudit_event  ( name, time_ms );
CREATE  INDEX expaudit_event_object ON expaudit_event  ( object_type, object_id, time_ms );
CREATE  INDEX expaudit_event_parent ON expaudit_event  ( parent_id );
CREATE  INDEX expaudit_event_request ON expaudit_event  ( request_id );
CREATE  INDEX expaudit_event_result ON expaudit_event  ( result, time_ms );
CREATE  INDEX expaudit_event_time ON expaudit_event  ( time_ms );
CREATE  INDEX expaudit_event_user ON expaudit_event  ( user_id, time_ms );
CREATE TABLE expaudit_file (
  archive_path varchar(255) DEFAULT NULL,
  break_line INTEGER(11) NOT NULL DEFAULT '0',
  channel varchar(32) NOT NULL DEFAULT '',
  file_name varchar(64) NOT NULL DEFAULT '',
  records INTEGER(11) NOT NULL DEFAULT '0',
  state varchar(16) NOT NULL DEFAULT 'live',
  verified varchar(16) NOT NULL DEFAULT 'unchecked',
  verified_ms bigint(20) NOT NULL DEFAULT '0',
  PRIMARY KEY ( channel, file_name )
);

-- Full-text search: an FTS5 table over search_text (external content; the trigram tokenizer of SQLite 3.34+,
-- so a search finds a part of a word as LIKE does). Without FTS5 or trigram in the SQLite build,
-- leave the statement out: search uses LIKE.
CREATE VIRTUAL TABLE expaudit_event_fts USING fts5(search_text, content='expaudit_event', content_rowid='rowid', tokenize='trigram');

-- Bookmark folders.
--
-- A user can organise bookmarks in a tree of virtual folders. folder_id is the folder
-- of a bookmark (0 is the top level, so every existing bookmark stays where it was
-- and nothing needs to be migrated), priority is the order within the folder.
-- expbookmark_folder holds the folders: parent_id 0 is the top level.
ALTER TABLE ezcontentbrowsebookmark ADD COLUMN folder_id integer NOT NULL DEFAULT 0;
ALTER TABLE ezcontentbrowsebookmark ADD COLUMN priority integer NOT NULL DEFAULT 0;
CREATE INDEX ezcontentbrowsebookmark_folder ON ezcontentbrowsebookmark ( user_id, folder_id );
CREATE TABLE expbookmark_folder (
  created integer NOT NULL DEFAULT 0,
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  name varchar(255) NOT NULL DEFAULT '',
  parent_id integer NOT NULL DEFAULT 0,
  priority integer NOT NULL DEFAULT 0,
  user_id integer NOT NULL DEFAULT 0
);
CREATE INDEX expbookmark_folder_user ON expbookmark_folder ( user_id, parent_id );

-- Bookmarks of system pages (doc/eng-us/features/6.0/bookmarks-of-system-pages.md).
--
-- A bookmark can point to a page of a module view (setup/systemupgrade, audit/console ...)
-- instead of a node. Such a bookmark is a row of ezcontentbrowsebookmark with node_id 0, so
-- it has a name, a folder and a place in its folder like every other; expbookmark_view holds
-- its address (module_uri, without the siteaccess). New table only: node bookmarks do not
-- change. Written with IF NOT EXISTS, so running these statements again changes nothing.
-- The table has the address parsed as well: module_name, view_name and view_parameters (JSON of the
-- ordered, unordered and query parameters), so bookmarks are found and moved by module and view.
-- SQLite cannot add a column only when it is missing: a table made by an early 6.0.15 build, with
-- the address alone, gets them from update/common/scripts/6.0/createbookmarkviewtable.php or
-- ./console exp:upgrade --apply, which also fill them and add their index (expbookmark_view_module,
-- left out here because it would fail on such a table); until then the kernel reads the address alone.
CREATE TABLE IF NOT EXISTS expbookmark_view (
  bookmark_id integer NOT NULL DEFAULT 0,
  created integer NOT NULL DEFAULT 0,
  module_name varchar(100) NOT NULL DEFAULT '',
  module_uri longtext,
  user_id integer NOT NULL DEFAULT 0,
  view_name varchar(100) NOT NULL DEFAULT '',
  view_parameters longtext,
  PRIMARY KEY ( bookmark_id )
);
CREATE INDEX IF NOT EXISTS expbookmark_view_user ON expbookmark_view ( user_id );

-- E-mail preferences and consent.
--
-- New tables only; nothing existing changes. Mail without a category is sent as before, so the update can run
-- before or after the code. The site secret of the links is generated on first use into
-- settings/override/mailpreferences.ini.append.php.
CREATE TABLE expmail_category (
  created integer NOT NULL DEFAULT 0,
  default_on integer NOT NULL DEFAULT 0,
  description text,
  double_opt_in integer NOT NULL DEFAULT 0,
  essential integer NOT NULL DEFAULT 0,
  frequencies varchar(100) NOT NULL DEFAULT '',
  handler_class varchar(255) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  identifier varchar(100) NOT NULL DEFAULT '',
  modified integer NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL DEFAULT '',
  priority integer NOT NULL DEFAULT 0
);
CREATE UNIQUE INDEX expmail_category_identifier ON expmail_category ( identifier );
CREATE TABLE expmail_consent_log (
  action varchar(30) NOT NULL DEFAULT '',
  actor_user_id integer NOT NULL DEFAULT 0,
  anonymised integer NOT NULL DEFAULT 0,
  category varchar(100) NOT NULL DEFAULT '',
  created integer NOT NULL DEFAULT 0,
  email varchar(255) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  ip varchar(64) NOT NULL DEFAULT '',
  new_value varchar(100) NOT NULL DEFAULT '',
  old_value varchar(100) NOT NULL DEFAULT '',
  recipient_key varchar(80) NOT NULL DEFAULT '',
  siteaccess varchar(100) NOT NULL DEFAULT '',
  source varchar(20) NOT NULL DEFAULT '',
  user_id integer NOT NULL DEFAULT 0,
  wording text
);
CREATE INDEX expmail_consent_log_created ON expmail_consent_log ( created );
CREATE INDEX expmail_consent_log_recipient ON expmail_consent_log ( recipient_key, created );
CREATE INDEX expmail_consent_log_user ON expmail_consent_log ( user_id );
CREATE TABLE expmail_pending (
  category varchar(100) NOT NULL DEFAULT '',
  created integer NOT NULL DEFAULT 0,
  data text,
  expires integer NOT NULL DEFAULT 0,
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  kind varchar(20) NOT NULL DEFAULT '',
  recipient_key varchar(80) NOT NULL DEFAULT '',
  user_id integer NOT NULL DEFAULT 0
);
CREATE INDEX expmail_pending_expires ON expmail_pending ( expires );
CREATE INDEX expmail_pending_recipient ON expmail_pending ( recipient_key, kind );
CREATE TABLE expmail_preference (
  category varchar(100) NOT NULL DEFAULT '',
  created integer NOT NULL DEFAULT 0,
  frequency varchar(20) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  modified integer NOT NULL DEFAULT 0,
  recipient_key varchar(80) NOT NULL DEFAULT '',
  state varchar(20) NOT NULL DEFAULT '',
  user_id integer NOT NULL DEFAULT 0
);
CREATE INDEX expmail_preference_category ON expmail_preference ( category, state );
CREATE UNIQUE INDEX expmail_preference_recipient ON expmail_preference ( recipient_key, category );
CREATE INDEX expmail_preference_user ON expmail_preference ( user_id );
CREATE TABLE expmail_suppression (
  created integer NOT NULL DEFAULT 0,
  created_by integer NOT NULL DEFAULT 0,
  email_hash varchar(64) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  note text,
  reason varchar(30) NOT NULL DEFAULT ''
);
CREATE UNIQUE INDEX expmail_suppression_hash ON expmail_suppression ( email_hash );

-- Personal API keys (doc/eng-us/guides/api-keys.md).
--
-- One row per key a user made on the API access page (apikey/list). key_prefix is the
-- public part of the key (expk_<id>); the secret is never stored, only secret_hash,
-- HMAC-SHA-256 of the secret keyed with the row's own salt. scopes is a space separated
-- list of the scope ids of rest.ini [ApiKeySettings]. expires, last_used and revoked are
-- timestamps (0 = never / not yet). Written with IF NOT EXISTS, so running these
-- statements again changes nothing.
CREATE TABLE IF NOT EXISTS expapikey (
  created integer NOT NULL DEFAULT 0,
  created_by integer NOT NULL DEFAULT 0,
  expires integer NOT NULL DEFAULT 0,
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  key_prefix varchar(40) NOT NULL DEFAULT '',
  last_ip varchar(64) NOT NULL DEFAULT '',
  last_used integer NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL DEFAULT '',
  revoked integer NOT NULL DEFAULT 0,
  revoked_by integer NOT NULL DEFAULT 0,
  salt varchar(64) NOT NULL DEFAULT '',
  scopes varchar(255) NOT NULL DEFAULT '',
  secret_hash varchar(128) NOT NULL DEFAULT '',
  user_id integer NOT NULL DEFAULT 0
);
CREATE UNIQUE INDEX IF NOT EXISTS expapikey_prefix ON expapikey ( key_prefix );
CREATE INDEX IF NOT EXISTS expapikey_user ON expapikey ( user_id );

-- The run history of the import and export tools (doc/eng-us/features/6.0/transfer-runs.md).
--
-- One row per run of a tool of the transfer registry (Export, CIE, Imports ...): tool is the registry id
-- (transfer.xrowextract), direction import or export, kind export, import, dry_run, retry or undo, state queued,
-- running, done, failed or cancelled; the counts, the duration in seconds, the engine that ran it (expqueue,
-- contentjob, process) with its job (job_ref), the tool's own job or run (tool_ref), a file reference relative to
-- the tool (never a path) and the link to the tool's own page of the run. Written with IF NOT EXISTS, so running
-- these statements again changes nothing.
CREATE TABLE IF NOT EXISTS exp_transfer_run (
  bytes integer NOT NULL DEFAULT 0,
  created integer NOT NULL DEFAULT 0,
  detail longtext,
  detail_url varchar(255) NOT NULL DEFAULT '',
  direction varchar(10) NOT NULL DEFAULT '',
  duration integer NOT NULL DEFAULT 0,
  engine varchar(16) NOT NULL DEFAULT '',
  error varchar(255) NOT NULL DEFAULT '',
  file_ref varchar(255) NOT NULL DEFAULT '',
  finished integer NOT NULL DEFAULT 0,
  format varchar(32) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  job_ref varchar(64) NOT NULL DEFAULT '',
  kind varchar(20) NOT NULL DEFAULT '',
  modified integer NOT NULL DEFAULT 0,
  rows_done integer NOT NULL DEFAULT 0,
  rows_failed integer NOT NULL DEFAULT 0,
  rows_total integer NOT NULL DEFAULT 0,
  scope varchar(20) NOT NULL DEFAULT '',
  scope_ref varchar(255) NOT NULL DEFAULT '',
  siteaccess varchar(64) NOT NULL DEFAULT '',
  started integer NOT NULL DEFAULT 0,
  state varchar(16) NOT NULL DEFAULT '',
  title varchar(255) NOT NULL DEFAULT '',
  tool varchar(64) NOT NULL DEFAULT '',
  tool_ref varchar(64) NOT NULL DEFAULT '',
  user_id integer NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS exp_transfer_run_started ON exp_transfer_run ( started );
CREATE INDEX IF NOT EXISTS exp_transfer_run_tool ON exp_transfer_run ( tool, started );
CREATE INDEX IF NOT EXISTS exp_transfer_run_toolref ON exp_transfer_run ( tool, tool_ref );
CREATE INDEX IF NOT EXISTS exp_transfer_run_user ON exp_transfer_run ( user_id );

-- The named database connections of the data tables (doc/eng-us/features/6.0/data-tables.md).
--
-- One row per connection made in the administration (Setup > Data tables > Connections): its identifier, the
-- engine (sqlite, mysql, postgresql, oracle, sqlserver, mongodb), server, port, database (for SQLite the file) and
-- user, and the NAME of the secret that holds its password (never the password). The administration creates the
-- table when it is missing. Written with IF NOT EXISTS, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS exp_data_connection (
  created integer NOT NULL DEFAULT 0,
  creator_id integer NOT NULL DEFAULT 0,
  database_name varchar(255) NOT NULL DEFAULT '',
  description varchar(255) NOT NULL DEFAULT '',
  engine varchar(32) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  identifier varchar(64) NOT NULL DEFAULT '',
  modified integer NOT NULL DEFAULT 0,
  modifier_id integer NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL DEFAULT '',
  options longtext,
  port integer NOT NULL DEFAULT 0,
  read_only integer NOT NULL DEFAULT 0,
  secret varchar(128) NOT NULL DEFAULT '',
  server varchar(255) NOT NULL DEFAULT '',
  user_name varchar(255) NOT NULL DEFAULT ''
);
CREATE UNIQUE INDEX IF NOT EXISTS exp_data_connection_identifier ON exp_data_connection ( identifier );

-- The kernel's secret store (doc/eng-us/features/6.0/secret-store.md).
--
-- One row per secret of a tool (a connection's password, an import source's token): its name, the tool it belongs
-- to (scope), and its value encrypted with XChaCha20-Poly1305 under the store's key (key_id names the key, never
-- holds it). The administration (Setup > Secrets) shows names only, and creates the table when it is missing.
-- Written with IF NOT EXISTS, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS exp_secret (
  ciphertext longtext,
  created integer NOT NULL DEFAULT 0,
  creator_id integer NOT NULL DEFAULT 0,
  description varchar(255) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  key_id varchar(16) NOT NULL DEFAULT '',
  modified integer NOT NULL DEFAULT 0,
  modifier_id integer NOT NULL DEFAULT 0,
  name varchar(128) NOT NULL DEFAULT '',
  scope varchar(64) NOT NULL DEFAULT ''
);
CREATE UNIQUE INDEX IF NOT EXISTS exp_secret_name ON exp_secret ( name );
CREATE INDEX IF NOT EXISTS exp_secret_scope ON exp_secret ( scope );

--
-- Webhook end points kept in the database (doc/eng-us/headless/webhooks-api.md, "End points in the database").
--
-- One row per end point, beside the end points of graphql.ini: its name, its address, its filters as JSON
-- (settings), the NAME of its signing secret in the secret store (never the secret) and whether it is on. The set
-- webhooks of the API and Setup > GraphQL create end points here; ./console exp:graphql:webhooks --import moves
-- the ones of settings/override here.
-- Written with IF NOT EXISTS, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS exp_webhook_endpoint (
  created integer NOT NULL DEFAULT 0,
  creator_id integer NOT NULL DEFAULT 0,
  enabled integer NOT NULL DEFAULT 1,
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  modified integer NOT NULL DEFAULT 0,
  modifier_id integer NOT NULL DEFAULT 0,
  name varchar(40) NOT NULL DEFAULT '',
  secret varchar(128) NOT NULL DEFAULT '',
  settings longtext,
  url varchar(1000) NOT NULL DEFAULT ''
);
CREATE UNIQUE INDEX IF NOT EXISTS exp_webhook_endpoint_name ON exp_webhook_endpoint ( name );

--
-- Content edit locks (doc/eng-us/features/6.0/content-edit-locks.md).
--
-- One row per object and language held for editing: who holds it, since when and until when, and who broke it
-- (broken_by, so the holder is told at the next store). Written only with content.ini [EditLockSettings]
-- Enabled=true; expired rows are removed by the cronjob part unlock.
-- Written with IF NOT EXISTS, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS ezcontentobject_lock (
  acquired integer NOT NULL DEFAULT 0,
  broken_by integer NOT NULL DEFAULT 0,
  contentobject_id integer NOT NULL DEFAULT 0,
  expires integer NOT NULL DEFAULT 0,
  language_code varchar(20) NOT NULL DEFAULT '',
  user_id integer NOT NULL DEFAULT 0,
  PRIMARY KEY ( contentobject_id, language_code )
);
CREATE INDEX IF NOT EXISTS ezcontentobject_lock_expires ON ezcontentobject_lock ( expires );
CREATE INDEX IF NOT EXISTS ezcontentobject_lock_user ON ezcontentobject_lock ( user_id );

-- The synchronisation between content and data tables (doc/eng-us/features/6.0/data-tables.md, "Synchronisation").
--
-- exp_data_sync holds the definitions (class, content class, node, map, key, direction, mode, conflict rule),
-- exp_data_sync_link the pairing of a row and an object with the hashes of both at the last run, and
-- exp_data_sync_conflict the conflicts of the rule "ask" until they are resolved in the administration. The page
-- Setup > Data tables > Synchronisations creates them when they are missing.
-- Written with IF NOT EXISTS, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS exp_data_sync (
  class_name varchar(128) NOT NULL DEFAULT '',
  conflict_rule varchar(16) NOT NULL DEFAULT '',
  content_class varchar(128) NOT NULL DEFAULT '',
  created integer NOT NULL DEFAULT 0,
  creator_id integer NOT NULL DEFAULT 0,
  direction varchar(16) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  interval_seconds integer NOT NULL DEFAULT 0,
  key_columns varchar(255) NOT NULL DEFAULT '',
  last_run integer NOT NULL DEFAULT 0,
  last_run_id integer NOT NULL DEFAULT 0,
  map longtext,
  modified integer NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL DEFAULT '',
  next_run integer NOT NULL DEFAULT 0,
  options longtext,
  run_mode varchar(16) NOT NULL DEFAULT '',
  state varchar(16) NOT NULL DEFAULT '',
  subtree_node_id integer NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS exp_data_sync_mode ON exp_data_sync ( run_mode, state );
CREATE TABLE IF NOT EXISTS exp_data_sync_conflict (
  content_values longtext,
  detected integer NOT NULL DEFAULT 0,
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  link_id integer NOT NULL DEFAULT 0,
  object_id integer NOT NULL DEFAULT 0,
  resolution varchar(16) NOT NULL DEFAULT '',
  resolved integer NOT NULL DEFAULT 0,
  resolver_id integer NOT NULL DEFAULT 0,
  row_key varchar(255) NOT NULL DEFAULT '',
  row_values longtext,
  state varchar(16) NOT NULL DEFAULT '',
  sync_id integer NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS exp_data_sync_conflict_state ON exp_data_sync_conflict ( sync_id, state );
CREATE TABLE IF NOT EXISTS exp_data_sync_link (
  content_hash varchar(32) NOT NULL DEFAULT '',
  content_modified integer NOT NULL DEFAULT 0,
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  object_id integer NOT NULL DEFAULT 0,
  row_hash varchar(32) NOT NULL DEFAULT '',
  row_key varchar(255) NOT NULL DEFAULT '',
  row_modified integer NOT NULL DEFAULT 0,
  sync_id integer NOT NULL DEFAULT 0,
  synced integer NOT NULL DEFAULT 0
);
CREATE UNIQUE INDEX IF NOT EXISTS exp_data_sync_link_key ON exp_data_sync_link ( sync_id, row_key );
CREATE INDEX IF NOT EXISTS exp_data_sync_link_object ON exp_data_sync_link ( sync_id, object_id );

-- The signed-in sessions of the users, "Your devices" (doc/eng-us/features/6.0/user-sessions.md).
--
-- One row per sign-in: when it started and was last used, the address, the User-Agent header and what it names, the
-- sign-in method, Remember me, and when and why it ended. The row is found by the SHA-256 of a random token kept in
-- the session; neither the token nor the session id is stored. Without the table nothing is tracked and every page
-- works as before; update/common/scripts/6.0/createusersessiontable.php creates it on any engine.
-- Written with IF NOT EXISTS, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS expuser_session (
  browser varchar(64) NOT NULL DEFAULT '',
  created integer NOT NULL DEFAULT 0,
  device_type varchar(16) NOT NULL DEFAULT '',
  end_reason varchar(32) NOT NULL DEFAULT '',
  ended integer NOT NULL DEFAULT 0,
  ended_by integer NOT NULL DEFAULT 0,
  first_ip varchar(64) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  last_active integer NOT NULL DEFAULT 0,
  last_ip varchar(64) NOT NULL DEFAULT '',
  method varchar(32) NOT NULL DEFAULT '',
  os varchar(64) NOT NULL DEFAULT '',
  remember_until integer NOT NULL DEFAULT 0,
  siteaccess varchar(64) NOT NULL DEFAULT '',
  token_hash varchar(64) NOT NULL DEFAULT '',
  user_agent varchar(512) NOT NULL DEFAULT '',
  user_id integer NOT NULL DEFAULT 0
);
CREATE UNIQUE INDEX IF NOT EXISTS expuser_session_token ON expuser_session ( token_hash );
CREATE INDEX IF NOT EXISTS expuser_session_user ON expuser_session ( user_id, ended );
CREATE INDEX IF NOT EXISTS expuser_session_active ON expuser_session ( ended, last_active );

--
-- What a signed-in session adds to its row of expuser_session (doc/eng-us/features/6.0/user-sessions.md): the host
-- the sign-in was made on, the country and place a local GeoIP database names (empty without one) and the second
-- step of the sign-in (totp, email, recovery). One row per session, removed with it. Without the table the sessions
-- are tracked as before, without these details; update/common/scripts/6.0/createusersessiontable.php creates it on
-- any engine. Written with IF NOT EXISTS, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS expuser_session_info (
  auth_detail varchar(32) NOT NULL DEFAULT '',
  country varchar(2) NOT NULL DEFAULT '',
  host varchar(255) NOT NULL DEFAULT '',
  location varchar(128) NOT NULL DEFAULT '',
  session_id integer NOT NULL DEFAULT 0,
  user_id integer NOT NULL DEFAULT 0,
  PRIMARY KEY ( session_id )
);
CREATE INDEX IF NOT EXISTS expuser_session_info_user ON expuser_session_info ( user_id );

--
-- ezuser.login: one account per login.
--
-- A new installation has a unique index on ezuser.login from the kernel schema.
-- On an upgrade this file does not add it: the statement fails on a database
-- where two accounts have the same login. Add it with the command, which lists
-- the duplicates first (also logins that differ only in case, which signing in
-- cannot tell apart) and adds the index only when there are none:
--
--   ./console exp:user-login-check              (report, changes nothing)
--   ./console exp:user-login-check --fix-index  (adds the index after a clean report)
--
-- What --fix-index runs on SQLite, in one transaction, keeping the name of the
-- index the database has (ezuser_login or idx_ezuser_ezuser_login):
--
-- DROP INDEX ezuser_login;
-- CREATE UNIQUE INDEX ezuser_login ON ezuser ( login );

-- Passkeys (doc/eng-us/guides/passkeys.md).
--
-- One row per passkey (WebAuthn credential) a user registered on user/passkeys. credential_id
-- and public_key are base64url (the COSE key the authenticator sent); credential_hash is the
-- SHA-256 (hex) of the credential id, what a sign-in looks the passkey up by. user_handle is
-- the random handle the browser keeps with the passkey (never the user id). sign_count is the
-- authenticator's signature counter; created and last_used are timestamps (0 = not yet).
-- Written with IF NOT EXISTS, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS exppasskey (
  aaguid varchar(36) NOT NULL DEFAULT '',
  algorithm integer NOT NULL DEFAULT 0,
  backup_eligible integer NOT NULL DEFAULT 0,
  backup_state integer NOT NULL DEFAULT 0,
  created integer NOT NULL DEFAULT 0,
  credential_hash varchar(64) NOT NULL DEFAULT '',
  credential_id longtext,
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  last_ip varchar(64) NOT NULL DEFAULT '',
  last_used integer NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL DEFAULT '',
  public_key longtext,
  sign_count integer NOT NULL DEFAULT 0,
  transports varchar(255) NOT NULL DEFAULT '',
  user_handle varchar(128) NOT NULL DEFAULT '',
  user_id integer NOT NULL DEFAULT 0
);
CREATE UNIQUE INDEX IF NOT EXISTS exppasskey_credential ON exppasskey ( credential_hash );
CREATE INDEX IF NOT EXISTS exppasskey_user ON exppasskey ( user_id );

-- Help maintained as content (doc/eng-us/features/6.0/help-content.md): exphelp_help_id records every help_id that
-- was Released and the object it belongs to, so the validator reports a help_id that was renamed or reused (clients
-- call it); exphelp_feedback keeps the answers to "Was this helpful?": the topic, yes or no, a reason from a fixed
-- list and the day, nothing about who answered. Without the tables both features are off and every page works as
-- before; ./console exp:help:content install creates them on any engine.
-- Written with IF NOT EXISTS, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS exphelp_help_id (
  help_id varchar(80) NOT NULL DEFAULT '' PRIMARY KEY,
  object_id integer NOT NULL DEFAULT '0',
  released integer NOT NULL DEFAULT '0'
);
CREATE INDEX IF NOT EXISTS exphelp_help_id_object ON exphelp_help_id ( object_id );
CREATE TABLE IF NOT EXISTS exphelp_feedback (
  created integer NOT NULL DEFAULT '0',
  help_id varchar(80) NOT NULL DEFAULT '',
  helpful integer NOT NULL DEFAULT '0',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  language varchar(20) NOT NULL DEFAULT '',
  object_id integer NOT NULL DEFAULT '0',
  reason varchar(32) NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS exphelp_feedback_object ON exphelp_feedback ( object_id, created );
CREATE INDEX IF NOT EXISTS exphelp_feedback_created ON exphelp_feedback ( created );

-- expuser_audit: the user audit log (doc/eng-us/features/6.0/user-audit.md). One row per security event about a user
-- account or a user group (a change with its fields before and after, a sign-in, a refused attempt, a role
-- assignment): who, when, where (siteaccess, host, the address as the audit's privacy rules leave it), whom and what.
-- Filled from the audit records of the access channel; read on user/audit. Never a password, a hash or a secret.
-- Written with IF NOT EXISTS, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS expuser_audit (
  actor_id integer NOT NULL DEFAULT '0',
  actor_login varchar(150) NOT NULL DEFAULT '',
  client_ip varchar(64) NOT NULL DEFAULT '',
  created integer NOT NULL DEFAULT '0',
  event_id varchar(26) NOT NULL DEFAULT '',
  event_name varchar(128) NOT NULL DEFAULT '',
  host varchar(255) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  module_view varchar(128) NOT NULL DEFAULT '',
  reason varchar(64) NOT NULL DEFAULT '',
  request_id varchar(40) NOT NULL DEFAULT '',
  result varchar(16) NOT NULL DEFAULT '',
  siteaccess varchar(64) NOT NULL DEFAULT '',
  target_id integer NOT NULL DEFAULT '0',
  target_login varchar(150) NOT NULL DEFAULT '',
  target_type varchar(16) NOT NULL DEFAULT '',
  time_ms integer NOT NULL DEFAULT '0',
  value_after longtext,
  value_before longtext
);
CREATE UNIQUE INDEX IF NOT EXISTS expuser_audit_event ON expuser_audit ( event_id );
CREATE INDEX IF NOT EXISTS expuser_audit_target ON expuser_audit ( target_id, created );
CREATE INDEX IF NOT EXISTS expuser_audit_actor ON expuser_audit ( actor_id, created );
CREATE INDEX IF NOT EXISTS expuser_audit_name ON expuser_audit ( event_name, created );
CREATE INDEX IF NOT EXISTS expuser_audit_created ON expuser_audit ( created );

-- expupgrade_step: the older record of exp:upgrade, which only a pre-release of 6.0.15 had (no released
-- version has it). exp_migration below replaces it: its rows are copied over and the table is dropped at the
-- end of this section. Created empty here when it is missing, so the copy below can read it on every
-- installation; the upgrade step 6.0.15-upgrade-record-table does the same from the console.
CREATE TABLE IF NOT EXISTS expupgrade_step (
  applied_at integer NOT NULL DEFAULT '0',
  applied_by varchar(150) NOT NULL DEFAULT '',
  checksum varchar(64) NOT NULL DEFAULT '',
  duration_ms integer NOT NULL DEFAULT '0',
  engine varchar(30) NOT NULL DEFAULT '',
  message varchar(1000) NOT NULL DEFAULT '',
  stage varchar(20) NOT NULL DEFAULT '',
  state varchar(20) NOT NULL DEFAULT '',
  step_id varchar(150) NOT NULL DEFAULT '' PRIMARY KEY,
  version varchar(30) NOT NULL DEFAULT ''
);

-- exp_static_run and exp_static_page: the record of static publishing, one row per publish or rollback of a
-- target and one per page of a target as last published (the upgrade step 6.0.15-static-publish-tables makes
-- them). Written with IF NOT EXISTS, so running these statements again changes nothing.

CREATE TABLE IF NOT EXISTS exp_static_page (
  built_at integer NOT NULL DEFAULT '0',
  hash varchar(64) NOT NULL DEFAULT '',
  node_id integer NOT NULL DEFAULT '0',
  page_bytes integer NOT NULL DEFAULT '0',
  path varchar(255) NOT NULL DEFAULT '',
  stale integer NOT NULL DEFAULT '0',
  target varchar(50) NOT NULL DEFAULT '',
  PRIMARY KEY ( target, path )
);
CREATE INDEX IF NOT EXISTS exp_static_page_node ON exp_static_page ( node_id );
CREATE TABLE IF NOT EXISTS exp_static_run (
  added integer NOT NULL DEFAULT '0',
  bytes integer NOT NULL DEFAULT '0',
  changed integer NOT NULL DEFAULT '0',
  commit_id varchar(64) NOT NULL DEFAULT '',
  files integer NOT NULL DEFAULT '0',
  finished_at integer NOT NULL DEFAULT '0',
  kind varchar(20) NOT NULL DEFAULT '',
  message varchar(1000) NOT NULL DEFAULT '',
  pages integer NOT NULL DEFAULT '0',
  push_state varchar(20) NOT NULL DEFAULT '',
  removed integer NOT NULL DEFAULT '0',
  run_by varchar(150) NOT NULL DEFAULT '',
  run_id varchar(64) NOT NULL DEFAULT '' PRIMARY KEY,
  started_at integer NOT NULL DEFAULT '0',
  state varchar(20) NOT NULL DEFAULT '',
  tag_name varchar(150) NOT NULL DEFAULT '',
  target varchar(50) NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS exp_static_run_target ON exp_static_run ( target, started_at );

-- exp_migration and exp_migration_run: the migration record (one row per migration, the key is its source and
-- id) and its runs; exp:upgrade writes its steps there as migrations of the source "kernel" (the upgrade step
-- 6.0.15-migration-tables makes them). Written with IF NOT EXISTS, the copy leaves out a row that exp_migration
-- has already and the table expupgrade_step is gone afterwards, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS exp_migration (
  caption_id varchar(150) NOT NULL DEFAULT '',
  checksum varchar(64) NOT NULL DEFAULT '',
  duration_ms integer NOT NULL DEFAULT '0',
  engine varchar(30) NOT NULL DEFAULT '',
  environment varchar(50) NOT NULL DEFAULT '',
  file_path varchar(255) NOT NULL DEFAULT '',
  finished_at integer NOT NULL DEFAULT '0',
  message varchar(1000) NOT NULL DEFAULT '',
  migration_id varchar(150) NOT NULL DEFAULT '',
  revision varchar(64) NOT NULL DEFAULT '',
  run_by varchar(150) NOT NULL DEFAULT '',
  run_id varchar(64) NOT NULL DEFAULT '',
  source varchar(100) NOT NULL DEFAULT '',
  stage varchar(20) NOT NULL DEFAULT '',
  started_at integer NOT NULL DEFAULT '0',
  state varchar(20) NOT NULL DEFAULT '',
  version varchar(30) NOT NULL DEFAULT '',
  PRIMARY KEY ( source, migration_id )
);
CREATE INDEX IF NOT EXISTS exp_migration_run_id ON exp_migration ( run_id );
CREATE TABLE IF NOT EXISTS exp_migration_run (
  caption_post varchar(150) NOT NULL DEFAULT '',
  caption_pre varchar(150) NOT NULL DEFAULT '',
  commit_id varchar(64) NOT NULL DEFAULT '',
  environment varchar(50) NOT NULL DEFAULT '',
  finished_at integer NOT NULL DEFAULT '0',
  log_file varchar(255) NOT NULL DEFAULT '',
  message varchar(1000) NOT NULL DEFAULT '',
  push_state varchar(20) NOT NULL DEFAULT '',
  run_by varchar(150) NOT NULL DEFAULT '',
  run_id varchar(64) NOT NULL DEFAULT '' PRIMARY KEY,
  started_at integer NOT NULL DEFAULT '0',
  state varchar(20) NOT NULL DEFAULT '',
  tag_name varchar(150) NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS exp_migration_run_started ON exp_migration_run ( started_at );
INSERT INTO exp_migration ( source, migration_id, stage, version, state, started_at, finished_at, duration_ms, run_by, engine, checksum, message, caption_id )
  SELECT 'kernel', s.step_id, s.stage, s.version, s.state,
         CASE WHEN s.applied_at > 0 THEN max( s.applied_at - CAST( ROUND( s.duration_ms / 1000.0 ) AS integer ), 0 ) ELSE 0 END,
         s.applied_at, s.duration_ms, s.applied_by, s.engine, s.checksum, s.message,
         CASE WHEN s.stage = 'caption' AND s.step_id LIKE 'caption:%' THEN substr( s.step_id, 9 ) ELSE '' END
    FROM expupgrade_step s
   WHERE NOT EXISTS ( SELECT 1 FROM exp_migration m WHERE m.source = 'kernel' AND m.migration_id = s.step_id );
DROP TABLE IF EXISTS expupgrade_step;

-- exp_migration_recording and exp_migration_recording_event: the recordings of changes for migrations (one row per
-- recording, one row per recorded change with the migration step it stands for as JSON in payload). The upgrade
-- step 6.0.15-migration-recording-tables does the same. New tables only, written with IF NOT EXISTS, so running
-- these statements again changes nothing.
CREATE TABLE IF NOT EXISTS exp_migration_recording (
  environment varchar(50) NOT NULL DEFAULT '',
  event_count integer NOT NULL DEFAULT '0',
  kind varchar(20) NOT NULL DEFAULT '',
  label varchar(255) NOT NULL DEFAULT '',
  message varchar(1000) NOT NULL DEFAULT '',
  recording_id varchar(64) NOT NULL DEFAULT '' PRIMARY KEY,
  started_at integer NOT NULL DEFAULT '0',
  state varchar(20) NOT NULL DEFAULT '',
  stopped_at integer NOT NULL DEFAULT '0',
  user_id integer NOT NULL DEFAULT '0'
);
CREATE INDEX IF NOT EXISTS exp_migration_recording_state ON exp_migration_recording ( state );
CREATE TABLE IF NOT EXISTS exp_migration_recording_event (
  actor_id integer NOT NULL DEFAULT '0',
  audit_name varchar(100) NOT NULL DEFAULT '',
  event_id varchar(32) NOT NULL DEFAULT '',
  payload longtext DEFAULT NULL,
  recorded_at integer NOT NULL DEFAULT '0',
  recording_id varchar(64) NOT NULL DEFAULT '',
  step_mode varchar(20) NOT NULL DEFAULT '',
  step_type varchar(50) NOT NULL DEFAULT '',
  subject varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY ( recording_id, event_id )
);

-- exp_migration_deploy and exp_migration_deploy_host: the record of the deploys of migrations to remotes (one row
-- per deploy, one per remote of it; exp:migration:deploy and Setup > Migrations > Deploys). The upgrade step
-- 6.0.15-migration-deploy-tables makes them the same way.
CREATE TABLE IF NOT EXISTS exp_migration_deploy (
  deploy_id varchar(64) NOT NULL DEFAULT '' PRIMARY KEY,
  finished_at integer NOT NULL DEFAULT '0',
  in_sync integer NOT NULL DEFAULT '0',
  message varchar(1000) NOT NULL DEFAULT '',
  mode varchar(20) NOT NULL DEFAULT '',
  next_stage integer NOT NULL DEFAULT '0',
  run_by varchar(150) NOT NULL DEFAULT '',
  stages integer NOT NULL DEFAULT '0',
  started_at integer NOT NULL DEFAULT '0',
  state varchar(20) NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS exp_migration_deploy_started ON exp_migration_deploy ( started_at );

CREATE TABLE IF NOT EXISTS exp_migration_deploy_host (
  address varchar(255) NOT NULL DEFAULT '',
  applied integer NOT NULL DEFAULT '0',
  caption varchar(150) NOT NULL DEFAULT '',
  deploy_id varchar(64) NOT NULL DEFAULT '',
  environment varchar(50) NOT NULL DEFAULT '',
  message varchar(1000) NOT NULL DEFAULT '',
  remote_id varchar(64) NOT NULL DEFAULT '',
  stage integer NOT NULL DEFAULT '0',
  state varchar(20) NOT NULL DEFAULT '',
  transport varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY ( deploy_id, remote_id )
);
CREATE INDEX IF NOT EXISTS exp_migration_deploy_host_remote ON exp_migration_deploy_host ( remote_id );

-- exp_url_redirect, exp_urlmap_batch and exp_urlmap_batch_item: the redirects checked on the full request (path and
-- query) before the URL aliases, and the record of URL map imports, so that each can be undone (the upgrade step
-- 6.0.15-url-map makes them the same way). Written with IF NOT EXISTS, so running these statements again changes
-- nothing.
CREATE TABLE IF NOT EXISTS exp_url_redirect (
  batch_id integer NOT NULL DEFAULT '0',
  created integer NOT NULL DEFAULT '0',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  language varchar(20) NOT NULL DEFAULT '',
  modified integer NOT NULL DEFAULT '0',
  siteaccess varchar(100) NOT NULL DEFAULT '',
  source_key varchar(32) NOT NULL DEFAULT '',
  source_path varchar(1000) NOT NULL DEFAULT '',
  source_query varchar(1000) NOT NULL DEFAULT '',
  status integer NOT NULL DEFAULT '301',
  target varchar(2000) NOT NULL DEFAULT ''
);
CREATE TABLE IF NOT EXISTS exp_urlmap_batch (
  created integer NOT NULL DEFAULT '0',
  created_count integer NOT NULL DEFAULT '0',
  failed_count integer NOT NULL DEFAULT '0',
  format varchar(20) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  language varchar(20) NOT NULL DEFAULT '',
  on_conflict varchar(20) NOT NULL DEFAULT '',
  rows_total integer NOT NULL DEFAULT '0',
  siteaccess varchar(100) NOT NULL DEFAULT '',
  skipped_count integer NOT NULL DEFAULT '0',
  source_name varchar(255) NOT NULL DEFAULT '',
  state varchar(20) NOT NULL DEFAULT '',
  summary longtext,
  undone integer NOT NULL DEFAULT '0',
  undone_by integer NOT NULL DEFAULT '0',
  updated_count integer NOT NULL DEFAULT '0',
  user_id integer NOT NULL DEFAULT '0'
);
CREATE TABLE IF NOT EXISTS exp_urlmap_batch_item (
  action varchar(20) NOT NULL DEFAULT '',
  after_image longtext,
  batch_id integer NOT NULL DEFAULT '0',
  before_image longtext,
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  kind varchar(30) NOT NULL DEFAULT '',
  line integer NOT NULL DEFAULT '0',
  old_url varchar(1000) NOT NULL DEFAULT '',
  seq integer NOT NULL DEFAULT '0',
  state varchar(20) NOT NULL DEFAULT '',
  target_key varchar(255) NOT NULL DEFAULT '',
  target_table varchar(50) NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS exp_url_redirect_batch ON exp_url_redirect ( batch_id );
CREATE INDEX IF NOT EXISTS exp_url_redirect_source ON exp_url_redirect ( source_key );
CREATE INDEX IF NOT EXISTS exp_urlmap_batch_created ON exp_urlmap_batch ( created );
CREATE INDEX IF NOT EXISTS exp_urlmap_batch_item_batch ON exp_urlmap_batch_item ( batch_id, seq );

-- Stored user notifications and their queued deliveries.
--
-- New tables only; nothing existing changes. Written with IF NOT EXISTS where the dialect allows it, so running
-- this statement again changes nothing.
CREATE TABLE IF NOT EXISTS expusernotif (
  browser_pending integer NOT NULL DEFAULT 0,
  contentobject_id integer NOT NULL DEFAULT 0,
  created integer NOT NULL DEFAULT 0,
  data text,
  event_key varchar(64) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  is_pending integer NOT NULL DEFAULT 0,
  listed integer NOT NULL DEFAULT 0,
  owner_id integer NOT NULL DEFAULT 0,
  read_at integer NOT NULL DEFAULT 0,
  reference varchar(100) NOT NULL DEFAULT '',
  source varchar(50) NOT NULL DEFAULT '',
  type varchar(100) NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS expusernotif_owner ON expusernotif ( owner_id, listed, is_pending, created );
CREATE INDEX IF NOT EXISTS expusernotif_event ON expusernotif ( owner_id, type, event_key );
CREATE INDEX IF NOT EXISTS expusernotif_created ON expusernotif ( created );
CREATE INDEX IF NOT EXISTS expusernotif_object ON expusernotif ( contentobject_id );
CREATE INDEX IF NOT EXISTS expusernotif_ref ON expusernotif ( source, reference );
CREATE TABLE IF NOT EXISTS expusernotif_delivery (
  attempts integer NOT NULL DEFAULT 0,
  channel varchar(20) NOT NULL DEFAULT '',
  created integer NOT NULL DEFAULT 0,
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  modified integer NOT NULL DEFAULT 0,
  notification_id integer NOT NULL DEFAULT 0,
  payload text,
  reason varchar(100) NOT NULL DEFAULT '',
  reference varchar(100) NOT NULL DEFAULT '',
  siteaccess varchar(100) NOT NULL DEFAULT '',
  source varchar(50) NOT NULL DEFAULT '',
  state varchar(20) NOT NULL DEFAULT '',
  transport varchar(50) NOT NULL DEFAULT '',
  type varchar(100) NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS expusernotif_dlv_state ON expusernotif_delivery ( state, siteaccess, created );
CREATE INDEX IF NOT EXISTS expusernotif_dlv_notif ON expusernotif_delivery ( notification_id );

-- The kernel's encryption system (expEncryption): keys, the settings of encrypted attributes, the audit.
CREATE TABLE IF NOT EXISTS exp_encryption_key (
  algorithm varchar(48) NOT NULL DEFAULT '',
  created integer NOT NULL DEFAULT 0,
  creator_id integer NOT NULL DEFAULT 0,
  driver varchar(32) NOT NULL DEFAULT '',
  fingerprint varchar(128) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  key_id varchar(64) NOT NULL DEFAULT '',
  kind varchar(16) NOT NULL DEFAULT '',
  label varchar(255) NOT NULL DEFAULT '',
  modified integer NOT NULL DEFAULT 0,
  owner varchar(64) NOT NULL DEFAULT 'site',
  public_key text,
  secret_name varchar(128) NOT NULL DEFAULT '',
  status varchar(16) NOT NULL DEFAULT 'active'
);
CREATE UNIQUE INDEX IF NOT EXISTS exp_encryption_key_key_id ON exp_encryption_key ( key_id );
CREATE INDEX IF NOT EXISTS exp_encryption_key_owner ON exp_encryption_key ( owner, status );
CREATE TABLE IF NOT EXISTS exp_encryption_setting (
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  modified integer NOT NULL DEFAULT 0,
  modifier_id integer NOT NULL DEFAULT 0,
  ref_id integer NOT NULL DEFAULT 0,
  scope varchar(32) NOT NULL DEFAULT '',
  settings text,
  version integer NOT NULL DEFAULT 0
);
CREATE UNIQUE INDEX IF NOT EXISTS exp_encryption_setting_ref ON exp_encryption_setting ( scope, ref_id, version );
CREATE TABLE IF NOT EXISTS exp_encryption_audit (
  context varchar(64) NOT NULL DEFAULT '',
  created integer NOT NULL DEFAULT 0,
  details text,
  driver varchar(32) NOT NULL DEFAULT '',
  id integer NOT NULL PRIMARY KEY AUTOINCREMENT,
  ip_hash varchar(64) NOT NULL DEFAULT '',
  item_count integer NOT NULL DEFAULT 0,
  key_id varchar(64) NOT NULL DEFAULT '',
  object_id integer NOT NULL DEFAULT 0,
  operation varchar(32) NOT NULL DEFAULT '',
  result varchar(16) NOT NULL DEFAULT '',
  siteaccess varchar(64) NOT NULL DEFAULT '',
  user_id integer NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS exp_encryption_audit_created ON exp_encryption_audit ( created );
CREATE INDEX IF NOT EXISTS exp_encryption_audit_op ON exp_encryption_audit ( operation, created );
-- Languages beyond the 62 of ezcontent_language (exp_language), and what exists in them. Empty until they are switched on.
CREATE TABLE IF NOT EXISTS exp_language (
  disabled integer NOT NULL DEFAULT 0,
  id bigint NOT NULL DEFAULT 0,
  locale varchar(20) NOT NULL DEFAULT '',
  name varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY ( id )
);
CREATE UNIQUE INDEX IF NOT EXISTS exp_language_locale ON exp_language ( locale );
CREATE TABLE IF NOT EXISTS exp_content_translation (
  contentobject_id integer NOT NULL DEFAULT 0,
  is_edited integer NOT NULL DEFAULT 0,
  language_id bigint NOT NULL DEFAULT 0,
  version integer NOT NULL DEFAULT 0,
  PRIMARY KEY ( contentobject_id, version, language_id )
);
CREATE INDEX IF NOT EXISTS exp_content_translation_lang ON exp_content_translation ( language_id, contentobject_id );
CREATE TABLE IF NOT EXISTS exp_class_translation (
  contentclass_id integer NOT NULL DEFAULT 0,
  contentclass_version integer NOT NULL DEFAULT 0,
  language_id bigint NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY ( contentclass_id, contentclass_version, language_id )
);
CREATE INDEX IF NOT EXISTS exp_class_translation_lang ON exp_class_translation ( language_id );
CREATE TABLE IF NOT EXISTS exp_state_translation (
  description text,
  language_id bigint NOT NULL DEFAULT 0,
  name varchar(45) NOT NULL DEFAULT '',
  owner_id integer NOT NULL DEFAULT 0,
  owner_type integer NOT NULL DEFAULT 0,
  PRIMARY KEY ( owner_type, owner_id, language_id )
);
CREATE INDEX IF NOT EXISTS exp_state_translation_lang ON exp_state_translation ( language_id );
CREATE TABLE IF NOT EXISTS exp_urlalias (
  action varchar(255) NOT NULL DEFAULT '',
  action_type varchar(32) NOT NULL DEFAULT '',
  alias_redirects integer NOT NULL DEFAULT 1,
  id integer NOT NULL DEFAULT 0,
  is_alias integer NOT NULL DEFAULT 0,
  is_original integer NOT NULL DEFAULT 0,
  language_id bigint NOT NULL DEFAULT 0,
  link integer NOT NULL DEFAULT 0,
  parent integer NOT NULL DEFAULT 0,
  text text NOT NULL,
  text_md5 varchar(32) NOT NULL DEFAULT '',
  PRIMARY KEY ( parent, text_md5, language_id )
);
CREATE INDEX IF NOT EXISTS exp_urlalias_action ON exp_urlalias ( action, is_original );
CREATE INDEX IF NOT EXISTS exp_urlalias_id ON exp_urlalias ( id );
CREATE INDEX IF NOT EXISTS exp_urlalias_lang ON exp_urlalias ( language_id );
