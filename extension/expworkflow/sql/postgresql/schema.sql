-- expworkflow (the Exponential workflow engine): the tables expwf_definition, expwf_binding, expwf_instance, expwf_history, expwf_timer, expwf_vote, expwf_reviewer, expwf_hook, expwf_delivery, expwf_outward, expwf_mail_link, expwf_callback (postgresql).
-- Generated from expWorkflowSchema::definition() by expWorkflowCommand::schemaFiles() (install-schema --write-files);
-- ./console ext:expworkflow:install-schema creates the same tables in a running installation.

CREATE SEQUENCE IF NOT EXISTS expwf_definition_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_definition (
  body text,
  created integer DEFAULT 0 NOT NULL,
  creator_id integer DEFAULT 0 NOT NULL,
  def_version integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expwf_definition_id_seq'::text) NOT NULL,
  identifier character varying(60) DEFAULT ''::character varying NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  name character varying(255) DEFAULT ''::character varying NOT NULL,
  status character varying(16) DEFAULT 'draft'::character varying NOT NULL
);

CREATE UNIQUE INDEX expwf_definition_idver ON expwf_definition USING btree ( identifier, def_version );
CREATE INDEX expwf_definition_idstat ON expwf_definition USING btree ( identifier, status );
ALTER TABLE ONLY expwf_definition ADD CONSTRAINT expwf_definition_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expwf_binding_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_binding (
  class_identifier character varying(60) DEFAULT ''::character varying NOT NULL,
  enabled integer DEFAULT 1 NOT NULL,
  id integer DEFAULT nextval('expwf_binding_id_seq'::text) NOT NULL,
  language_code character varying(20) DEFAULT ''::character varying NOT NULL,
  operation character varying(20) DEFAULT 'publish'::character varying NOT NULL,
  priority integer DEFAULT 0 NOT NULL,
  section_id integer DEFAULT 0 NOT NULL,
  start_state character varying(100) DEFAULT ''::character varying NOT NULL,
  subtree_path character varying(255) DEFAULT ''::character varying NOT NULL,
  wf_identifier character varying(60) DEFAULT ''::character varying NOT NULL
);

CREATE INDEX expwf_binding_class ON expwf_binding USING btree ( class_identifier, enabled );
ALTER TABLE ONLY expwf_binding ADD CONSTRAINT expwf_binding_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expwf_instance_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_instance (
  collab_id integer DEFAULT 0 NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  definition_id integer DEFAULT 0 NOT NULL,
  drift_state character varying(45) DEFAULT ''::character varying NOT NULL,
  edit_version integer DEFAULT 0 NOT NULL,
  entered integer DEFAULT 0 NOT NULL,
  fire_token character varying(32) DEFAULT ''::character varying NOT NULL,
  id integer DEFAULT nextval('expwf_instance_id_seq'::text) NOT NULL,
  language_code character varying(20) DEFAULT ''::character varying NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  obj_version integer DEFAULT 0 NOT NULL,
  object_id integer DEFAULT 0 NOT NULL,
  operation character varying(20) DEFAULT 'publish'::character varying NOT NULL,
  operation_args text,
  parent_entered integer DEFAULT 0 NOT NULL,
  parent_id integer DEFAULT 0 NOT NULL,
  process_id integer DEFAULT 0 NOT NULL,
  stage character varying(60) DEFAULT ''::character varying NOT NULL,
  status character varying(16) DEFAULT 'running'::character varying NOT NULL,
  uuid character varying(36) DEFAULT ''::character varying NOT NULL,
  votes_reset integer DEFAULT 0 NOT NULL,
  wait_job character varying(36) DEFAULT ''::character varying NOT NULL
);

CREATE UNIQUE INDEX expwf_instance_uuid ON expwf_instance USING btree ( uuid );
CREATE INDEX expwf_instance_object ON expwf_instance USING btree ( object_id, obj_version, status );
CREATE INDEX expwf_instance_stage ON expwf_instance USING btree ( status, stage );
CREATE INDEX expwf_instance_def ON expwf_instance USING btree ( definition_id );
CREATE INDEX expwf_instance_op ON expwf_instance USING btree ( object_id, operation, status );
CREATE INDEX expwf_instance_parent ON expwf_instance USING btree ( parent_id, parent_entered );
ALTER TABLE ONLY expwf_instance ADD CONSTRAINT expwf_instance_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expwf_history_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_history (
  created integer DEFAULT 0 NOT NULL,
  fired_by character varying(16) DEFAULT ''::character varying NOT NULL,
  from_stage character varying(60) DEFAULT ''::character varying NOT NULL,
  id integer DEFAULT nextval('expwf_history_id_seq'::text) NOT NULL,
  instance_id integer DEFAULT 0 NOT NULL,
  job_uuid character varying(36) DEFAULT ''::character varying NOT NULL,
  kind character varying(10) DEFAULT 'fire'::character varying NOT NULL,
  note text,
  to_stage character varying(60) DEFAULT ''::character varying NOT NULL,
  transition character varying(60) DEFAULT ''::character varying NOT NULL,
  user_id integer DEFAULT 0 NOT NULL
);

CREATE INDEX expwf_history_inst ON expwf_history USING btree ( instance_id, id );
ALTER TABLE ONLY expwf_history ADD CONSTRAINT expwf_history_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expwf_timer_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_timer (
  due integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expwf_timer_id_seq'::text) NOT NULL,
  instance_id integer DEFAULT 0 NOT NULL,
  job_uuid character varying(36) DEFAULT ''::character varying NOT NULL,
  kind character varying(10) DEFAULT 'fire'::character varying NOT NULL,
  state character varying(16) DEFAULT 'pending'::character varying NOT NULL,
  transition character varying(60) DEFAULT ''::character varying NOT NULL
);

