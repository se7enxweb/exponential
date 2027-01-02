--
-- Exponential 6.0.0 to 6.0.15, PostgreSQL.
--

UPDATE ezsite_data SET value='6.0.15stable' WHERE name='ezpublish-version';
UPDATE ezsite_data SET value='1' WHERE name='ezpublish-release';

--
-- ezuser.password_hash takes the hashes Exponential writes.
--
-- A database that came from 5.x has password_hash character varying(50), too
-- narrow for the php_default (bcrypt, 60 characters) hash every user is given
-- at the first sign-in. dbupdate-5.4-to-6.0.sql widens it since October 2026;
-- this statement is here for a site that reached 6.0 with an older copy of
-- that file. On a column that is already 255 wide it changes nothing. It
-- comes first because the statements after it add columns and stop on a
-- second run.
--

ALTER TABLE ezuser ALTER COLUMN password_hash TYPE VARCHAR(255);

--
-- ezcontentclass_attribute.data_text1 takes a default value of up to 255 characters.
--
-- It holds the default value of a text line, among others. With 50 characters a longer one
-- cannot be stored, in an Exponential Platform on the same database either, which
-- accepts 255. Widening keeps every value, and on a column that is already
-- 255 wide it changes nothing.
--

ALTER TABLE ezcontentclass_attribute ALTER COLUMN data_text1 TYPE VARCHAR(255);

--
-- ezcontentobject_trash.trashed: the time an object was moved to the trash.
--
-- The 6.0 kernel writes it when content goes to the trash and sorts and
-- filters the trash by it, so without the column moving content to the trash
-- fails. A 5.4 database does not have it: upstream added it in its 7.3 update
-- file (EZP-28881), which is not on this path. Same definition as there and in
-- the kernel schema, no backfill. Added only when it is missing, so the block
-- can run again.
--

DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.columns
                    WHERE table_schema = current_schema()
                      AND table_name = 'ezcontentobject_trash'
                      AND column_name = 'trashed' ) THEN
        ALTER TABLE ezcontentobject_trash ADD trashed integer DEFAULT 0 NOT NULL;
    END IF;
END
$$;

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
-- Added only when missing, so the block can run again.
--

DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.columns
                    WHERE table_schema = current_schema()
                      AND table_name = 'ezcontentobject_trash'
                      AND column_name = 'trashed_by' ) THEN
        ALTER TABLE ezcontentobject_trash ADD trashed_by integer DEFAULT 0 NOT NULL;
    END IF;
    IF NOT EXISTS ( SELECT 1 FROM information_schema.columns
                    WHERE table_schema = current_schema()
                      AND table_name = 'ezcontentobject_trash'
                      AND column_name = 'trashed_via' ) THEN
        ALTER TABLE ezcontentobject_trash ADD trashed_via character varying(100) DEFAULT ''::character varying NOT NULL;
    END IF;
END
$$;

--
-- An index on ezcontentobject_trash.trashed_by: the trash view counts the
-- items per user and filters by user. On a trash of 100,000 rows the list of
-- users took 100 ms without it and 16 ms with it. Created only when missing.
--

CREATE INDEX IF NOT EXISTS ezcobj_trash_trashed_by ON ezcontentobject_trash USING btree ( trashed_by );

--
-- An index on ezcontentobject.modified: Dashboard > Recent content lists the
-- objects by their modification date, a page at a time, and on a large
-- database that read must be indexed. Created only when missing.
--

CREATE INDEX IF NOT EXISTS ezcontentobject_modified ON ezcontentobject USING btree ( modified );

--
-- Five indexes that the installer makes and the SQL files of 6.0.0 to 6.0.14
-- did not have: a database made from those files lacks them, one made by the
-- installer has them. Each is created only when missing; no row is changed.
--

CREATE INDEX IF NOT EXISTS ezcontentclass_identifier ON ezcontentclass USING btree ( identifier, "version" );
CREATE INDEX IF NOT EXISTS ezcontentobject_tree_remote_id ON ezcontentobject_tree USING btree ( remote_id );
CREATE INDEX IF NOT EXISTS ezcontobj_version_obj_status ON ezcontentobject_version USING btree ( contentobject_id, status );
CREATE INDEX IF NOT EXISTS ezpolicy_role_id ON ezpolicy USING btree ( role_id );
CREATE INDEX IF NOT EXISTS ezpolicy_limit_value_limit_id ON ezpolicy_limitation_value USING btree ( limitation_id );

--
-- The unique index of ezgeneral_digest_user_settings has the name it has
-- everywhere else. Renamed only where the old name is there and the new one is
-- not; the index itself stays as it is.
--

DO $$
BEGIN
    IF to_regclass( 'ezgeneral_digest_user_settings_user_id' ) IS NOT NULL AND to_regclass( 'ezgeneral_digest_user_id' ) IS NULL THEN
        ALTER INDEX ezgeneral_digest_user_settings_user_id RENAME TO ezgeneral_digest_user_id;
    END IF;
END
$$;


--
-- Sequence names: <table>_s becomes <table>_<column>_seq.
--
-- The 6.0 kernel reads the id of the row it just inserted from
-- <table>_<column>_seq, the name the SERIAL type gives a sequence, and its
-- schema creates the sequences under those names. A 5.4 database has the old
-- <table>_s names, so every insert that needs its new id fails there. Upstream
-- renamed them in its 7.2 update file (EZP-28706), which is not on this path;
-- these are the same 88 sequences.
--
-- For each one: the old sequence is renamed only when it exists and the new
-- name is free, and the column default is pointed at the new name only when
-- the table and the new sequence exist and the default does not name it yet.
-- A database that already has the new names (installed by 6.0, or one that
-- ran this before) is left as it is.
--

DO $$
DECLARE
    r record;
    new_name text;
BEGIN
    FOR r IN SELECT * FROM ( VALUES
        ( 'ezapprove_items', 'id', 'ezapprove_items_s' ),
        ( 'ezbasket', 'id', 'ezbasket_s' ),
        ( 'ezcobj_state', 'id', 'ezcobj_state_s' ),
        ( 'ezcobj_state_group', 'id', 'ezcobj_state_group_s' ),
        ( 'ezcollab_group', 'id', 'ezcollab_group_s' ),
        ( 'ezcollab_item', 'id', 'ezcollab_item_s' ),
        ( 'ezcollab_item_message_link', 'id', 'ezcollab_item_message_link_s' ),
        ( 'ezcollab_notification_rule', 'id', 'ezcollab_notification_rule_s' ),
        ( 'ezcollab_profile', 'id', 'ezcollab_profile_s' ),
        ( 'ezcollab_simple_message', 'id', 'ezcollab_simple_message_s' ),
        ( 'ezcontentbrowsebookmark', 'id', 'ezcontentbrowsebookmark_s' ),
        ( 'ezcontentbrowserecent', 'id', 'ezcontentbrowserecent_s' ),
        ( 'ezcontentclass', 'id', 'ezcontentclass_s' ),
        ( 'ezcontentclass_attribute', 'id', 'ezcontentclass_attribute_s' ),
        ( 'ezcontentclassgroup', 'id', 'ezcontentclassgroup_s' ),
        ( 'ezcontentobject', 'id', 'ezcontentobject_s' ),
        ( 'ezcontentobject_attribute', 'id', 'ezcontentobject_attribute_s' ),
        ( 'ezvattype', 'id', 'ezvattype_s' ),
        ( 'ezcontentobject_link', 'id', 'ezcontentobject_link_s' ),
        ( 'ezcontentobject_tree', 'node_id', 'ezcontentobject_tree_s' ),
        ( 'ezcontentobject_version', 'id', 'ezcontentobject_version_s' ),
        ( 'ezcurrencydata', 'id', 'ezcurrencydata_s' ),
        ( 'ezdiscountrule', 'id', 'ezdiscountrule_s' ),
        ( 'ezdiscountsubrule', 'id', 'ezdiscountsubrule_s' ),
        ( 'ezenumvalue', 'id', 'ezenumvalue_s' ),
        ( 'ezforgot_password', 'id', 'ezforgot_password_s' ),
        ( 'ezgeneral_digest_user_settings', 'id', 'ezgeneral_digest_user_settings_s' ),
        ( 'ezimagefile', 'id', 'ezimagefile_s' ),
        ( 'ezinfocollection', 'id', 'ezinfocollection_s' ),
        ( 'ezinfocollection_attribute', 'id', 'ezinfocollection_attribute_s' ),
        ( 'ezisbn_group', 'id', 'ezisbn_group_s' ),
        ( 'ezisbn_group_range', 'id', 'ezisbn_group_range_s' ),
        ( 'ezisbn_registrant_range', 'id', 'ezisbn_registrant_range_s' ),
        ( 'ezkeyword', 'id', 'ezkeyword_s' ),
        ( 'ezkeyword_attribute_link', 'id', 'ezkeyword_attribute_link_s' ),
        ( 'ezmessage', 'id', 'ezmessage_s' ),
        ( 'ezmodule_run', 'id', 'ezmodule_run_s' ),
        ( 'ezmultipricedata', 'id', 'ezmultipricedata_s' ),
        ( 'eznode_assignment', 'id', 'eznode_assignment_s' ),
        ( 'eznotificationcollection', 'id', 'eznotificationcollection_s' ),
        ( 'eznotificationcollection_item', 'id', 'eznotificationcollection_item_s' ),
        ( 'eznotificationevent', 'id', 'eznotificationevent_s' ),
        ( 'ezoperation_memento', 'id', 'ezoperation_memento_s' ),
        ( 'ezorder', 'id', 'ezorder_s' ),
        ( 'ezorder_nr_incr', 'id', 'ezorder_nr_incr_s' ),
        ( 'ezorder_item', 'id', 'ezorder_item_s' ),
        ( 'ezorder_status', 'id', 'ezorder_status_s' ),
        ( 'ezorder_status_history', 'id', 'ezorder_status_history_s' ),
        ( 'ezpackage', 'id', 'ezpackage_s' ),
        ( 'ezpaymentobject', 'id', 'ezpaymentobject_s' ),
        ( 'ezpdf_export', 'id', 'ezpdf_export_s' ),
        ( 'ezpending_actions', 'id', 'ezpending_actions_s' ),
        ( 'ezpolicy', 'id', 'ezpolicy_s' ),
        ( 'ezpolicy_limitation', 'id', 'ezpolicy_limitation_s' ),
        ( 'ezpolicy_limitation_value', 'id', 'ezpolicy_limitation_value_s' ),
        ( 'ezpreferences', 'id', 'ezpreferences_s' ),
        ( 'ezprest_authorized_clients', 'id', 'ezprest_authorized_clients_s' ),
        ( 'ezprest_clients', 'id', 'ezprest_clients_s' ),
        ( 'ezproductcategory', 'id', 'ezproductcategory_s' ),
        ( 'ezproductcollection', 'id', 'ezproductcollection_s' ),
        ( 'ezproductcollection_item', 'id', 'ezproductcollection_item_s' ),
        ( 'ezproductcollection_item_opt', 'id', 'ezproductcollection_item_opt_s' ),
        ( 'ezrole', 'id', 'ezrole_s' ),
        ( 'ezrss_export', 'id', 'ezrss_export_s' ),
        ( 'ezrss_export_item', 'id', 'ezrss_export_item_s' ),
        ( 'ezrss_import', 'id', 'ezrss_import_s' ),
        ( 'ezscheduled_script', 'id', 'ezscheduled_script_s' ),
        ( 'ezsearch_object_word_link', 'id', 'ezsearch_object_word_link_s' ),
        ( 'ezsearch_search_phrase', 'id', 'ezsearch_search_phrase_s' ),
        ( 'ezsearch_word', 'id', 'ezsearch_word_s' ),
        ( 'ezsection', 'id', 'ezsection_s' ),
        ( 'ezsubtree_notification_rule', 'id', 'ezsubtree_notification_rule_s' ),
        ( 'eztrigger', 'id', 'eztrigger_s' ),
        ( 'ezurl', 'id', 'ezurl_s' ),
        ( 'ezurlalias', 'id', 'ezurlalias_s' ),
        ( 'ezurlalias_ml_incr', 'id', 'ezurlalias_ml_incr_s' ),
        ( 'ezurlwildcard', 'id', 'ezurlwildcard_s' ),
        ( 'ezuser_accountkey', 'id', 'ezuser_accountkey_s' ),
        ( 'ezuser_discountrule', 'id', 'ezuser_discountrule_s' ),
        ( 'ezuser_role', 'id', 'ezuser_role_s' ),
        ( 'ezvatrule', 'id', 'ezvatrule_s' ),
        ( 'ezwaituntildatevalue', 'id', 'ezwaituntildatevalue_s' ),
        ( 'ezwishlist', 'id', 'ezwishlist_s' ),
        ( 'ezworkflow', 'id', 'ezworkflow_s' ),
        ( 'ezworkflow_assign', 'id', 'ezworkflow_assign_s' ),
        ( 'ezworkflow_event', 'id', 'ezworkflow_event_s' ),
        ( 'ezworkflow_group', 'id', 'ezworkflow_group_s' ),
        ( 'ezworkflow_process', 'id', 'ezworkflow_process_s' )
    ) AS s ( table_name, column_name, old_name )
    LOOP
        new_name := r.table_name || '_' || r.column_name || '_seq';
        IF EXISTS ( SELECT 1 FROM pg_class
                    WHERE relkind = 'S' AND relname = r.old_name AND pg_table_is_visible( oid ) )
           AND NOT EXISTS ( SELECT 1 FROM pg_class
                            WHERE relname = new_name AND pg_table_is_visible( oid ) ) THEN
            EXECUTE 'ALTER SEQUENCE ' || quote_ident( r.old_name ) || ' RENAME TO ' || quote_ident( new_name );
        END IF;
        IF EXISTS ( SELECT 1 FROM pg_class
                    WHERE relkind = 'S' AND relname = new_name AND pg_table_is_visible( oid ) )
           AND EXISTS ( SELECT 1 FROM information_schema.columns
                        WHERE table_schema = current_schema()
                          AND table_name = r.table_name
                          AND column_name = r.column_name
                          AND ( column_default IS NULL
                                OR position( quote_literal( new_name ) in column_default ) = 0 ) ) THEN
            EXECUTE 'ALTER TABLE ' || quote_ident( r.table_name ) || ' ALTER COLUMN ' || quote_ident( r.column_name )
                 || ' SET DEFAULT nextval(' || quote_literal( new_name ) || '::regclass)';
        END IF;
    END LOOP;
