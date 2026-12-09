# Spec Delta

## Purpose

A clustered Exponential installation can keep its stored files (images, binary files, caches) in an Amazon S3
bucket instead of a mounted network file system, with the same behaviour for editors and visitors.

## ADDED Requirements

### Requirement: Files round-trip through the bucket
The cluster SHALL store every file it writes in the configured bucket and SHALL return the same bytes when the file
is read back by any node or instance of the installation.

#### Scenario: Upload on one instance, read on another
- **WHEN** an editor uploads an image on one instance and a visitor requests it through a second instance with an empty local disk
- **THEN** the second instance delivers the identical file

#### Scenario: Binary-safe content
- **WHEN** a file with arbitrary bytes (including zero bytes and invalid UTF-8) is written and read back
- **THEN** the content and the reported size are unchanged

### Requirement: Behaviour matches the network file system backend
The object storage backend SHALL pass the same parity checks as the existing DFS backends: copy, rename, delete
(single and list), existence, size, contents, listing and partial reads give the same results.

#### Scenario: Parity suite
- **WHEN** the DFS backend parity checks run against the object storage backend
- **THEN** every check passes that passes for the network file system backend

### Requirement: Large files
The backend SHALL store files larger than the configured part size by uploading them in parts, and SHALL not hold a
whole file in memory while uploading or downloading it.

#### Scenario: Upload above the part size
- **WHEN** a 200 MB file is stored with a part size of 16 MB
- **THEN** it is stored in parts, can be read back identically, and the process memory stays below the part size plus a fixed overhead

### Requirement: Partial reads
A read with a start offset and a length SHALL transfer only the requested byte range from the bucket.

#### Scenario: Range request for a video
- **WHEN** a client requests bytes 1000 to 1999 of a stored video
- **THEN** exactly those 1000 bytes are delivered and only that range is fetched from the bucket

### Requirement: Rename survives an interrupted process
A rename SHALL leave the file readable under at least one of the two names when the process stops at any point,
and SHALL leave it only under the new name once it has completed.

#### Scenario: Process stops after the copy
- **WHEN** a rename is interrupted after the file was written under the new name and before the old one was removed
- **THEN** the file is readable under the new name, and the orphan report of the configuration check lists the old name

### Requirement: Orphan report
The configuration check SHALL be able to list objects in the bucket that the cluster metadata does not know, and
SHALL delete them only when explicitly asked to.

#### Scenario: Report only
- **WHEN** the check runs with the orphan option
- **THEN** it lists every object under the installation's prefix that has no metadata entry, and deletes nothing

#### Scenario: Delete orphans
- **WHEN** the check runs with the orphan option and the delete confirmation
- **THEN** it deletes exactly the listed objects and reports their number

### Requirement: Credentials without secrets in configuration
The backend SHALL obtain credentials from the environment it runs in (environment variables, execution role,
instance profile or a named profile) when no key is configured, and SHALL never write credentials to a log.

#### Scenario: Lambda execution role
- **WHEN** the installation runs on AWS Lambda with an execution role that may access the bucket and no keys in the configuration
- **THEN** reads and writes succeed with the role's temporary credentials, including after they rotate

#### Scenario: Access denied
- **WHEN** the role lacks permission for the bucket
- **THEN** the operation fails, the log names the bucket, the operation and the error code, and contains no credential

### Requirement: Public URLs
When a public base URL is configured, the URLs the installation generates for stored files SHALL point at that base
URL followed by the file's path; without it they SHALL stay as today.

#### Scenario: CDN in front of the bucket
- **WHEN** the public base URL is `https://cdn.example.com` and a page shows the image `var/site/storage/images/a/b.png`
- **THEN** the image URL in the page is `https://cdn.example.com/var/site/storage/images/a/b.png`

#### Scenario: No public base URL
- **WHEN** no public base URL is configured
- **THEN** file URLs are generated exactly as with the network file system backend

### Requirement: Configuration check
The installation SHALL provide a command that checks the object storage configuration and the bucket access (write,
read, list, delete of a test object) and reports each problem in plain words, without changing any stored file.

#### Scenario: Bucket missing
- **WHEN** the command runs with a bucket name that does not exist
- **THEN** it reports that the bucket does not exist, names the region, and exits with a non-zero status

#### Scenario: Everything in order
- **WHEN** the command runs with a correct configuration
- **THEN** it reports each check as passed, removes its test object, and exits with status 0

### Requirement: Migration of existing storage
The installation SHALL provide a command that copies all files the cluster metadata lists from the current file
storage into the bucket, can be resumed, and reports files it could not copy.

#### Scenario: Resume after an interruption
- **WHEN** the copy is stopped half way and started again
- **THEN** files already in the bucket with the same size are skipped and the rest is copied

#### Scenario: Dry run
- **WHEN** the command runs with the dry-run option
- **THEN** it lists what it would copy and writes nothing

### Requirement: Clear failure without the SDK
When the backend is configured but the AWS SDK is not installed, the installation SHALL fail at the first storage
access with a message that names the missing Composer package.

#### Scenario: SDK not installed
- **WHEN** the object storage backend is configured and `aws/aws-sdk-php` is not installed
- **THEN** the error message names the package and the Composer command to install it
