# Spec Delta

## Purpose

A documented, reproducible deployment runs an Exponential installation on AWS Lambda without servers to maintain,
scaling to zero when idle.

## ADDED Requirements

### Requirement: Deploy from the repository
The reference deployment SHALL deploy an installation into an empty AWS account and region with one build and one
deploy command, given a domain, a certificate and the database credentials as parameters.

#### Scenario: First deployment
- **WHEN** the build and deploy commands run with the documented parameters
- **THEN** the site answers under its domain, the admin login works, and the outputs name the function, bucket, cache and database endpoints

### Requirement: Request routing
Requests for design and extension assets and for stored files SHALL be answered from S3 through the CDN without
invoking PHP; all other requests SHALL go to the web function.

#### Scenario: Image request
- **WHEN** a browser requests an image alias of a stored image
- **THEN** the CDN serves it from S3 and the web function is not invoked

#### Scenario: Page request
- **WHEN** a browser requests a content page
- **THEN** the web function renders it

### Requirement: Scheduled cronjobs
Each configured cronjob part SHALL run on its own schedule through the console function, using single runs with
the shared lock and a time budget below the function's time limit.

#### Scenario: Remaining work
- **WHEN** a part exits with "work remains"
- **THEN** the next scheduled run continues it, and the run log shows both runs

### Requirement: Sessions
User sessions SHALL survive across function instances, stored in the database by default or in Valkey when
configured.

#### Scenario: Login on one instance, next request on another
- **WHEN** an editor logs in and the next request is served by a different instance
- **THEN** the editor is still logged in

### Requirement: Documented limits
The documentation SHALL state the limits of the reference deployment with numbers: request and response size,
function time limit, upload size, cold start time measured on the reference site, and the search engine used.

#### Scenario: Upload above the limit
- **WHEN** an editor uploads a file larger than the request limit
- **THEN** the upload fails with a message that names the limit, and the documentation explains the limit

### Requirement: Rollback
A deployment SHALL be revertible to the previous image with one command, without data loss.

#### Scenario: Faulty release
- **WHEN** a release is rolled back
- **THEN** the previous image serves requests, and files, caches and database stay as they are

### Requirement: Logs and metrics
Log lines of the web and console functions SHALL arrive in the platform's log service as one entry per line in JSON,
with the request id, and the documentation SHALL name the metrics to watch (errors, duration, throttles, database
connections, cache memory).

#### Scenario: Error in a request
- **WHEN** a page request logs an error
- **THEN** the log service shows one JSON entry with level, message, siteaccess and the platform's request id