END
$$;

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
ALTER TABLE ezpdf_export ADD COLUMN footer_text character varying(255) NOT NULL DEFAULT '';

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

ALTER TABLE ezrss_export ADD COLUMN opml_head text;

CREATE SEQUENCE ezrss_export_opml_item_id_seq
    START 1
    INCREMENT 1
    MAXVALUE 9223372036854775807
    MINVALUE 1
    CACHE 1;

CREATE TABLE ezrss_export_opml_item (
    id integer DEFAULT nextval('ezrss_export_opml_item_id_seq'::text) NOT NULL,
    rssexport_id integer DEFAULT 0 NOT NULL,
    parent_id integer DEFAULT 0 NOT NULL,
    priority integer DEFAULT 0 NOT NULL,
    target_export_id integer DEFAULT 0 NOT NULL,
    source_node_id integer DEFAULT 0 NOT NULL,
    subnodes integer DEFAULT 0 NOT NULL,
    outline_type character varying(50) DEFAULT 'rss'::character varying,
    outline_text character varying(255),
    title character varying(255),
    description character varying(255),
    category character varying(255),
    language character varying(50),
    xml_url character varying(255),
    html_url character varying(255),
    url character varying(255),
    is_comment integer DEFAULT 0 NOT NULL,
    is_breakpoint integer DEFAULT 0 NOT NULL,
    created integer DEFAULT 0 NOT NULL,
    status integer DEFAULT 0 NOT NULL
);

ALTER TABLE ONLY ezrss_export_opml_item
    ADD CONSTRAINT ezrss_export_opml_item_pkey PRIMARY KEY (id, status);

CREATE INDEX ezrss_export_opml_rsseid ON ezrss_export_opml_item USING btree (rssexport_id);

ALTER TABLE ezrss_export ADD COLUMN podcast_head text;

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
CREATE TABLE IF NOT EXISTS expaudit_cursor (
  byte_offset bigint DEFAULT '0' NOT NULL,
  channel character varying(32) DEFAULT ''::character varying NOT NULL,
  file_name character varying(64) DEFAULT ''::character varying NOT NULL,
  last_hash character varying(80) DEFAULT NULL,
  last_seq integer DEFAULT 0 NOT NULL,
  updated_ms bigint DEFAULT '0' NOT NULL
);
ALTER TABLE ONLY expaudit_cursor ADD CONSTRAINT expaudit_cursor_pkey PRIMARY KEY ( channel, file_name );
CREATE TABLE IF NOT EXISTS expaudit_event (
  channel character varying(32) DEFAULT ''::character varying NOT NULL,
  depth integer DEFAULT 0 NOT NULL,
  domain_name character varying(16) DEFAULT ''::character varying NOT NULL,
  engine character varying(16) DEFAULT NULL,
  file_name character varying(64) DEFAULT ''::character varying NOT NULL,
  id character(26) DEFAULT ''::bpchar NOT NULL,
  imported integer DEFAULT 0 NOT NULL,
  ip character varying(64) DEFAULT NULL,
  job_id character varying(32) DEFAULT NULL,
  login character varying(150) DEFAULT NULL,
  module_view character varying(128) DEFAULT NULL,
  name character varying(128) DEFAULT ''::character varying NOT NULL,
  object_id character varying(64) DEFAULT NULL,
  object_name character varying(255) DEFAULT NULL,
  object_type character varying(32) DEFAULT NULL,
  parent_id character(26) DEFAULT NULL,
  pseudonymised integer DEFAULT 0 NOT NULL,
  reason character varying(32) DEFAULT NULL,
  record text DEFAULT NULL,
  request_id character varying(40) DEFAULT NULL,
  result character varying(8) DEFAULT NULL,
  run_id character varying(40) DEFAULT NULL,
  search_text text DEFAULT NULL,
  seq integer DEFAULT 0 NOT NULL,
  session_h character varying(24) DEFAULT NULL,
  severity integer DEFAULT 0 NOT NULL,
  siteaccess character varying(64) DEFAULT NULL,
  target_id character varying(64) DEFAULT NULL,
  target_type character varying(32) DEFAULT NULL,
  time_ms bigint DEFAULT '0' NOT NULL,
  ua character varying(128) DEFAULT NULL,
  user_id integer DEFAULT NULL,
  verb character varying(32) DEFAULT NULL
);
CREATE INDEX expaudit_event_domain ON expaudit_event USING btree ( domain_name, severity, time_ms );
CREATE UNIQUE INDEX expaudit_event_file_seq ON expaudit_event USING btree ( channel, file_name, seq );
CREATE INDEX expaudit_event_ip ON expaudit_event USING btree ( ip, time_ms );
CREATE INDEX expaudit_event_job ON expaudit_event USING btree ( job_id );
CREATE INDEX expaudit_event_name ON expaudit_event USING btree ( name, time_ms );
CREATE INDEX expaudit_event_object ON expaudit_event USING btree ( object_type, object_id, time_ms );
CREATE INDEX expaudit_event_parent ON expaudit_event USING btree ( parent_id );
CREATE INDEX expaudit_event_request ON expaudit_event USING btree ( request_id );
CREATE INDEX expaudit_event_result ON expaudit_event USING btree ( result, time_ms );
CREATE INDEX expaudit_event_time ON expaudit_event USING btree ( time_ms );
CREATE INDEX expaudit_event_user ON expaudit_event USING btree ( user_id, time_ms );
ALTER TABLE ONLY expaudit_event ADD CONSTRAINT expaudit_event_pkey PRIMARY KEY ( id );
CREATE TABLE IF NOT EXISTS expaudit_file (
  archive_path character varying(255) DEFAULT NULL,
  break_line integer DEFAULT 0 NOT NULL,
  channel character varying(32) DEFAULT ''::character varying NOT NULL,
  file_name character varying(64) DEFAULT ''::character varying NOT NULL,
  records integer DEFAULT 0 NOT NULL,
  state character varying(16) DEFAULT 'live'::character varying NOT NULL,
  verified character varying(16) DEFAULT 'unchecked'::character varying NOT NULL,
  verified_ms bigint DEFAULT '0' NOT NULL
);
ALTER TABLE ONLY expaudit_file ADD CONSTRAINT expaudit_file_pkey PRIMARY KEY ( channel, file_name );

-- Full-text search: a generated tsvector column with a GIN index (PostgreSQL 12+, the 'simple' configuration:
-- names and ids are not stemmed). On an older server leave the two statements out: search uses LIKE.
ALTER TABLE expaudit_event ADD COLUMN search_tsv tsvector GENERATED ALWAYS AS (to_tsvector('simple', coalesce(search_text, ''))) STORED;
CREATE INDEX expaudit_event_tsv ON expaudit_event USING GIN (search_tsv);

