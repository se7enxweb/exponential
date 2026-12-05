# api/media Specification (delta)

## ADDED Requirements

### Requirement: An upload goes into a draft of the requester only
`media.upload.sign` and `media.upload.commit` SHALL accept only a draft the requester created and may edit in the
language, and only a file field the contract shows.

#### Scenario: The published version
- **WHEN** a client signs an upload for the published version
- **THEN** the answer is 409 not_a_draft and nothing is signed

#### Scenario: A hidden field
- **WHEN** the field is in graphql.ini HiddenFieldList[] or of a hidden datatype
- **THEN** the answer is 404 as for a field that is not there

### Requirement: The signed address is the permission, once
The PUT address SHALL work without a key, only with a valid signature bound to the upload and its expiry, for one
file of at most the size it was signed for.

#### Scenario: A wrong signature
- **WHEN** the signature or the expiry is changed
- **THEN** the answer is 403 and nothing is kept

#### Scenario: Sent twice or too large
- **WHEN** a second file is sent, or more bytes than signed
- **THEN** the answer is 409 conflict or 413 too_large

### Requirement: Nothing reaches the content before the checks and the commit
The file SHALL wait outside the storage, pass MaxUploadSize and UploadCheckList[], and be written into the field only
by media.upload.commit; a refused file SHALL be removed.

#### Scenario: A check refuses
- **WHEN** a check of UploadCheckList[] gives a reason
- **THEN** the PUT answers 422 refused with the reason, the file is removed, and commit answers 409 not_received
