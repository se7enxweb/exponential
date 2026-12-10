-- expworkflow (the Exponential workflow engine): the tables expwf_definition, expwf_binding, expwf_instance, expwf_history, expwf_timer, expwf_vote, expwf_reviewer, expwf_hook, expwf_delivery, expwf_outward, expwf_mail_link, expwf_callback (mysql).
-- Generated from expWorkflowSchema::definition() by expWorkflowCommand::schemaFiles() (install-schema --write-files);
-- ./console ext:expworkflow:install-schema creates the same tables in a running installation.

CREATE TABLE expwf_definition (
  body longtext,
  created int(11) NOT NULL DEFAULT '0',
  creator_id int(11) NOT NULL DEFAULT '0',
  def_version int(11) NOT NULL DEFAULT '0',
  id int(11) NOT NULL AUTO_INCREMENT,
  identifier varchar(60) NOT NULL DEFAULT '',
  modified int(11) NOT NULL DEFAULT '0',
  name varchar(255) NOT NULL DEFAULT '',
  status varchar(16) NOT NULL DEFAULT 'draft',
  PRIMARY KEY ( id ),
  UNIQUE KEY expwf_definition_idver ( identifier, def_version ),
  KEY expwf_definition_idstat ( identifier, status )
) ENGINE=InnoDB;

CREATE TABLE expwf_binding (
  class_identifier varchar(60) NOT NULL DEFAULT '',
  enabled int(11) NOT NULL DEFAULT '1',
  id int(11) NOT NULL AUTO_INCREMENT,
  language_code varchar(20) NOT NULL DEFAULT '',
  operation varchar(20) NOT NULL DEFAULT 'publish',
  priority int(11) NOT NULL DEFAULT '0',
  section_id int(11) NOT NULL DEFAULT '0',
  start_state varchar(100) NOT NULL DEFAULT '',
  subtree_path varchar(255) NOT NULL DEFAULT '',
  wf_identifier varchar(60) NOT NULL DEFAULT '',
  PRIMARY KEY ( id ),
  KEY expwf_binding_class ( class_identifier, enabled )
) ENGINE=InnoDB;

CREATE TABLE expwf_instance (
  collab_id int(11) NOT NULL DEFAULT '0',
  created int(11) NOT NULL DEFAULT '0',
  definition_id int(11) NOT NULL DEFAULT '0',
  drift_state varchar(45) NOT NULL DEFAULT '',
  edit_version int(11) NOT NULL DEFAULT '0',
  entered int(11) NOT NULL DEFAULT '0',
  fire_token varchar(32) NOT NULL DEFAULT '',
  id int(11) NOT NULL AUTO_INCREMENT,
  language_code varchar(20) NOT NULL DEFAULT '',
  modified int(11) NOT NULL DEFAULT '0',
  obj_version int(11) NOT NULL DEFAULT '0',
  object_id int(11) NOT NULL DEFAULT '0',
  operation varchar(20) NOT NULL DEFAULT 'publish',
  operation_args longtext,
  parent_entered int(11) NOT NULL DEFAULT '0',
  parent_id int(11) NOT NULL DEFAULT '0',
  process_id int(11) NOT NULL DEFAULT '0',
  stage varchar(60) NOT NULL DEFAULT '',
  status varchar(16) NOT NULL DEFAULT 'running',
  uuid varchar(36) NOT NULL DEFAULT '',
  votes_reset int(11) NOT NULL DEFAULT '0',
  wait_job varchar(36) NOT NULL DEFAULT '',
  PRIMARY KEY ( id ),
  UNIQUE KEY expwf_instance_uuid ( uuid ),
  KEY expwf_instance_object ( object_id, obj_version, status ),
  KEY expwf_instance_stage ( status, stage ),
  KEY expwf_instance_def ( definition_id ),
  KEY expwf_instance_op ( object_id, operation, status ),
  KEY expwf_instance_parent ( parent_id, parent_entered )
) ENGINE=InnoDB;

CREATE TABLE expwf_history (
  created int(11) NOT NULL DEFAULT '0',
  fired_by varchar(16) NOT NULL DEFAULT '',
  from_stage varchar(60) NOT NULL DEFAULT '',
  id int(11) NOT NULL AUTO_INCREMENT,
  instance_id int(11) NOT NULL DEFAULT '0',
  job_uuid varchar(36) NOT NULL DEFAULT '',
  kind varchar(10) NOT NULL DEFAULT 'fire',
  note longtext,
  to_stage varchar(60) NOT NULL DEFAULT '',
  transition varchar(60) NOT NULL DEFAULT '',
  user_id int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY ( id ),
  KEY expwf_history_inst ( instance_id, id )
) ENGINE=InnoDB;