-- Bookmark folders.
--
-- A user can organise bookmarks in a tree of virtual folders. folder_id is the folder
-- of a bookmark (0 is the top level, so every existing bookmark stays where it was
-- and nothing needs to be migrated), priority is the order within the folder.
-- expbookmark_folder holds the folders: parent_id 0 is the top level.
ALTER TABLE ezcontentbrowsebookmark ADD COLUMN folder_id integer DEFAULT 0 NOT NULL;
ALTER TABLE ezcontentbrowsebookmark ADD COLUMN priority integer DEFAULT 0 NOT NULL;
CREATE INDEX ezcontentbrowsebookmark_folder ON ezcontentbrowsebookmark USING btree ( user_id, folder_id );
CREATE SEQUENCE expbookmark_folder_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
CREATE TABLE expbookmark_folder (
  created integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expbookmark_folder_id_seq'::text) NOT NULL,
  name character varying(255) DEFAULT ''::character varying NOT NULL,
  parent_id integer DEFAULT 0 NOT NULL,
  priority integer DEFAULT 0 NOT NULL,
  user_id integer DEFAULT 0 NOT NULL
);
ALTER TABLE ONLY expbookmark_folder ADD CONSTRAINT expbookmark_folder_pkey PRIMARY KEY ( id );
CREATE INDEX expbookmark_folder_user ON expbookmark_folder USING btree ( user_id, parent_id );

-- Bookmarks of system pages (doc/eng-us/features/6.0/bookmarks-of-system-pages.md).
--
-- A bookmark can point to a page of a module view (setup/systemupgrade, audit/console ...)
-- instead of a node. Such a bookmark is a row of ezcontentbrowsebookmark with node_id 0, so
-- it has a name, a folder and a place in its folder like every other; expbookmark_view holds
-- its address (module_uri, without the siteaccess). New table only: node bookmarks do not
-- change. Created only when the table is missing (a DO block, PostgreSQL 9.0 or newer), so
-- running this block again changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'expbookmark_view' ) THEN
        CREATE TABLE expbookmark_view (
          bookmark_id integer DEFAULT 0 NOT NULL,
          created integer DEFAULT 0 NOT NULL,
          module_name character varying(100) DEFAULT ''::character varying NOT NULL,
          module_uri text,
          user_id integer DEFAULT 0 NOT NULL,
          view_name character varying(100) DEFAULT ''::character varying NOT NULL,
          view_parameters text
        );
        ALTER TABLE ONLY expbookmark_view ADD CONSTRAINT expbookmark_view_pkey PRIMARY KEY ( bookmark_id );
        CREATE INDEX expbookmark_view_user ON expbookmark_view USING btree ( user_id );
    END IF;
END
$$;

-- The address parsed: module_name, view_name and view_parameters (JSON of the ordered, unordered
-- and query parameters), so bookmarks are found and moved by module and view. A table made by an
-- early 6.0.15 build has only the address: the columns are added when missing (ADD COLUMN IF NOT
-- EXISTS, PostgreSQL 9.6 or newer) and so is their index, so the lines can run again. The rows are
-- filled from their address by update/common/scripts/6.0/createbookmarkviewtable.php or
-- ./console exp:upgrade --apply; until then the kernel reads the address alone.
ALTER TABLE expbookmark_view ADD COLUMN IF NOT EXISTS module_name character varying(100) DEFAULT ''::character varying NOT NULL;
ALTER TABLE expbookmark_view ADD COLUMN IF NOT EXISTS view_name character varying(100) DEFAULT ''::character varying NOT NULL;
ALTER TABLE expbookmark_view ADD COLUMN IF NOT EXISTS view_parameters text;
CREATE INDEX IF NOT EXISTS expbookmark_view_module ON expbookmark_view USING btree ( module_name, view_name );

-- E-mail preferences and consent.
--
-- New tables only; nothing existing changes. Mail without a category is sent as before, so the update can run
-- before or after the code. The site secret of the links is generated on first use into
-- settings/override/mailpreferences.ini.append.php.
CREATE SEQUENCE expmail_category_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
CREATE TABLE expmail_category (
  created integer DEFAULT 0 NOT NULL,
  default_on integer DEFAULT 0 NOT NULL,
  description text,
  double_opt_in integer DEFAULT 0 NOT NULL,
  essential integer DEFAULT 0 NOT NULL,
  frequencies character varying(100) DEFAULT ''::character varying NOT NULL,
  handler_class character varying(255) DEFAULT ''::character varying NOT NULL,
  id integer DEFAULT nextval('expmail_category_id_seq'::text) NOT NULL,
  identifier character varying(100) DEFAULT ''::character varying NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  name character varying(255) DEFAULT ''::character varying NOT NULL,
  priority integer DEFAULT 0 NOT NULL
);
ALTER TABLE ONLY expmail_category ADD CONSTRAINT expmail_category_pkey PRIMARY KEY ( id );
CREATE UNIQUE INDEX expmail_category_identifier ON expmail_category USING btree ( identifier );
CREATE SEQUENCE expmail_consent_log_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
CREATE TABLE expmail_consent_log (
  action character varying(30) DEFAULT ''::character varying NOT NULL,
  actor_user_id integer DEFAULT 0 NOT NULL,
  anonymised integer DEFAULT 0 NOT NULL,
  category character varying(100) DEFAULT ''::character varying NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  email character varying(255) DEFAULT ''::character varying NOT NULL,
  id integer DEFAULT nextval('expmail_consent_log_id_seq'::text) NOT NULL,
  ip character varying(64) DEFAULT ''::character varying NOT NULL,
  new_value character varying(100) DEFAULT ''::character varying NOT NULL,
  old_value character varying(100) DEFAULT ''::character varying NOT NULL,
  recipient_key character varying(80) DEFAULT ''::character varying NOT NULL,
  siteaccess character varying(100) DEFAULT ''::character varying NOT NULL,
  source character varying(20) DEFAULT ''::character varying NOT NULL,
  user_id integer DEFAULT 0 NOT NULL,
  wording text
);
ALTER TABLE ONLY expmail_consent_log ADD CONSTRAINT expmail_consent_log_pkey PRIMARY KEY ( id );
CREATE INDEX expmail_consent_log_created ON expmail_consent_log USING btree ( created );
CREATE INDEX expmail_consent_log_recipient ON expmail_consent_log USING btree ( recipient_key, created );
CREATE INDEX expmail_consent_log_user ON expmail_consent_log USING btree ( user_id );
CREATE SEQUENCE expmail_pending_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
CREATE TABLE expmail_pending (
  category character varying(100) DEFAULT ''::character varying NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  data text,
  expires integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expmail_pending_id_seq'::text) NOT NULL,
  kind character varying(20) DEFAULT ''::character varying NOT NULL,
  recipient_key character varying(80) DEFAULT ''::character varying NOT NULL,
  user_id integer DEFAULT 0 NOT NULL
);
ALTER TABLE ONLY expmail_pending ADD CONSTRAINT expmail_pending_pkey PRIMARY KEY ( id );
CREATE INDEX expmail_pending_expires ON expmail_pending USING btree ( expires );
CREATE INDEX expmail_pending_recipient ON expmail_pending USING btree ( recipient_key, kind );
CREATE SEQUENCE expmail_preference_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
CREATE TABLE expmail_preference (
  category character varying(100) DEFAULT ''::character varying NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  frequency character varying(20) DEFAULT ''::character varying NOT NULL,
  id integer DEFAULT nextval('expmail_preference_id_seq'::text) NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  recipient_key character varying(80) DEFAULT ''::character varying NOT NULL,
  state character varying(20) DEFAULT ''::character varying NOT NULL,
  user_id integer DEFAULT 0 NOT NULL
);
ALTER TABLE ONLY expmail_preference ADD CONSTRAINT expmail_preference_pkey PRIMARY KEY ( id );
CREATE INDEX expmail_preference_category ON expmail_preference USING btree ( category, state );
CREATE UNIQUE INDEX expmail_preference_recipient ON expmail_preference USING btree ( recipient_key, category );
CREATE INDEX expmail_preference_user ON expmail_preference USING btree ( user_id );
CREATE SEQUENCE expmail_suppression_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
CREATE TABLE expmail_suppression (
  created integer DEFAULT 0 NOT NULL,
  created_by integer DEFAULT 0 NOT NULL,
  email_hash character varying(64) DEFAULT ''::character varying NOT NULL,
  id integer DEFAULT nextval('expmail_suppression_id_seq'::text) NOT NULL,
  note text,
  reason character varying(30) DEFAULT ''::character varying NOT NULL
);
ALTER TABLE ONLY expmail_suppression ADD CONSTRAINT expmail_suppression_pkey PRIMARY KEY ( id );
CREATE UNIQUE INDEX expmail_suppression_hash ON expmail_suppression USING btree ( email_hash );

