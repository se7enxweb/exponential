-- expworkflow (the Exponential workflow engine): the tables expwf_definition, expwf_binding, expwf_instance, expwf_history, expwf_timer, expwf_vote, expwf_reviewer, expwf_hook, expwf_delivery, expwf_outward, expwf_mail_link, expwf_callback (sqlite).
-- Generated from expWorkflowSchema::definition() by expWorkflowCommand::schemaFiles() (install-schema --write-files);
-- ./console ext:expworkflow:install-schema creates the same tables in a running installation.

CREATE TABLE expwf_definition (
  body longtext,
  created INTEGER(11) NOT NULL DEFAULT '0',
  creator_id INTEGER(11) NOT NULL DEFAULT '0',
  def_version INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  identifier varchar(60) NOT NULL DEFAULT '',
  modified INTEGER(11) NOT NULL DEFAULT '0',
  name varchar(255) NOT NULL DEFAULT '',
  status varchar(16) NOT NULL DEFAULT 'draft'
);

CREATE  INDEX expwf_definition_idstat ON expwf_definition  ( identifier, status );
CREATE  UNIQUE INDEX expwf_definition_idver ON expwf_definition  ( identifier, def_version );
CREATE TABLE expwf_binding (
  class_identifier varchar(60) NOT NULL DEFAULT '',
  enabled INTEGER(11) NOT NULL DEFAULT '1',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  language_code varchar(20) NOT NULL DEFAULT '',
  operation varchar(20) NOT NULL DEFAULT 'publish',
  priority INTEGER(11) NOT NULL DEFAULT '0',
  section_id INTEGER(11) NOT NULL DEFAULT '0',
  start_state varchar(100) NOT NULL DEFAULT '',
  subtree_path varchar(255) NOT NULL DEFAULT '',
  wf_identifier varchar(60) NOT NULL DEFAULT ''
);

CREATE  INDEX expwf_binding_class ON expwf_binding  ( class_identifier, enabled );
CREATE TABLE expwf_instance (
  collab_id INTEGER(11) NOT NULL DEFAULT '0',
  created INTEGER(11) NOT NULL DEFAULT '0',
  definition_id INTEGER(11) NOT NULL DEFAULT '0',
  drift_state varchar(45) NOT NULL DEFAULT '',
  edit_version INTEGER(11) NOT NULL DEFAULT '0',
  entered INTEGER(11) NOT NULL DEFAULT '0',
  fire_token varchar(32) NOT NULL DEFAULT '',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  language_code varchar(20) NOT NULL DEFAULT '',
  modified INTEGER(11) NOT NULL DEFAULT '0',
  obj_version INTEGER(11) NOT NULL DEFAULT '0',
  object_id INTEGER(11) NOT NULL DEFAULT '0',
  operation varchar(20) NOT NULL DEFAULT 'publish',
  operation_args longtext,
  parent_entered INTEGER(11) NOT NULL DEFAULT '0',
  parent_id INTEGER(11) NOT NULL DEFAULT '0',
  process_id INTEGER(11) NOT NULL DEFAULT '0',
  stage varchar(60) NOT NULL DEFAULT '',
  status varchar(16) NOT NULL DEFAULT 'running',
  uuid varchar(36) NOT NULL DEFAULT '',
  votes_reset INTEGER(11) NOT NULL DEFAULT '0',
  wait_job varchar(36) NOT NULL DEFAULT ''
);

