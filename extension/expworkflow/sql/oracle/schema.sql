-- expworkflow (the Exponential workflow engine): the tables expwf_definition, expwf_binding, expwf_instance, expwf_history, expwf_timer, expwf_vote, expwf_reviewer, expwf_hook, expwf_delivery, expwf_outward, expwf_mail_link, expwf_callback (oracle).
-- Generated from expWorkflowSchema::definition() by expWorkflowCommand::schemaFiles() (install-schema --write-files);
-- ./console ext:expworkflow:install-schema creates the same tables in a running installation.

BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_definition';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_definition (
  body CLOB,
  created INTEGER DEFAULT 0 NOT NULL,
  creator_id INTEGER DEFAULT 0 NOT NULL,
  def_version INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  identifier VARCHAR2(60),
  modified INTEGER DEFAULT 0 NOT NULL,
  name VARCHAR2(255),
  status VARCHAR2(16) DEFAULT 'draft',
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_definition_id_tr
BEFORE INSERT ON expwf_definition FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_definition.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expwf_definition_idstat ON expwf_definition ( identifier, status );
CREATE UNIQUE INDEX expwf_definition_idver ON expwf_definition ( identifier, def_version );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_binding';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_binding (
  class_identifier VARCHAR2(60),
  enabled INTEGER DEFAULT 1 NOT NULL,
  id INTEGER NOT NULL,
  language_code VARCHAR2(20),
  operation VARCHAR2(20) DEFAULT 'publish',
  priority INTEGER DEFAULT 0 NOT NULL,
  section_id INTEGER DEFAULT 0 NOT NULL,
  start_state VARCHAR2(100),
  subtree_path VARCHAR2(255),
  wf_identifier VARCHAR2(60),
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_binding_id_tr
BEFORE INSERT ON expwf_binding FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_binding.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expwf_binding_class ON expwf_binding ( class_identifier, enabled );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_instance';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_instance (
  collab_id INTEGER DEFAULT 0 NOT NULL,
  created INTEGER DEFAULT 0 NOT NULL,
  definition_id INTEGER DEFAULT 0 NOT NULL,
  drift_state VARCHAR2(45),
  edit_version INTEGER DEFAULT 0 NOT NULL,
  entered INTEGER DEFAULT 0 NOT NULL,
  fire_token VARCHAR2(32),
  id INTEGER NOT NULL,
  language_code VARCHAR2(20),
  modified INTEGER DEFAULT 0 NOT NULL,
  obj_version INTEGER DEFAULT 0 NOT NULL,
  object_id INTEGER DEFAULT 0 NOT NULL,
  operation VARCHAR2(20) DEFAULT 'publish',
  operation_args CLOB,
  parent_entered INTEGER DEFAULT 0 NOT NULL,
  parent_id INTEGER DEFAULT 0 NOT NULL,
  process_id INTEGER DEFAULT 0 NOT NULL,
  stage VARCHAR2(60),
  status VARCHAR2(16) DEFAULT 'running',
  uuid VARCHAR2(36),
  votes_reset INTEGER DEFAULT 0 NOT NULL,
  wait_job VARCHAR2(36),
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_instance_id_tr
BEFORE INSERT ON expwf_instance FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_instance.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expwf_instance_def ON expwf_instance ( definition_id );
CREATE INDEX expwf_instance_object ON expwf_instance ( object_id, obj_version, status );
CREATE INDEX expwf_instance_op ON expwf_instance ( object_id, operation, status );
CREATE INDEX expwf_instance_parent ON expwf_instance ( parent_id, parent_entered );
CREATE INDEX expwf_instance_stage ON expwf_instance ( status, stage );
CREATE UNIQUE INDEX expwf_instance_uuid ON expwf_instance ( uuid );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_history';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_history (
  created INTEGER DEFAULT 0 NOT NULL,
  fired_by VARCHAR2(16),
  from_stage VARCHAR2(60),
  id INTEGER NOT NULL,
  instance_id INTEGER DEFAULT 0 NOT NULL,
  job_uuid VARCHAR2(36),
  kind VARCHAR2(10) DEFAULT 'fire',
  note CLOB,
  to_stage VARCHAR2(60),
  transition VARCHAR2(60),
  user_id INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_history_id_tr
BEFORE INSERT ON expwf_history FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_history.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expwf_history_inst ON expwf_history ( instance_id, id );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_timer';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_timer (
  due INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  instance_id INTEGER DEFAULT 0 NOT NULL,
  job_uuid VARCHAR2(36),
  kind VARCHAR2(10) DEFAULT 'fire',
  state VARCHAR2(16) DEFAULT 'pending',
  transition VARCHAR2(60),
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_timer_id_tr
BEFORE INSERT ON expwf_timer FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_timer.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expwf_timer_due ON expwf_timer ( state, due );
CREATE INDEX expwf_timer_inst ON expwf_timer ( instance_id );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_vote';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_vote (
  created INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  instance_id INTEGER DEFAULT 0 NOT NULL,
  note CLOB,
  stage VARCHAR2(60),
  transition VARCHAR2(60),
  user_id INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_vote_id_tr