-- Personal API keys (doc/eng-us/guides/api-keys.md).
--
-- One row per key a user made on the API access page (apikey/list). key_prefix is the
-- public part of the key (expk_<id>); the secret is never stored, only secret_hash,
-- HMAC-SHA-256 of the secret keyed with the row's own salt. scopes is a space separated
-- list of the scope ids of rest.ini [ApiKeySettings]. expires, last_used and revoked are
-- timestamps (0 = never / not yet). Created only when the table is missing (a DO block,
-- PostgreSQL 9.0 or newer), so running this block again changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'expapikey' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'expapikey_id_seq' ) THEN
            CREATE SEQUENCE expapikey_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE expapikey (
          created integer DEFAULT 0 NOT NULL,
          created_by integer DEFAULT 0 NOT NULL,
          expires integer DEFAULT 0 NOT NULL,
          id integer DEFAULT nextval('expapikey_id_seq'::text) NOT NULL,
          key_prefix character varying(40) DEFAULT ''::character varying NOT NULL,
          last_ip character varying(64) DEFAULT ''::character varying NOT NULL,
          last_used integer DEFAULT 0 NOT NULL,
          name character varying(255) DEFAULT ''::character varying NOT NULL,
          revoked integer DEFAULT 0 NOT NULL,
          revoked_by integer DEFAULT 0 NOT NULL,
          salt character varying(64) DEFAULT ''::character varying NOT NULL,
          scopes character varying(255) DEFAULT ''::character varying NOT NULL,
          secret_hash character varying(128) DEFAULT ''::character varying NOT NULL,
          user_id integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY expapikey ADD CONSTRAINT expapikey_pkey PRIMARY KEY ( id );
        CREATE UNIQUE INDEX expapikey_prefix ON expapikey USING btree ( key_prefix );
        CREATE INDEX expapikey_user ON expapikey USING btree ( user_id );
    END IF;
END
$$;

-- The run history of the import and export tools (doc/eng-us/features/6.0/transfer-runs.md).
--
-- One row per run of a tool of the transfer registry (Export, CIE, Imports ...): tool is the registry id
-- (transfer.xrowextract), direction import or export, kind export, import, dry_run, retry or undo, state queued,
-- running, done, failed or cancelled; the counts, the duration in seconds, the engine that ran it (expqueue,
-- contentjob, process) with its job (job_ref), the tool's own job or run (tool_ref), a file reference relative to
-- the tool (never a path) and the link to the tool's own page of the run. Created only when the table is missing
-- (a DO block, PostgreSQL 9.0 or newer), so running this block again changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_transfer_run' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_transfer_run_id_seq' ) THEN
            CREATE SEQUENCE exp_transfer_run_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_transfer_run (
          bytes bigint DEFAULT 0 NOT NULL,
          created integer DEFAULT 0 NOT NULL,
          detail text,
          detail_url character varying(255) DEFAULT ''::character varying NOT NULL,
          direction character varying(10) DEFAULT ''::character varying NOT NULL,
          duration integer DEFAULT 0 NOT NULL,
          engine character varying(16) DEFAULT ''::character varying NOT NULL,
          error character varying(255) DEFAULT ''::character varying NOT NULL,
          file_ref character varying(255) DEFAULT ''::character varying NOT NULL,
          finished integer DEFAULT 0 NOT NULL,
          format character varying(32) DEFAULT ''::character varying NOT NULL,
          id integer DEFAULT nextval('exp_transfer_run_id_seq'::text) NOT NULL,
          job_ref character varying(64) DEFAULT ''::character varying NOT NULL,
          kind character varying(20) DEFAULT ''::character varying NOT NULL,
          modified integer DEFAULT 0 NOT NULL,
          rows_done integer DEFAULT 0 NOT NULL,
          rows_failed integer DEFAULT 0 NOT NULL,
          rows_total integer DEFAULT 0 NOT NULL,
          scope character varying(20) DEFAULT ''::character varying NOT NULL,
          scope_ref character varying(255) DEFAULT ''::character varying NOT NULL,
          siteaccess character varying(64) DEFAULT ''::character varying NOT NULL,
          started integer DEFAULT 0 NOT NULL,
          state character varying(16) DEFAULT ''::character varying NOT NULL,
          title character varying(255) DEFAULT ''::character varying NOT NULL,
          tool character varying(64) DEFAULT ''::character varying NOT NULL,
          tool_ref character varying(64) DEFAULT ''::character varying NOT NULL,
          user_id integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY exp_transfer_run ADD CONSTRAINT exp_transfer_run_pkey PRIMARY KEY ( id );
        CREATE INDEX exp_transfer_run_started ON exp_transfer_run USING btree ( started );
        CREATE INDEX exp_transfer_run_tool ON exp_transfer_run USING btree ( tool, started );
        CREATE INDEX exp_transfer_run_toolref ON exp_transfer_run USING btree ( tool, tool_ref );
        CREATE INDEX exp_transfer_run_user ON exp_transfer_run USING btree ( user_id );
    END IF;
END
$$;

-- The named database connections of the data tables (doc/eng-us/features/6.0/data-tables.md).
--
-- One row per connection made in the administration (Setup > Data tables > Connections): its identifier, the
-- engine (sqlite, mysql, postgresql, oracle, sqlserver, mongodb), server, port, database (for SQLite the file) and
-- user, and the NAME of the secret that holds its password (never the password). The administration creates the
-- table when it is missing. Created only when the table is missing (a DO block, PostgreSQL 9.0 or newer), so
-- running this block again changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_data_connection' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_data_connection_id_seq' ) THEN
            CREATE SEQUENCE exp_data_connection_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_data_connection (
          created integer DEFAULT 0 NOT NULL,
          creator_id integer DEFAULT 0 NOT NULL,
          database_name character varying(255) DEFAULT ''::character varying NOT NULL,
          description character varying(255) DEFAULT ''::character varying NOT NULL,
          engine character varying(32) DEFAULT ''::character varying NOT NULL,
          id integer DEFAULT nextval('exp_data_connection_id_seq'::text) NOT NULL,
          identifier character varying(64) DEFAULT ''::character varying NOT NULL,
          modified integer DEFAULT 0 NOT NULL,
          modifier_id integer DEFAULT 0 NOT NULL,
          name character varying(255) DEFAULT ''::character varying NOT NULL,
          options text,
          port integer DEFAULT 0 NOT NULL,
          read_only integer DEFAULT 0 NOT NULL,
          secret character varying(128) DEFAULT ''::character varying NOT NULL,
          server character varying(255) DEFAULT ''::character varying NOT NULL,
          user_name character varying(255) DEFAULT ''::character varying NOT NULL
        );
        ALTER TABLE ONLY exp_data_connection ADD CONSTRAINT exp_data_connection_pkey PRIMARY KEY ( id );
        CREATE UNIQUE INDEX exp_data_connection_identifier ON exp_data_connection USING btree ( identifier );
    END IF;
END
$$;

-- The kernel's secret store (doc/eng-us/features/6.0/secret-store.md).
--
-- One row per secret of a tool (a connection's password, an import source's token): its name, the tool it belongs
-- to (scope), and its value encrypted with XChaCha20-Poly1305 under the store's key (key_id names the key, never
-- holds it). The administration (Setup > Secrets) shows names only, and creates the table when it is missing.
-- Created only when the table is missing (a DO block, PostgreSQL 9.0 or newer), so running this block again
-- changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_secret' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_secret_id_seq' ) THEN
            CREATE SEQUENCE exp_secret_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_secret (
          ciphertext text,
          created integer DEFAULT 0 NOT NULL,
          creator_id integer DEFAULT 0 NOT NULL,
          description character varying(255) DEFAULT ''::character varying NOT NULL,
          id integer DEFAULT nextval('exp_secret_id_seq'::text) NOT NULL,
          key_id character varying(16) DEFAULT ''::character varying NOT NULL,
          modified integer DEFAULT 0 NOT NULL,
          modifier_id integer DEFAULT 0 NOT NULL,
          name character varying(128) DEFAULT ''::character varying NOT NULL,
          scope character varying(64) DEFAULT ''::character varying NOT NULL
        );
        ALTER TABLE ONLY exp_secret ADD CONSTRAINT exp_secret_pkey PRIMARY KEY ( id );
        CREATE UNIQUE INDEX exp_secret_name ON exp_secret USING btree ( name );
        CREATE INDEX exp_secret_scope ON exp_secret USING btree ( scope );
    END IF;
END
$$;

--
-- Webhook end points kept in the database (doc/eng-us/headless/webhooks-api.md, "End points in the database").
--
-- One row per end point, beside the end points of graphql.ini: its name, its address, its filters as JSON
-- (settings), the NAME of its signing secret in the secret store (never the secret) and whether it is on. The set
-- webhooks of the API and Setup > GraphQL create end points here; ./console exp:graphql:webhooks --import moves
-- the ones of settings/override here.
-- Created only when the table is missing (a DO block, PostgreSQL 9.0 or newer), so running this block again
-- changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_webhook_endpoint' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_webhook_endpoint_id_seq' ) THEN
            CREATE SEQUENCE exp_webhook_endpoint_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_webhook_endpoint (
          created integer DEFAULT 0 NOT NULL,
          creator_id integer DEFAULT 0 NOT NULL,
          enabled integer DEFAULT 1 NOT NULL,
          id integer DEFAULT nextval('exp_webhook_endpoint_id_seq'::text) NOT NULL,
          modified integer DEFAULT 0 NOT NULL,
          modifier_id integer DEFAULT 0 NOT NULL,
          name character varying(40) DEFAULT ''::character varying NOT NULL,
          secret character varying(128) DEFAULT ''::character varying NOT NULL,
          settings text,
          url character varying(1000) DEFAULT ''::character varying NOT NULL
        );
        ALTER TABLE ONLY exp_webhook_endpoint ADD CONSTRAINT exp_webhook_endpoint_pkey PRIMARY KEY ( id );
        CREATE UNIQUE INDEX exp_webhook_endpoint_name ON exp_webhook_endpoint USING btree ( name );
    END IF;
END
$$;