CREATE INDEX expwf_timer_due ON expwf_timer USING btree ( state, due );
CREATE INDEX expwf_timer_inst ON expwf_timer USING btree ( instance_id );
ALTER TABLE ONLY expwf_timer ADD CONSTRAINT expwf_timer_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expwf_vote_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_vote (
  created integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expwf_vote_id_seq'::text) NOT NULL,
  instance_id integer DEFAULT 0 NOT NULL,
  note text,
  stage character varying(60) DEFAULT ''::character varying NOT NULL,
  transition character varying(60) DEFAULT ''::character varying NOT NULL,
  user_id integer DEFAULT 0 NOT NULL
);

CREATE UNIQUE INDEX expwf_vote_once ON expwf_vote USING btree ( instance_id, stage, user_id );
ALTER TABLE ONLY expwf_vote ADD CONSTRAINT expwf_vote_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expwf_reviewer_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_reviewer (
  id integer DEFAULT nextval('expwf_reviewer_id_seq'::text) NOT NULL,
  instance_id integer DEFAULT 0 NOT NULL,
  stage character varying(60) DEFAULT ''::character varying NOT NULL,
  user_id integer DEFAULT 0 NOT NULL
);

CREATE INDEX expwf_reviewer_inst ON expwf_reviewer USING btree ( instance_id, stage );
ALTER TABLE ONLY expwf_reviewer ADD CONSTRAINT expwf_reviewer_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expwf_hook_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_hook (
  created integer DEFAULT 0 NOT NULL,
  enabled integer DEFAULT 0 NOT NULL,
  events text,
  id integer DEFAULT nextval('expwf_hook_id_seq'::text) NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  name character varying(255) DEFAULT ''::character varying NOT NULL,
  payload_tpl text,
  secret_ref character varying(60) DEFAULT ''::character varying NOT NULL,
  url character varying(255) DEFAULT ''::character varying NOT NULL
);

CREATE UNIQUE INDEX expwf_hook_name ON expwf_hook USING btree ( name );
ALTER TABLE ONLY expwf_hook ADD CONSTRAINT expwf_hook_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expwf_delivery_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_delivery (
  attempt integer DEFAULT 0 NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  event character varying(100) DEFAULT ''::character varying NOT NULL,
  hook_id integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expwf_delivery_id_seq'::text) NOT NULL,
  instance_id integer DEFAULT 0 NOT NULL,
  job_uuid character varying(36) DEFAULT ''::character varying NOT NULL,
  outcome character varying(20) DEFAULT 'sent'::character varying NOT NULL,
  response_excerpt text,
  status_code integer DEFAULT 0 NOT NULL
);

CREATE INDEX expwf_delivery_hook ON expwf_delivery USING btree ( hook_id, id );
CREATE INDEX expwf_delivery_inst ON expwf_delivery USING btree ( instance_id );
ALTER TABLE ONLY expwf_delivery ADD CONSTRAINT expwf_delivery_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expwf_outward_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_outward (
  action_ref character varying(100) DEFAULT ''::character varying NOT NULL,
  created integer DEFAULT 0 NOT NULL,
  detail text,
  id integer DEFAULT nextval('expwf_outward_id_seq'::text) NOT NULL,
  instance_id integer DEFAULT 0 NOT NULL,
  job_uuid character varying(36) DEFAULT ''::character varying NOT NULL,
  modified integer DEFAULT 0 NOT NULL,
  recipient character varying(255) DEFAULT ''::character varying NOT NULL,
  recipient_hash character varying(40) DEFAULT ''::character varying NOT NULL,
  state character varying(10) DEFAULT 'claimed'::character varying NOT NULL
);

CREATE UNIQUE INDEX expwf_outward_once ON expwf_outward USING btree ( instance_id, action_ref, recipient_hash );
ALTER TABLE ONLY expwf_outward ADD CONSTRAINT expwf_outward_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expwf_mail_link_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_mail_link (
  created integer DEFAULT 0 NOT NULL,
  entered integer DEFAULT 0 NOT NULL,
  history_id integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expwf_mail_link_id_seq'::text) NOT NULL,
  instance_id integer DEFAULT 0 NOT NULL,
  transition character varying(60) DEFAULT ''::character varying NOT NULL,
  user_id integer DEFAULT 0 NOT NULL
);

CREATE UNIQUE INDEX expwf_mail_link_once ON expwf_mail_link USING btree ( instance_id, entered, user_id );
CREATE INDEX expwf_mail_link_created ON expwf_mail_link USING btree ( created );
ALTER TABLE ONLY expwf_mail_link ADD CONSTRAINT expwf_mail_link_pkey PRIMARY KEY ( id );
CREATE SEQUENCE IF NOT EXISTS expwf_callback_id_seq
  START 1
  INCREMENT 1
  MAXVALUE 9223372036854775807
  MINVALUE 1
  CACHE 1;
CREATE TABLE IF NOT EXISTS expwf_callback (
  created integer DEFAULT 0 NOT NULL,
  entered integer DEFAULT 0 NOT NULL,
  id integer DEFAULT nextval('expwf_callback_id_seq'::text) NOT NULL,
  instance_id integer DEFAULT 0 NOT NULL,
  request_id character varying(36) DEFAULT ''::character varying NOT NULL,
  transition character varying(60) DEFAULT ''::character varying NOT NULL
);

CREATE UNIQUE INDEX expwf_callback_once ON expwf_callback USING btree ( instance_id, transition, entered );
CREATE INDEX expwf_callback_created ON expwf_callback USING btree ( created );
ALTER TABLE ONLY expwf_callback ADD CONSTRAINT expwf_callback_pkey PRIMARY KEY ( id );