BEFORE INSERT ON expwf_vote FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_vote.nextval INTO :new.id FROM dual;
END;
/

CREATE UNIQUE INDEX expwf_vote_once ON expwf_vote ( instance_id, stage, user_id );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_reviewer';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_reviewer (
  id INTEGER NOT NULL,
  instance_id INTEGER DEFAULT 0 NOT NULL,
  stage VARCHAR2(60),
  user_id INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_reviewer_id_tr
BEFORE INSERT ON expwf_reviewer FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_reviewer.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expwf_reviewer_inst ON expwf_reviewer ( instance_id, stage );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_hook';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_hook (
  created INTEGER DEFAULT 0 NOT NULL,
  enabled INTEGER DEFAULT 0 NOT NULL,
  events CLOB,
  id INTEGER NOT NULL,
  modified INTEGER DEFAULT 0 NOT NULL,
  name VARCHAR2(255),
  payload_tpl CLOB,
  secret_ref VARCHAR2(60),
  url VARCHAR2(255),
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_hook_id_tr
BEFORE INSERT ON expwf_hook FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_hook.nextval INTO :new.id FROM dual;
END;
/

CREATE UNIQUE INDEX expwf_hook_name ON expwf_hook ( name );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_delivery';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_delivery (
  attempt INTEGER DEFAULT 0 NOT NULL,
  created INTEGER DEFAULT 0 NOT NULL,
  event VARCHAR2(100),
  hook_id INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  instance_id INTEGER DEFAULT 0 NOT NULL,
  job_uuid VARCHAR2(36),
  outcome VARCHAR2(20) DEFAULT 'sent',
  response_excerpt CLOB,
  status_code INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_delivery_id_tr
BEFORE INSERT ON expwf_delivery FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_delivery.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expwf_delivery_hook ON expwf_delivery ( hook_id, id );
CREATE INDEX expwf_delivery_inst ON expwf_delivery ( instance_id );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_outward';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_outward (
  action_ref VARCHAR2(100),
  created INTEGER DEFAULT 0 NOT NULL,
  detail CLOB,
  id INTEGER NOT NULL,
  instance_id INTEGER DEFAULT 0 NOT NULL,
  job_uuid VARCHAR2(36),
  modified INTEGER DEFAULT 0 NOT NULL,
  recipient VARCHAR2(255),
  recipient_hash VARCHAR2(40),
  state VARCHAR2(10) DEFAULT 'claimed',
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_outward_id_tr
BEFORE INSERT ON expwf_outward FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_outward.nextval INTO :new.id FROM dual;
END;
/

CREATE UNIQUE INDEX expwf_outward_once ON expwf_outward ( instance_id, action_ref, recipient_hash );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_mail_link';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_mail_link (
  created INTEGER DEFAULT 0 NOT NULL,
  entered INTEGER DEFAULT 0 NOT NULL,
  history_id INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  instance_id INTEGER DEFAULT 0 NOT NULL,
  transition VARCHAR2(60),
  user_id INTEGER DEFAULT 0 NOT NULL,
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_mail_link_id_tr
BEFORE INSERT ON expwf_mail_link FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_mail_link.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expwf_mail_link_created ON expwf_mail_link ( created );
CREATE UNIQUE INDEX expwf_mail_link_once ON expwf_mail_link ( instance_id, entered, user_id );
BEGIN
  EXECUTE IMMEDIATE 'CREATE SEQUENCE se_expwf_callback';
EXCEPTION WHEN OTHERS THEN
  IF SQLCODE != -955 THEN RAISE; END IF;
END;
/
CREATE TABLE expwf_callback (
  created INTEGER DEFAULT 0 NOT NULL,
  entered INTEGER DEFAULT 0 NOT NULL,
  id INTEGER NOT NULL,
  instance_id INTEGER DEFAULT 0 NOT NULL,
  request_id VARCHAR2(36),
  transition VARCHAR2(60),
  PRIMARY KEY ( id )
);

CREATE OR REPLACE TRIGGER expwf_callback_id_tr
BEFORE INSERT ON expwf_callback FOR EACH ROW WHEN (new.id IS NULL)
BEGIN
  SELECT se_expwf_callback.nextval INTO :new.id FROM dual;
END;
/

CREATE INDEX expwf_callback_created ON expwf_callback ( created );
CREATE UNIQUE INDEX expwf_callback_once ON expwf_callback ( instance_id, transition, entered );