--
-- Content edit locks (doc/eng-us/features/6.0/content-edit-locks.md).
--
-- One row per object and language held for editing: who holds it, since when and until when, and who broke it
-- (broken_by, so the holder is told at the next store). Written only with content.ini [EditLockSettings]
-- Enabled=true; expired rows are removed by the cronjob part unlock.
-- Created only when the table is missing (a DO block, PostgreSQL 9.0 or newer), so running this block again
-- changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'ezcontentobject_lock' ) THEN
        CREATE TABLE ezcontentobject_lock (
          acquired integer DEFAULT 0 NOT NULL,
          broken_by integer DEFAULT 0 NOT NULL,
          contentobject_id integer DEFAULT 0 NOT NULL,
          expires integer DEFAULT 0 NOT NULL,
          language_code character varying(20) DEFAULT ''::character varying NOT NULL,
          user_id integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY ezcontentobject_lock ADD CONSTRAINT ezcontentobject_lock_pkey PRIMARY KEY ( contentobject_id, language_code );
        CREATE INDEX ezcontentobject_lock_expires ON ezcontentobject_lock USING btree ( expires );
        CREATE INDEX ezcontentobject_lock_user ON ezcontentobject_lock USING btree ( user_id );
    END IF;
END
$$;

-- The synchronisation between content and data tables (doc/eng-us/features/6.0/data-tables.md, "Synchronisation").
--
-- exp_data_sync holds the definitions (class, content class, node, map, key, direction, mode, conflict rule),
-- exp_data_sync_link the pairing of a row and an object with the hashes of both at the last run, and
-- exp_data_sync_conflict the conflicts of the rule "ask" until they are resolved in the administration. The page
-- Setup > Data tables > Synchronisations creates them when they are missing.
-- Created only when a table is missing (a DO block, PostgreSQL 9.0 or newer), so running these blocks again
-- changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_data_sync' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_data_sync_id_seq' ) THEN
            CREATE SEQUENCE exp_data_sync_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_data_sync (
          class_name character varying(128) DEFAULT ''::character varying NOT NULL,
          conflict_rule character varying(16) DEFAULT ''::character varying NOT NULL,
          content_class character varying(128) DEFAULT ''::character varying NOT NULL,
          created integer DEFAULT 0 NOT NULL,
          creator_id integer DEFAULT 0 NOT NULL,
          direction character varying(16) DEFAULT ''::character varying NOT NULL,
          id integer DEFAULT nextval('exp_data_sync_id_seq'::text) NOT NULL,
          interval_seconds integer DEFAULT 0 NOT NULL,
          key_columns character varying(255) DEFAULT ''::character varying NOT NULL,
          last_run integer DEFAULT 0 NOT NULL,
          last_run_id integer DEFAULT 0 NOT NULL,
          map text,
          modified integer DEFAULT 0 NOT NULL,
          name character varying(255) DEFAULT ''::character varying NOT NULL,
          next_run integer DEFAULT 0 NOT NULL,
          options text,
          run_mode character varying(16) DEFAULT ''::character varying NOT NULL,
          state character varying(16) DEFAULT ''::character varying NOT NULL,
          subtree_node_id integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY exp_data_sync ADD CONSTRAINT exp_data_sync_pkey PRIMARY KEY ( id );
        CREATE INDEX exp_data_sync_mode ON exp_data_sync USING btree ( run_mode, state );
    END IF;
END
$$;

DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_data_sync_conflict' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_data_sync_conflict_id_seq' ) THEN
            CREATE SEQUENCE exp_data_sync_conflict_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_data_sync_conflict (
          content_values text,
          detected integer DEFAULT 0 NOT NULL,
          id integer DEFAULT nextval('exp_data_sync_conflict_id_seq'::text) NOT NULL,
          link_id integer DEFAULT 0 NOT NULL,
          object_id integer DEFAULT 0 NOT NULL,
          resolution character varying(16) DEFAULT ''::character varying NOT NULL,
          resolved integer DEFAULT 0 NOT NULL,
          resolver_id integer DEFAULT 0 NOT NULL,
          row_key character varying(255) DEFAULT ''::character varying NOT NULL,
          row_values text,
          state character varying(16) DEFAULT ''::character varying NOT NULL,
          sync_id integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY exp_data_sync_conflict ADD CONSTRAINT exp_data_sync_conflict_pkey PRIMARY KEY ( id );
        CREATE INDEX exp_data_sync_conflict_state ON exp_data_sync_conflict USING btree ( sync_id, state );
    END IF;
END
$$;

DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_data_sync_link' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_data_sync_link_id_seq' ) THEN
            CREATE SEQUENCE exp_data_sync_link_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_data_sync_link (
          content_hash character varying(32) DEFAULT ''::character varying NOT NULL,
          content_modified integer DEFAULT 0 NOT NULL,
          id integer DEFAULT nextval('exp_data_sync_link_id_seq'::text) NOT NULL,
          object_id integer DEFAULT 0 NOT NULL,
          row_hash character varying(32) DEFAULT ''::character varying NOT NULL,
          row_key character varying(255) DEFAULT ''::character varying NOT NULL,
          row_modified integer DEFAULT 0 NOT NULL,
          sync_id integer DEFAULT 0 NOT NULL,
          synced integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY exp_data_sync_link ADD CONSTRAINT exp_data_sync_link_pkey PRIMARY KEY ( id );
        CREATE UNIQUE INDEX exp_data_sync_link_key ON exp_data_sync_link USING btree ( sync_id, row_key );
        CREATE INDEX exp_data_sync_link_object ON exp_data_sync_link USING btree ( sync_id, object_id );
    END IF;
END
$$;

-- The signed-in sessions of the users, "Your devices" (doc/eng-us/features/6.0/user-sessions.md).
--
-- One row per sign-in: when it started and was last used, the address, the User-Agent header and what it names, the
-- sign-in method, Remember me, and when and why it ended. The row is found by the SHA-256 of a random token kept in
-- the session; neither the token nor the session id is stored. Without the table nothing is tracked and every page
-- works as before; update/common/scripts/6.0/createusersessiontable.php creates it on any engine.
-- Created only when the table is missing (a DO block, PostgreSQL 9.0 or newer), so running this block again
-- changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'expuser_session' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'expuser_session_id_seq' ) THEN
            CREATE SEQUENCE expuser_session_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE expuser_session (
          browser character varying(64) DEFAULT ''::character varying NOT NULL,
          created integer DEFAULT 0 NOT NULL,
          device_type character varying(16) DEFAULT ''::character varying NOT NULL,
          end_reason character varying(32) DEFAULT ''::character varying NOT NULL,
          ended integer DEFAULT 0 NOT NULL,
          ended_by integer DEFAULT 0 NOT NULL,
          first_ip character varying(64) DEFAULT ''::character varying NOT NULL,
          id integer DEFAULT nextval('expuser_session_id_seq'::text) NOT NULL,
          last_active integer DEFAULT 0 NOT NULL,
          last_ip character varying(64) DEFAULT ''::character varying NOT NULL,
          method character varying(32) DEFAULT ''::character varying NOT NULL,
          os character varying(64) DEFAULT ''::character varying NOT NULL,
          remember_until integer DEFAULT 0 NOT NULL,
          siteaccess character varying(64) DEFAULT ''::character varying NOT NULL,
          token_hash character varying(64) DEFAULT ''::character varying NOT NULL,
          user_agent character varying(512) DEFAULT ''::character varying NOT NULL,
          user_id integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY expuser_session ADD CONSTRAINT expuser_session_pkey PRIMARY KEY ( id );
        CREATE UNIQUE INDEX expuser_session_token ON expuser_session USING btree ( token_hash );
        CREATE INDEX expuser_session_user ON expuser_session USING btree ( user_id, ended );
        CREATE INDEX expuser_session_active ON expuser_session USING btree ( ended, last_active );
    END IF;
END
$$;

--
-- What a signed-in session adds to its row of expuser_session (doc/eng-us/features/6.0/user-sessions.md): the host
-- the sign-in was made on, the country and place a local GeoIP database names (empty without one) and the second
-- step of the sign-in (totp, email, recovery). One row per session, removed with it. Without the table the sessions
-- are tracked as before, without these details; update/common/scripts/6.0/createusersessiontable.php creates it on
-- any engine. Created only when the table is missing, so running this block again changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'expuser_session_info' ) THEN
        CREATE TABLE expuser_session_info (
          auth_detail character varying(32) DEFAULT ''::character varying NOT NULL,
          country character varying(2) DEFAULT ''::character varying NOT NULL,
          host character varying(255) DEFAULT ''::character varying NOT NULL,
          location character varying(128) DEFAULT ''::character varying NOT NULL,
          session_id integer DEFAULT 0 NOT NULL,
          user_id integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY expuser_session_info ADD CONSTRAINT expuser_session_info_pkey PRIMARY KEY ( session_id );
        CREATE INDEX expuser_session_info_user ON expuser_session_info USING btree ( user_id );
    END IF;
END
$$;

--
-- ezuser.login: one account per login.
--
-- A new installation has the unique index ezuser_login from the kernel schema.
-- On an upgrade this file does not add it: the statement fails on a database
-- where two accounts have the same login. Add it with the command, which lists
-- the duplicates first (also logins that differ only in case, which signing in
-- cannot tell apart) and adds the index only when there are none:
--
--   ./console exp:user-login-check              (report, changes nothing)
--   ./console exp:user-login-check --fix-index  (adds the index after a clean report)
--
-- What --fix-index runs on PostgreSQL, in one transaction:
--
-- DROP INDEX ezuser_login;
-- CREATE UNIQUE INDEX ezuser_login ON ezuser ( login );

--
-- ezprest_authcode: PKCE (RFC 7636) for the OAuth authorization code flow.
-- oauth/authorize stores the code_challenge and code_challenge_method of the request with the code; the token end
-- point checks the code_verifier against them. Without these columns no authorization code can be issued.
--
ALTER TABLE ezprest_authcode ADD COLUMN IF NOT EXISTS code_challenge character varying(128);
ALTER TABLE ezprest_authcode ADD COLUMN IF NOT EXISTS code_challenge_method character varying(10);

--
-- OAuth for public and native applications (6.0.15, doc/eng-us/headless/oauth-for-apps.md):
-- ezprest_clients.redirect_uris, the redirect URIs of a client, one per line (endpoint_uri keeps the first);
-- ezprest_authcode.redirect_uri, the redirect_uri a code was issued for, which the token request must repeat;
-- ezprest_token_rotated, the SHA-256 hashes of refresh tokens that were rotated, so their reuse is detected.
-- Without them the OAuth server issues no code and the oauthadmin pages cannot store a client.
--
ALTER TABLE ezprest_clients ADD COLUMN IF NOT EXISTS redirect_uris text;
ALTER TABLE ezprest_authcode ADD COLUMN IF NOT EXISTS redirect_uri text;
CREATE TABLE IF NOT EXISTS ezprest_token_rotated (
    client_id character varying(200) DEFAULT ''::character varying NOT NULL,
    expirytime bigint DEFAULT '0' NOT NULL,
    id character varying(200) DEFAULT ''::character varying NOT NULL,
    user_id integer DEFAULT 0 NOT NULL,
    CONSTRAINT ezprest_token_rotated_pkey PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS token_rotated_expirytime ON ezprest_token_rotated USING btree (expirytime);
--
-- OpenID Connect (6.0.15, doc/eng-us/headless/openid-connect.md): ezprest_authcode.oidc_nonce, the nonce of the
-- authorization request that the ID token repeats; ezprest_authcode.oidc_auth_time and ezprest_token.oidc_auth_time,
-- when the user signed in (the auth_time claim, carried to every refresh). Without them no authorization code and
-- no token can be stored.
--
ALTER TABLE ezprest_authcode ADD COLUMN IF NOT EXISTS oidc_auth_time bigint DEFAULT '0' NOT NULL;
ALTER TABLE ezprest_authcode ADD COLUMN IF NOT EXISTS oidc_nonce character varying(255);
ALTER TABLE ezprest_token ADD COLUMN IF NOT EXISTS oidc_auth_time bigint DEFAULT '0' NOT NULL;

-- Passkeys (doc/eng-us/guides/passkeys.md).
--
-- One row per passkey (WebAuthn credential) a user registered on user/passkeys. credential_id
-- and public_key are base64url (the COSE key the authenticator sent); credential_hash is the
-- SHA-256 (hex) of the credential id, what a sign-in looks the passkey up by. user_handle is
-- the random handle the browser keeps with the passkey (never the user id). sign_count is the
-- authenticator's signature counter; created and last_used are timestamps (0 = not yet).
-- Created only when the table is missing (a DO block, PostgreSQL 9.0 or newer), so running this block
-- again changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exppasskey' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exppasskey_id_seq' ) THEN
            CREATE SEQUENCE exppasskey_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exppasskey (
          aaguid character varying(36) DEFAULT ''::character varying NOT NULL,
          algorithm integer DEFAULT 0 NOT NULL,
          backup_eligible integer DEFAULT 0 NOT NULL,
          backup_state integer DEFAULT 0 NOT NULL,
          created integer DEFAULT 0 NOT NULL,
          credential_hash character varying(64) DEFAULT ''::character varying NOT NULL,
          credential_id text,
          id integer DEFAULT nextval('exppasskey_id_seq'::text) NOT NULL,
          last_ip character varying(64) DEFAULT ''::character varying NOT NULL,
          last_used integer DEFAULT 0 NOT NULL,
          name character varying(255) DEFAULT ''::character varying NOT NULL,
          public_key text,
          sign_count bigint DEFAULT 0 NOT NULL,
          transports character varying(255) DEFAULT ''::character varying NOT NULL,
          user_handle character varying(128) DEFAULT ''::character varying NOT NULL,
          user_id integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY exppasskey ADD CONSTRAINT exppasskey_pkey PRIMARY KEY ( id );
        CREATE UNIQUE INDEX exppasskey_credential ON exppasskey USING btree ( credential_hash );
        CREATE INDEX exppasskey_user ON exppasskey USING btree ( user_id );
    END IF;
END
$$;

-- Help maintained as content (doc/eng-us/features/6.0/help-content.md): exphelp_help_id records every help_id that
-- was Released and the object it belongs to, so the validator reports a help_id that was renamed or reused (clients
-- call it); exphelp_feedback keeps the answers to "Was this helpful?": the topic, yes or no, a reason from a fixed
-- list and the day, nothing about who answered. Without the tables both features are off and every page works as
-- before; ./console exp:help:content install creates them on any engine.
-- Written with IF NOT EXISTS, so running these statements again changes nothing.
CREATE TABLE IF NOT EXISTS exphelp_help_id (
    help_id character varying(80) DEFAULT ''::character varying NOT NULL,
    object_id integer DEFAULT 0 NOT NULL,
    released integer DEFAULT 0 NOT NULL,
    CONSTRAINT exphelp_help_id_pkey PRIMARY KEY (help_id)
);
CREATE INDEX IF NOT EXISTS exphelp_help_id_object ON exphelp_help_id USING btree (object_id);
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exphelp_feedback_id_seq' ) THEN
        CREATE SEQUENCE exphelp_feedback_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
    END IF;
END
$$;
CREATE TABLE IF NOT EXISTS exphelp_feedback (
    created integer DEFAULT 0 NOT NULL,
    help_id character varying(80) DEFAULT ''::character varying NOT NULL,
    helpful integer DEFAULT 0 NOT NULL,
    id integer DEFAULT nextval('exphelp_feedback_id_seq'::text) NOT NULL,
    language character varying(20) DEFAULT ''::character varying NOT NULL,
    object_id integer DEFAULT 0 NOT NULL,
    reason character varying(32) DEFAULT ''::character varying NOT NULL,
    CONSTRAINT exphelp_feedback_pkey PRIMARY KEY (id)
);
CREATE INDEX IF NOT EXISTS exphelp_feedback_object ON exphelp_feedback USING btree (object_id, created);
CREATE INDEX IF NOT EXISTS exphelp_feedback_created ON exphelp_feedback USING btree (created);

--
-- ezorder.siteaccess: the siteaccess (store or site) an order was placed in
-- (doc/eng-us/features/6.0/order-siteaccess.md). The shop records it when the
-- basket becomes an order; the order view and the order lists show it and
-- filter by it. Orders placed before keep '' and are shown as unknown: which
-- siteaccess they came from is not recorded; bin/php/expbackfillordersiteaccess.php
-- infers it from the content tree where it can (dry run unless --apply).
-- Until the column is there the kernel stores and reads orders without it.
-- Added only when it is missing, so the block can run again.
--

DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.columns
                    WHERE table_schema = current_schema()
                      AND table_name = 'ezorder'
                      AND column_name = 'siteaccess' ) THEN
        ALTER TABLE ezorder ADD siteaccess character varying(255) DEFAULT ''::character varying NOT NULL;
    END IF;
END
$$;

--
-- expuser_audit: the user audit log (doc/eng-us/features/6.0/user-audit.md). One row per
-- security event about a user account or a user group (a change with its fields before and
-- after, a sign-in, a refused attempt, a role assignment): who, when, where (siteaccess, host,
-- the address as the audit's privacy rules leave it), whom and what. Filled from the audit
-- records of the access channel; read on user/audit. Never a password, a hash or a secret.
-- Created only when the table is missing, so running this block again changes nothing.
--
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'expuser_audit' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'expuser_audit_id_seq' ) THEN
            CREATE SEQUENCE expuser_audit_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE expuser_audit (
          actor_id integer DEFAULT 0 NOT NULL,
          actor_login character varying(150) DEFAULT ''::character varying NOT NULL,
          client_ip character varying(64) DEFAULT ''::character varying NOT NULL,
          created integer DEFAULT 0 NOT NULL,
          event_id character varying(26) DEFAULT ''::character varying NOT NULL,
          event_name character varying(128) DEFAULT ''::character varying NOT NULL,
          host character varying(255) DEFAULT ''::character varying NOT NULL,
          id integer DEFAULT nextval('expuser_audit_id_seq'::text) NOT NULL,
          module_view character varying(128) DEFAULT ''::character varying NOT NULL,
          reason character varying(64) DEFAULT ''::character varying NOT NULL,
          request_id character varying(40) DEFAULT ''::character varying NOT NULL,
          result character varying(16) DEFAULT ''::character varying NOT NULL,
          siteaccess character varying(64) DEFAULT ''::character varying NOT NULL,
          target_id integer DEFAULT 0 NOT NULL,
          target_login character varying(150) DEFAULT ''::character varying NOT NULL,
          target_type character varying(16) DEFAULT ''::character varying NOT NULL,
          time_ms bigint DEFAULT 0 NOT NULL,
          value_after text,
          value_before text
        );
        ALTER TABLE ONLY expuser_audit ADD CONSTRAINT expuser_audit_pkey PRIMARY KEY ( id );
        CREATE UNIQUE INDEX expuser_audit_event ON expuser_audit USING btree ( event_id );
        CREATE INDEX expuser_audit_target ON expuser_audit USING btree ( target_id, created );
        CREATE INDEX expuser_audit_actor ON expuser_audit USING btree ( actor_id, created );
        CREATE INDEX expuser_audit_name ON expuser_audit USING btree ( event_name, created );
        CREATE INDEX expuser_audit_created ON expuser_audit USING btree ( created );
    END IF;
END
$$;

-- expupgrade_step: the older record of exp:upgrade, which only a pre-release of 6.0.15 had (no released
-- version has it). exp_migration below replaces it: its rows are copied over and the table is dropped at the
-- end of this section. Created empty here when it is missing, so the copy below can read it on every
-- installation; the upgrade step 6.0.15-upgrade-record-table does the same from the console.

CREATE TABLE IF NOT EXISTS expupgrade_step (
    applied_at integer DEFAULT 0 NOT NULL,
    applied_by character varying(150) DEFAULT ''::character varying NOT NULL,
    checksum character varying(64) DEFAULT ''::character varying NOT NULL,
    duration_ms integer DEFAULT 0 NOT NULL,
    engine character varying(30) DEFAULT ''::character varying NOT NULL,
    message character varying(1000) DEFAULT ''::character varying NOT NULL,
    stage character varying(20) DEFAULT ''::character varying NOT NULL,
    state character varying(20) DEFAULT ''::character varying NOT NULL,
    step_id character varying(150) DEFAULT ''::character varying NOT NULL,
    "version" character varying(30) DEFAULT ''::character varying NOT NULL,
    CONSTRAINT expupgrade_step_pkey PRIMARY KEY ( step_id )
);

-- exp_static_run and exp_static_page: the record of static publishing, one row per publish or rollback of a
-- target and one per page of a target as last published (the upgrade step 6.0.15-static-publish-tables makes
-- them). Written with IF NOT EXISTS, so running these statements again changes nothing.

CREATE TABLE IF NOT EXISTS exp_static_page (
    built_at integer DEFAULT 0 NOT NULL,
    hash character varying(64) DEFAULT ''::character varying NOT NULL,
    node_id integer DEFAULT 0 NOT NULL,
    page_bytes integer DEFAULT 0 NOT NULL,
    path character varying(255) DEFAULT ''::character varying NOT NULL,
    stale integer DEFAULT 0 NOT NULL,
    target character varying(50) DEFAULT ''::character varying NOT NULL,
    CONSTRAINT exp_static_page_pkey PRIMARY KEY ( target, path )
);
CREATE INDEX IF NOT EXISTS exp_static_page_node ON exp_static_page USING btree ( node_id );

CREATE TABLE IF NOT EXISTS exp_static_run (
    added integer DEFAULT 0 NOT NULL,
    bytes integer DEFAULT 0 NOT NULL,
    changed integer DEFAULT 0 NOT NULL,
    commit_id character varying(64) DEFAULT ''::character varying NOT NULL,
    files integer DEFAULT 0 NOT NULL,
    finished_at integer DEFAULT 0 NOT NULL,
    kind character varying(20) DEFAULT ''::character varying NOT NULL,
    message character varying(1000) DEFAULT ''::character varying NOT NULL,
    pages integer DEFAULT 0 NOT NULL,
    push_state character varying(20) DEFAULT ''::character varying NOT NULL,
    removed integer DEFAULT 0 NOT NULL,
    run_by character varying(150) DEFAULT ''::character varying NOT NULL,
    run_id character varying(64) DEFAULT ''::character varying NOT NULL,
    started_at integer DEFAULT 0 NOT NULL,
    state character varying(20) DEFAULT ''::character varying NOT NULL,
    tag_name character varying(150) DEFAULT ''::character varying NOT NULL,
    target character varying(50) DEFAULT ''::character varying NOT NULL,
    CONSTRAINT exp_static_run_pkey PRIMARY KEY ( run_id )
);
CREATE INDEX IF NOT EXISTS exp_static_run_target ON exp_static_run USING btree ( target, started_at );

-- exp_migration and exp_migration_run: the migration record (one row per migration, the key is its source and
-- id) and its runs; exp:upgrade writes its steps there as migrations of the source "kernel" (the upgrade step
-- 6.0.15-migration-tables makes them). No sequence. Written with IF NOT EXISTS, the copy leaves out a row that
-- exp_migration has already and the table expupgrade_step is gone afterwards, so running these statements again
-- changes nothing.

CREATE TABLE IF NOT EXISTS exp_migration (
    caption_id character varying(150) DEFAULT ''::character varying NOT NULL,
    checksum character varying(64) DEFAULT ''::character varying NOT NULL,
    duration_ms integer DEFAULT 0 NOT NULL,
    engine character varying(30) DEFAULT ''::character varying NOT NULL,
    environment character varying(50) DEFAULT ''::character varying NOT NULL,
    file_path character varying(255) DEFAULT ''::character varying NOT NULL,
    finished_at integer DEFAULT 0 NOT NULL,
    message character varying(1000) DEFAULT ''::character varying NOT NULL,
    migration_id character varying(150) DEFAULT ''::character varying NOT NULL,
    revision character varying(64) DEFAULT ''::character varying NOT NULL,
    run_by character varying(150) DEFAULT ''::character varying NOT NULL,
    run_id character varying(64) DEFAULT ''::character varying NOT NULL,
    source character varying(100) DEFAULT ''::character varying NOT NULL,
    stage character varying(20) DEFAULT ''::character varying NOT NULL,
    started_at integer DEFAULT 0 NOT NULL,
    state character varying(20) DEFAULT ''::character varying NOT NULL,
    "version" character varying(30) DEFAULT ''::character varying NOT NULL,
    CONSTRAINT exp_migration_pkey PRIMARY KEY ( source, migration_id )
);
CREATE INDEX IF NOT EXISTS exp_migration_run_id ON exp_migration USING btree ( run_id );

CREATE TABLE IF NOT EXISTS exp_migration_run (
    caption_post character varying(150) DEFAULT ''::character varying NOT NULL,
    caption_pre character varying(150) DEFAULT ''::character varying NOT NULL,
    commit_id character varying(64) DEFAULT ''::character varying NOT NULL,
    environment character varying(50) DEFAULT ''::character varying NOT NULL,
    finished_at integer DEFAULT 0 NOT NULL,
    log_file character varying(255) DEFAULT ''::character varying NOT NULL,
    message character varying(1000) DEFAULT ''::character varying NOT NULL,
    push_state character varying(20) DEFAULT ''::character varying NOT NULL,
    run_by character varying(150) DEFAULT ''::character varying NOT NULL,
    run_id character varying(64) DEFAULT ''::character varying NOT NULL,
    started_at integer DEFAULT 0 NOT NULL,
    state character varying(20) DEFAULT ''::character varying NOT NULL,
    tag_name character varying(150) DEFAULT ''::character varying NOT NULL,
    CONSTRAINT exp_migration_run_pkey PRIMARY KEY ( run_id )
);
CREATE INDEX IF NOT EXISTS exp_migration_run_started ON exp_migration_run USING btree ( started_at );

INSERT INTO exp_migration ( source, migration_id, stage, "version", state, started_at, finished_at, duration_ms, run_by, engine, checksum, message, caption_id )
  SELECT 'kernel', s.step_id, s.stage, s."version", s.state,
         CASE WHEN s.applied_at > 0 THEN GREATEST( s.applied_at - CAST( ROUND( s.duration_ms / 1000.0 ) AS integer ), 0 ) ELSE 0 END,
         s.applied_at, s.duration_ms, s.applied_by, s.engine, s.checksum, s.message,
         CASE WHEN s.stage = 'caption' AND s.step_id LIKE 'caption:%' THEN SUBSTRING( s.step_id FROM 9 ) ELSE '' END
    FROM expupgrade_step s
   WHERE NOT EXISTS ( SELECT 1 FROM exp_migration m WHERE m.source = 'kernel' AND m.migration_id = s.step_id );

DROP TABLE IF EXISTS expupgrade_step;

-- exp_migration_recording and exp_migration_recording_event: the recordings of changes for migrations (one row per
-- recording, one row per recorded change with the migration step it stands for as JSON in payload). The upgrade
-- step 6.0.15-migration-recording-tables does the same. No sequence. New tables only, written with IF NOT EXISTS,
-- so running these statements again changes nothing.

CREATE TABLE IF NOT EXISTS exp_migration_recording (
    environment character varying(50) DEFAULT ''::character varying NOT NULL,
    event_count integer DEFAULT 0 NOT NULL,
    kind character varying(20) DEFAULT ''::character varying NOT NULL,
    label character varying(255) DEFAULT ''::character varying NOT NULL,
    message character varying(1000) DEFAULT ''::character varying NOT NULL,
    recording_id character varying(64) DEFAULT ''::character varying NOT NULL,
    started_at integer DEFAULT 0 NOT NULL,
    state character varying(20) DEFAULT ''::character varying NOT NULL,
    stopped_at integer DEFAULT 0 NOT NULL,
    user_id integer DEFAULT 0 NOT NULL,
    CONSTRAINT exp_migration_recording_pkey PRIMARY KEY ( recording_id )
);
CREATE INDEX IF NOT EXISTS exp_migration_recording_state ON exp_migration_recording USING btree ( state );

CREATE TABLE IF NOT EXISTS exp_migration_recording_event (
    actor_id integer DEFAULT 0 NOT NULL,
    audit_name character varying(100) DEFAULT ''::character varying NOT NULL,
    event_id character varying(32) DEFAULT ''::character varying NOT NULL,
    payload text,
    recorded_at integer DEFAULT 0 NOT NULL,
    recording_id character varying(64) DEFAULT ''::character varying NOT NULL,
    step_mode character varying(20) DEFAULT ''::character varying NOT NULL,
    step_type character varying(50) DEFAULT ''::character varying NOT NULL,
    subject character varying(255) DEFAULT ''::character varying NOT NULL,
    CONSTRAINT exp_migration_recording_event_pkey PRIMARY KEY ( recording_id, event_id )
);

-- exp_migration_deploy and exp_migration_deploy_host: the record of the deploys of migrations to remotes (one row
-- per deploy, one per remote of it; exp:migration:deploy and Setup > Migrations > Deploys). The upgrade step
-- 6.0.15-migration-deploy-tables makes them the same way.
CREATE TABLE IF NOT EXISTS exp_migration_deploy (
    deploy_id character varying(64) DEFAULT ''::character varying NOT NULL,
    finished_at integer DEFAULT 0 NOT NULL,
    in_sync integer DEFAULT 0 NOT NULL,
    message character varying(1000) DEFAULT ''::character varying NOT NULL,
    mode character varying(20) DEFAULT ''::character varying NOT NULL,
    next_stage integer DEFAULT 0 NOT NULL,
    run_by character varying(150) DEFAULT ''::character varying NOT NULL,
    stages integer DEFAULT 0 NOT NULL,
    started_at integer DEFAULT 0 NOT NULL,
    state character varying(20) DEFAULT ''::character varying NOT NULL,
    CONSTRAINT exp_migration_deploy_pkey PRIMARY KEY ( deploy_id )
);
CREATE INDEX IF NOT EXISTS exp_migration_deploy_started ON exp_migration_deploy USING btree ( started_at );

CREATE TABLE IF NOT EXISTS exp_migration_deploy_host (
    address character varying(255) DEFAULT ''::character varying NOT NULL,
    applied integer DEFAULT 0 NOT NULL,
    caption character varying(150) DEFAULT ''::character varying NOT NULL,
    deploy_id character varying(64) DEFAULT ''::character varying NOT NULL,
    environment character varying(50) DEFAULT ''::character varying NOT NULL,
    message character varying(1000) DEFAULT ''::character varying NOT NULL,
    remote_id character varying(64) DEFAULT ''::character varying NOT NULL,
    stage integer DEFAULT 0 NOT NULL,
    state character varying(20) DEFAULT ''::character varying NOT NULL,
    transport character varying(20) DEFAULT ''::character varying NOT NULL,
    CONSTRAINT exp_migration_deploy_host_pkey PRIMARY KEY ( deploy_id, remote_id )
);
CREATE INDEX IF NOT EXISTS exp_migration_deploy_host_remote ON exp_migration_deploy_host USING btree ( remote_id );

-- exp_url_redirect, exp_urlmap_batch and exp_urlmap_batch_item: the redirects checked on the full request (path and
-- query) before the URL aliases, and the record of URL map imports, so that each can be undone (the upgrade step
-- 6.0.15-url-map makes them the same way). Each table with its sequence only when it is missing (a DO block,
-- PostgreSQL 9.0 or newer), so running these blocks again changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_url_redirect' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_url_redirect_id_seq' ) THEN
            CREATE SEQUENCE exp_url_redirect_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_url_redirect (
          batch_id integer DEFAULT 0 NOT NULL,
          created integer DEFAULT 0 NOT NULL,
          id integer DEFAULT nextval('exp_url_redirect_id_seq'::text) NOT NULL,
          "language" character varying(20) DEFAULT ''::character varying NOT NULL,
          modified integer DEFAULT 0 NOT NULL,
          siteaccess character varying(100) DEFAULT ''::character varying NOT NULL,
          source_key character varying(32) DEFAULT ''::character varying NOT NULL,
          source_path character varying(1000) DEFAULT ''::character varying NOT NULL,
          source_query character varying(1000) DEFAULT ''::character varying NOT NULL,
          status integer DEFAULT 301 NOT NULL,
          target character varying(2000) DEFAULT ''::character varying NOT NULL
        );
        ALTER TABLE ONLY exp_url_redirect ADD CONSTRAINT exp_url_redirect_pkey PRIMARY KEY ( id );
        CREATE INDEX exp_url_redirect_batch ON exp_url_redirect USING btree ( batch_id );
        CREATE INDEX exp_url_redirect_source ON exp_url_redirect USING btree ( source_key );
    END IF;
