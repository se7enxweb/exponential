# api/bulk Specification (delta)

## ADDED Requirements

### Requirement: An import is planned before it writes
`bulk.contentJobs.start` of `contentimport` with `dryRun: true` SHALL parse the data and answer the rows, creates,
updates, columns read and ignored and the first errors, and SHALL write nothing.

#### Scenario: A duplicate remote id
- **WHEN** a dry run reads two rows with the remote id b
- **THEN** the plan imports the first and lists the second as an error, and no object exists afterwards

### Requirement: Rights of the requesting user
An import SHALL be refused unless the requesting user may create objects of the class below the parent (when it
creates any) and edit each object it updates; an export SHALL hold only what the job's owner may read.

#### Scenario: A customer imports folders
- **WHEN** a user without content/create of folder below node 2 plans an import of folders there
- **THEN** the answer is 422 refused

### Requirement: Signed download
`bulk.contentJobs.download` SHALL answer a signed address of a finished export's file to its owner or content/jobs; the
file route SHALL serve the file only for a valid, unexpired signature of that job.

#### Scenario: A tampered address
- **WHEN** a client changes one character of the signature
- **THEN** the answer is 403