CREATE TABLE expwf_timer (
  due int(11) NOT NULL DEFAULT '0',
  id int(11) NOT NULL AUTO_INCREMENT,
  instance_id int(11) NOT NULL DEFAULT '0',
  job_uuid varchar(36) NOT NULL DEFAULT '',
  kind varchar(10) NOT NULL DEFAULT 'fire',
  state varchar(16) NOT NULL DEFAULT 'pending',
  transition varchar(60) NOT NULL DEFAULT '',
  PRIMARY KEY ( id ),
  KEY expwf_timer_due ( state, due ),
  KEY expwf_timer_inst ( instance_id )
) ENGINE=InnoDB;

CREATE TABLE expwf_vote (
  created int(11) NOT NULL DEFAULT '0',
  id int(11) NOT NULL AUTO_INCREMENT,
  instance_id int(11) NOT NULL DEFAULT '0',
  note longtext,
  stage varchar(60) NOT NULL DEFAULT '',
  transition varchar(60) NOT NULL DEFAULT '',
  user_id int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY ( id ),
  UNIQUE KEY expwf_vote_once ( instance_id, stage, user_id )
) ENGINE=InnoDB;

CREATE TABLE expwf_reviewer (
  id int(11) NOT NULL AUTO_INCREMENT,
  instance_id int(11) NOT NULL DEFAULT '0',
  stage varchar(60) NOT NULL DEFAULT '',
  user_id int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY ( id ),
  KEY expwf_reviewer_inst ( instance_id, stage )
) ENGINE=InnoDB;

CREATE TABLE expwf_hook (
  created int(11) NOT NULL DEFAULT '0',
  enabled int(11) NOT NULL DEFAULT '0',
  events longtext,
  id int(11) NOT NULL AUTO_INCREMENT,
  modified int(11) NOT NULL DEFAULT '0',
  name varchar(255) NOT NULL DEFAULT '',
  payload_tpl longtext,
  secret_ref varchar(60) NOT NULL DEFAULT '',
  url varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY ( id ),
  UNIQUE KEY expwf_hook_name ( name )
) ENGINE=InnoDB;

CREATE TABLE expwf_delivery (
  attempt int(11) NOT NULL DEFAULT '0',
  created int(11) NOT NULL DEFAULT '0',
  event varchar(100) NOT NULL DEFAULT '',
  hook_id int(11) NOT NULL DEFAULT '0',
  id int(11) NOT NULL AUTO_INCREMENT,
  instance_id int(11) NOT NULL DEFAULT '0',
  job_uuid varchar(36) NOT NULL DEFAULT '',
  outcome varchar(20) NOT NULL DEFAULT 'sent',
  response_excerpt longtext,
  status_code int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY ( id ),
  KEY expwf_delivery_hook ( hook_id, id ),
  KEY expwf_delivery_inst ( instance_id )
) ENGINE=InnoDB;

CREATE TABLE expwf_outward (
  action_ref varchar(100) NOT NULL DEFAULT '',
  created int(11) NOT NULL DEFAULT '0',
  detail longtext,
  id int(11) NOT NULL AUTO_INCREMENT,
  instance_id int(11) NOT NULL DEFAULT '0',
  job_uuid varchar(36) NOT NULL DEFAULT '',
  modified int(11) NOT NULL DEFAULT '0',
  recipient varchar(255) NOT NULL DEFAULT '',
  recipient_hash varchar(40) NOT NULL DEFAULT '',
  state varchar(10) NOT NULL DEFAULT 'claimed',
  PRIMARY KEY ( id ),
  UNIQUE KEY expwf_outward_once ( instance_id, action_ref, recipient_hash )
) ENGINE=InnoDB;

CREATE TABLE expwf_mail_link (
  created int(11) NOT NULL DEFAULT '0',
  entered int(11) NOT NULL DEFAULT '0',
  history_id int(11) NOT NULL DEFAULT '0',
  id int(11) NOT NULL AUTO_INCREMENT,
  instance_id int(11) NOT NULL DEFAULT '0',
  transition varchar(60) NOT NULL DEFAULT '',
  user_id int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY ( id ),
  UNIQUE KEY expwf_mail_link_once ( instance_id, entered, user_id ),
  KEY expwf_mail_link_created ( created )
) ENGINE=InnoDB;

CREATE TABLE expwf_callback (
  created int(11) NOT NULL DEFAULT '0',
  entered int(11) NOT NULL DEFAULT '0',
  id int(11) NOT NULL AUTO_INCREMENT,
  instance_id int(11) NOT NULL DEFAULT '0',
  request_id varchar(36) NOT NULL DEFAULT '',
  transition varchar(60) NOT NULL DEFAULT '',
  PRIMARY KEY ( id ),
  UNIQUE KEY expwf_callback_once ( instance_id, transition, entered ),
  KEY expwf_callback_created ( created )
) ENGINE=InnoDB;