END
$$;
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_urlmap_batch' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_urlmap_batch_id_seq' ) THEN
            CREATE SEQUENCE exp_urlmap_batch_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_urlmap_batch (
          created integer DEFAULT 0 NOT NULL,
          created_count integer DEFAULT 0 NOT NULL,
          failed_count integer DEFAULT 0 NOT NULL,
          format character varying(20) DEFAULT ''::character varying NOT NULL,
          id integer DEFAULT nextval('exp_urlmap_batch_id_seq'::text) NOT NULL,
          "language" character varying(20) DEFAULT ''::character varying NOT NULL,
          on_conflict character varying(20) DEFAULT ''::character varying NOT NULL,
          rows_total integer DEFAULT 0 NOT NULL,
          siteaccess character varying(100) DEFAULT ''::character varying NOT NULL,
          skipped_count integer DEFAULT 0 NOT NULL,
          source_name character varying(255) DEFAULT ''::character varying NOT NULL,
          state character varying(20) DEFAULT ''::character varying NOT NULL,
          summary text,
          undone integer DEFAULT 0 NOT NULL,
          undone_by integer DEFAULT 0 NOT NULL,
          updated_count integer DEFAULT 0 NOT NULL,
          user_id integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY exp_urlmap_batch ADD CONSTRAINT exp_urlmap_batch_pkey PRIMARY KEY ( id );
        CREATE INDEX exp_urlmap_batch_created ON exp_urlmap_batch USING btree ( created );
    END IF;
END
$$;
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_urlmap_batch_item' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_urlmap_batch_item_id_seq' ) THEN
            CREATE SEQUENCE exp_urlmap_batch_item_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_urlmap_batch_item (
          "action" character varying(20) DEFAULT ''::character varying NOT NULL,
          after_image text,
          batch_id integer DEFAULT 0 NOT NULL,
          before_image text,
          id integer DEFAULT nextval('exp_urlmap_batch_item_id_seq'::text) NOT NULL,
          kind character varying(30) DEFAULT ''::character varying NOT NULL,
          line integer DEFAULT 0 NOT NULL,
          old_url character varying(1000) DEFAULT ''::character varying NOT NULL,
          seq integer DEFAULT 0 NOT NULL,
          state character varying(20) DEFAULT ''::character varying NOT NULL,
          target_key character varying(255) DEFAULT ''::character varying NOT NULL,
          target_table character varying(50) DEFAULT ''::character varying NOT NULL
        );
        ALTER TABLE ONLY exp_urlmap_batch_item ADD CONSTRAINT exp_urlmap_batch_item_pkey PRIMARY KEY ( id );
        CREATE INDEX exp_urlmap_batch_item_batch ON exp_urlmap_batch_item USING btree ( batch_id, seq );
    END IF;
