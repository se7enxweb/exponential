# Spec Delta

## Purpose

An Exponential installation can run with its code directory mounted read-only and a single writable directory,
starting quickly from caches prepared at build time.

## ADDED Requirements

### Requirement: Single writable root
When a writable root is configured, the installation SHALL write files at runtime only below that root, and SHALL
never write to the code directory.

#### Scenario: Read-only container
- **WHEN** the installation runs with its code directory mounted read-only and the writable root set to an empty temporary directory
- **THEN** the front page, a content page, the admin login and an image upload succeed, and no write to the code directory is attempted

#### Scenario: Writable root missing
- **WHEN** the configured writable root does not exist and cannot be created
- **THEN** the request fails with an error that names the path, before any content is processed

### Requirement: Without a writable root nothing changes
Without the setting, the installation SHALL write where it writes today.

#### Scenario: Existing installation
- **WHEN** an installation updates and does not configure a writable root
- **THEN** caches, logs and storage stay in their current directories

### Requirement: Build command
The installation SHALL provide a command that prepares it for read-only use: it generates the autoload arrays, the
compiled INI files and the compiled templates of every siteaccess into a seed directory, and stores the packed
JavaScript and CSS on the file storage; it reports what it generated and fails on any error.

#### Scenario: Build for all siteaccesses
- **WHEN** the build command runs on a checkout with three siteaccesses
- **THEN** the seed directory contains compiled INI files and compiled templates for all three, and the command exits with status 0

#### Scenario: Template with a syntax error
- **WHEN** a template cannot be compiled
- **THEN** the command names the template and the error and exits with a non-zero status

### Requirement: Seed caches are used while valid
At runtime the installation SHALL use a compiled template or INI file from the seed directory when it is valid
under the same rules as a compiled file in the cache, and SHALL compile into the writable root otherwise.

#### Scenario: Cold start
- **WHEN** a new instance with an empty writable root serves its first page
- **THEN** no template and no INI file is compiled

#### Scenario: Template cache cleared after the build
- **WHEN** an administrator clears the template cache after the build
- **THEN** templates are compiled again into the writable root, and the seed copies are no longer used

### Requirement: Read-only check
The installation SHALL provide a check that lists every configured path the kernel writes to and reports each one
that is not below the writable root.

#### Scenario: Log directory outside
- **WHEN** the log directory is configured as an absolute path outside the writable root
- **THEN** the check reports the setting, its value, and exits with a non-zero status

### Requirement: Functions that write code or settings
In read-only mode, admin functions that would write into the code directory SHALL say that they are unavailable and
SHALL not try to write.

#### Scenario: Extension activation in Setup
- **WHEN** an administrator opens the extension activation in Setup on a read-only installation
- **THEN** the page says that settings cannot be changed in read-only mode and offers no save button