CREATE  INDEX expwf_instance_def ON expwf_instance  ( definition_id );
CREATE  INDEX expwf_instance_object ON expwf_instance  ( object_id, obj_version, status );
CREATE  INDEX expwf_instance_op ON expwf_instance  ( object_id, operation, status );
CREATE  INDEX expwf_instance_parent ON expwf_instance  ( parent_id, parent_entered );
CREATE  INDEX expwf_instance_stage ON expwf_instance  ( status, stage );
CREATE  UNIQUE INDEX expwf_instance_uuid ON expwf_instance  ( uuid );
CREATE TABLE expwf_history (
  created INTEGER(11) NOT NULL DEFAULT '0',
  fired_by varchar(16) NOT NULL DEFAULT '',
  from_stage varchar(60) NOT NULL DEFAULT '',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  instance_id INTEGER(11) NOT NULL DEFAULT '0',
  job_uuid varchar(36) NOT NULL DEFAULT '',
  kind varchar(10) NOT NULL DEFAULT 'fire',
  note longtext,
  to_stage varchar(60) NOT NULL DEFAULT '',
  transition varchar(60) NOT NULL DEFAULT '',
  user_id INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  INDEX expwf_history_inst ON expwf_history  ( instance_id, id );
CREATE TABLE expwf_timer (
  due INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  instance_id INTEGER(11) NOT NULL DEFAULT '0',
  job_uuid varchar(36) NOT NULL DEFAULT '',
  kind varchar(10) NOT NULL DEFAULT 'fire',
  state varchar(16) NOT NULL DEFAULT 'pending',
  transition varchar(60) NOT NULL DEFAULT ''
);

CREATE  INDEX expwf_timer_due ON expwf_timer  ( state, due );
CREATE  INDEX expwf_timer_inst ON expwf_timer  ( instance_id );
CREATE TABLE expwf_vote (
  created INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  instance_id INTEGER(11) NOT NULL DEFAULT '0',
  note longtext,
  stage varchar(60) NOT NULL DEFAULT '',
  transition varchar(60) NOT NULL DEFAULT '',
  user_id INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  UNIQUE INDEX expwf_vote_once ON expwf_vote  ( instance_id, stage, user_id );
CREATE TABLE expwf_reviewer (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  instance_id INTEGER(11) NOT NULL DEFAULT '0',
  stage varchar(60) NOT NULL DEFAULT '',
  user_id INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  INDEX expwf_reviewer_inst ON expwf_reviewer  ( instance_id, stage );
CREATE TABLE expwf_hook (
  created INTEGER(11) NOT NULL DEFAULT '0',
  enabled INTEGER(11) NOT NULL DEFAULT '0',
  events longtext,
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  modified INTEGER(11) NOT NULL DEFAULT '0',
  name varchar(255) NOT NULL DEFAULT '',
  payload_tpl longtext,
  secret_ref varchar(60) NOT NULL DEFAULT '',
  url varchar(255) NOT NULL DEFAULT ''
);

CREATE  UNIQUE INDEX expwf_hook_name ON expwf_hook  ( name );
CREATE TABLE expwf_delivery (
  attempt INTEGER(11) NOT NULL DEFAULT '0',
  created INTEGER(11) NOT NULL DEFAULT '0',
  event varchar(100) NOT NULL DEFAULT '',
  hook_id INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  instance_id INTEGER(11) NOT NULL DEFAULT '0',
  job_uuid varchar(36) NOT NULL DEFAULT '',
  outcome varchar(20) NOT NULL DEFAULT 'sent',
  response_excerpt longtext,
  status_code INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  INDEX expwf_delivery_hook ON expwf_delivery  ( hook_id, id );
CREATE  INDEX expwf_delivery_inst ON expwf_delivery  ( instance_id );
CREATE TABLE expwf_outward (
  action_ref varchar(100) NOT NULL DEFAULT '',
  created INTEGER(11) NOT NULL DEFAULT '0',
  detail longtext,
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  instance_id INTEGER(11) NOT NULL DEFAULT '0',
  job_uuid varchar(36) NOT NULL DEFAULT '',
  modified INTEGER(11) NOT NULL DEFAULT '0',
  recipient varchar(255) NOT NULL DEFAULT '',
  recipient_hash varchar(40) NOT NULL DEFAULT '',
  state varchar(10) NOT NULL DEFAULT 'claimed'
);

CREATE  UNIQUE INDEX expwf_outward_once ON expwf_outward  ( instance_id, action_ref, recipient_hash );
CREATE TABLE expwf_mail_link (
  created INTEGER(11) NOT NULL DEFAULT '0',
  entered INTEGER(11) NOT NULL DEFAULT '0',
  history_id INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  instance_id INTEGER(11) NOT NULL DEFAULT '0',
  transition varchar(60) NOT NULL DEFAULT '',
  user_id INTEGER(11) NOT NULL DEFAULT '0'
);

CREATE  INDEX expwf_mail_link_created ON expwf_mail_link  ( created );
CREATE  UNIQUE INDEX expwf_mail_link_once ON expwf_mail_link  ( instance_id, entered, user_id );
CREATE TABLE expwf_callback (
  created INTEGER(11) NOT NULL DEFAULT '0',
  entered INTEGER(11) NOT NULL DEFAULT '0',
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  instance_id INTEGER(11) NOT NULL DEFAULT '0',
  request_id varchar(36) NOT NULL DEFAULT '',
  transition varchar(60) NOT NULL DEFAULT ''
);

CREATE  INDEX expwf_callback_created ON expwf_callback  ( created );
CREATE  UNIQUE INDEX expwf_callback_once ON expwf_callback  ( instance_id, transition, entered );