END
$$;

-- Stored user notifications and their queued deliveries.
--
-- New tables only; nothing existing changes. Each block creates its table only when it is missing, so running
-- this statement again changes nothing.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'expusernotif' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'expusernotif_id_seq' ) THEN
            CREATE SEQUENCE expusernotif_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE expusernotif (
          browser_pending integer DEFAULT 0 NOT NULL,
          contentobject_id integer DEFAULT 0 NOT NULL,
          created integer DEFAULT 0 NOT NULL,
          data text,
          event_key character varying(64) DEFAULT ''::character varying NOT NULL,
          id integer DEFAULT nextval('expusernotif_id_seq'::text) NOT NULL,
          is_pending integer DEFAULT 0 NOT NULL,
          listed integer DEFAULT 0 NOT NULL,
          owner_id integer DEFAULT 0 NOT NULL,
          read_at integer DEFAULT 0 NOT NULL,
          reference character varying(100) DEFAULT ''::character varying NOT NULL,
          source character varying(50) DEFAULT ''::character varying NOT NULL,
          type character varying(100) DEFAULT ''::character varying NOT NULL
        );
        ALTER TABLE ONLY expusernotif ADD CONSTRAINT expusernotif_pkey PRIMARY KEY ( id );
        CREATE INDEX expusernotif_owner ON expusernotif USING btree ( owner_id, listed, is_pending, created );
        CREATE INDEX expusernotif_event ON expusernotif USING btree ( owner_id, type, event_key );
        CREATE INDEX expusernotif_created ON expusernotif USING btree ( created );
        CREATE INDEX expusernotif_object ON expusernotif USING btree ( contentobject_id );
        CREATE INDEX expusernotif_ref ON expusernotif USING btree ( source, reference );
    END IF;
END
$$;
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'expusernotif_delivery' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'expusernotif_delivery_id_seq' ) THEN
            CREATE SEQUENCE expusernotif_delivery_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE expusernotif_delivery (
          attempts integer DEFAULT 0 NOT NULL,
          channel character varying(20) DEFAULT ''::character varying NOT NULL,
          created integer DEFAULT 0 NOT NULL,
          id integer DEFAULT nextval('expusernotif_delivery_id_seq'::text) NOT NULL,
          modified integer DEFAULT 0 NOT NULL,
          notification_id integer DEFAULT 0 NOT NULL,
          payload text,
          reason character varying(100) DEFAULT ''::character varying NOT NULL,
          reference character varying(100) DEFAULT ''::character varying NOT NULL,
          siteaccess character varying(100) DEFAULT ''::character varying NOT NULL,
          source character varying(50) DEFAULT ''::character varying NOT NULL,
          state character varying(20) DEFAULT ''::character varying NOT NULL,
          transport character varying(50) DEFAULT ''::character varying NOT NULL,
          type character varying(100) DEFAULT ''::character varying NOT NULL
        );
        ALTER TABLE ONLY expusernotif_delivery ADD CONSTRAINT expusernotif_delivery_pkey PRIMARY KEY ( id );
        CREATE INDEX expusernotif_dlv_state ON expusernotif_delivery USING btree ( state, siteaccess, created );
        CREATE INDEX expusernotif_dlv_notif ON expusernotif_delivery USING btree ( notification_id );
    END IF;
END
$$;

-- The kernel's encryption system (expEncryption): keys, the settings of encrypted attributes, the audit.
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_encryption_key' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_encryption_key_id_seq' ) THEN
            CREATE SEQUENCE exp_encryption_key_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_encryption_key (
          algorithm character varying(48) DEFAULT ''::character varying NOT NULL,
          created integer DEFAULT 0 NOT NULL,
          creator_id integer DEFAULT 0 NOT NULL,
          driver character varying(32) DEFAULT ''::character varying NOT NULL,
          fingerprint character varying(128) DEFAULT ''::character varying NOT NULL,
          id integer DEFAULT nextval('exp_encryption_key_id_seq'::text) NOT NULL,
          key_id character varying(64) DEFAULT ''::character varying NOT NULL,
          kind character varying(16) DEFAULT ''::character varying NOT NULL,
          label character varying(255) DEFAULT ''::character varying NOT NULL,
          modified integer DEFAULT 0 NOT NULL,
          "owner" character varying(64) DEFAULT 'site'::character varying NOT NULL,
          public_key text,
          secret_name character varying(128) DEFAULT ''::character varying NOT NULL,
          status character varying(16) DEFAULT 'active'::character varying NOT NULL
        );
        ALTER TABLE ONLY exp_encryption_key ADD CONSTRAINT exp_encryption_key_pkey PRIMARY KEY ( id );
        CREATE UNIQUE INDEX exp_encryption_key_key_id ON exp_encryption_key USING btree ( key_id );
        CREATE INDEX exp_encryption_key_owner ON exp_encryption_key USING btree ( "owner", status );
    END IF;
END
$$;
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_encryption_setting' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_encryption_setting_id_seq' ) THEN
            CREATE SEQUENCE exp_encryption_setting_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_encryption_setting (
          id integer DEFAULT nextval('exp_encryption_setting_id_seq'::text) NOT NULL,
          modified integer DEFAULT 0 NOT NULL,
          modifier_id integer DEFAULT 0 NOT NULL,
          ref_id integer DEFAULT 0 NOT NULL,
          scope character varying(32) DEFAULT ''::character varying NOT NULL,
          settings text,
          version integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY exp_encryption_setting ADD CONSTRAINT exp_encryption_setting_pkey PRIMARY KEY ( id );
        CREATE UNIQUE INDEX exp_encryption_setting_ref ON exp_encryption_setting USING btree ( scope, ref_id, version );
    END IF;
END
$$;
DO $$
BEGIN
    IF NOT EXISTS ( SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = 'exp_encryption_audit' ) THEN
        IF NOT EXISTS ( SELECT 1 FROM information_schema.sequences WHERE sequence_schema = current_schema() AND sequence_name = 'exp_encryption_audit_id_seq' ) THEN
            CREATE SEQUENCE exp_encryption_audit_id_seq START 1 INCREMENT 1 MAXVALUE 9223372036854775807 MINVALUE 1 CACHE 1;
        END IF;
        CREATE TABLE exp_encryption_audit (
          context character varying(64) DEFAULT ''::character varying NOT NULL,
          created integer DEFAULT 0 NOT NULL,
          details text,
          driver character varying(32) DEFAULT ''::character varying NOT NULL,
          id integer DEFAULT nextval('exp_encryption_audit_id_seq'::text) NOT NULL,
          ip_hash character varying(64) DEFAULT ''::character varying NOT NULL,
          item_count integer DEFAULT 0 NOT NULL,
          key_id character varying(64) DEFAULT ''::character varying NOT NULL,
          object_id integer DEFAULT 0 NOT NULL,
          operation character varying(32) DEFAULT ''::character varying NOT NULL,
          result character varying(16) DEFAULT ''::character varying NOT NULL,
          siteaccess character varying(64) DEFAULT ''::character varying NOT NULL,
          user_id integer DEFAULT 0 NOT NULL
        );
        ALTER TABLE ONLY exp_encryption_audit ADD CONSTRAINT exp_encryption_audit_pkey PRIMARY KEY ( id );
        CREATE INDEX exp_encryption_audit_created ON exp_encryption_audit USING btree ( created );
        CREATE INDEX exp_encryption_audit_op ON exp_encryption_audit USING btree ( operation, created );
    END IF;
END
$$;
-- Languages beyond the 62 of ezcontent_language (exp_language), and what exists in them. Empty until they are switched on.
CREATE TABLE IF NOT EXISTS exp_language (
  disabled integer DEFAULT 0 NOT NULL,
  id bigint DEFAULT 0 NOT NULL,
  locale character varying(20) DEFAULT ''::character varying NOT NULL,
  name character varying(255) DEFAULT ''::character varying NOT NULL,
  CONSTRAINT exp_language_pkey PRIMARY KEY (id)
);
CREATE UNIQUE INDEX IF NOT EXISTS exp_language_locale ON exp_language USING btree (locale);
CREATE TABLE IF NOT EXISTS exp_content_translation (
  contentobject_id integer DEFAULT 0 NOT NULL,
  is_edited integer DEFAULT 0 NOT NULL,
  language_id bigint DEFAULT 0 NOT NULL,
  "version" integer DEFAULT 0 NOT NULL,
  CONSTRAINT exp_content_translation_pkey PRIMARY KEY (contentobject_id, "version", language_id)
);
CREATE INDEX IF NOT EXISTS exp_content_translation_lang ON exp_content_translation USING btree (language_id, contentobject_id);
CREATE TABLE IF NOT EXISTS exp_class_translation (
  contentclass_id integer DEFAULT 0 NOT NULL,
  contentclass_version integer DEFAULT 0 NOT NULL,
  language_id bigint DEFAULT 0 NOT NULL,
  name character varying(255) DEFAULT ''::character varying NOT NULL,
  CONSTRAINT exp_class_translation_pkey PRIMARY KEY (contentclass_id, contentclass_version, language_id)
);
CREATE INDEX IF NOT EXISTS exp_class_translation_lang ON exp_class_translation USING btree (language_id);
CREATE TABLE IF NOT EXISTS exp_state_translation (
  description text,
  language_id bigint DEFAULT 0 NOT NULL,
  name character varying(45) DEFAULT ''::character varying NOT NULL,
  owner_id integer DEFAULT 0 NOT NULL,
  owner_type integer DEFAULT 0 NOT NULL,
  CONSTRAINT exp_state_translation_pkey PRIMARY KEY (owner_type, owner_id, language_id)
);
CREATE INDEX IF NOT EXISTS exp_state_translation_lang ON exp_state_translation USING btree (language_id);
CREATE TABLE IF NOT EXISTS exp_urlalias (
  action character varying(255) DEFAULT ''::character varying NOT NULL,
  action_type character varying(32) DEFAULT ''::character varying NOT NULL,
  alias_redirects integer DEFAULT 1 NOT NULL,
  id integer DEFAULT 0 NOT NULL,
  is_alias integer DEFAULT 0 NOT NULL,
  is_original integer DEFAULT 0 NOT NULL,
  language_id bigint DEFAULT 0 NOT NULL,
  link integer DEFAULT 0 NOT NULL,
  parent integer DEFAULT 0 NOT NULL,
  text text NOT NULL,
  text_md5 character varying(32) DEFAULT ''::character varying NOT NULL,
  CONSTRAINT exp_urlalias_pkey PRIMARY KEY (parent, text_md5, language_id)
);
CREATE INDEX IF NOT EXISTS exp_urlalias_action ON exp_urlalias USING btree (action, is_original);
CREATE INDEX IF NOT EXISTS exp_urlalias_id ON exp_urlalias USING btree (id);
CREATE INDEX IF NOT EXISTS exp_urlalias_lang ON exp_urlalias USING btree (language_id);
