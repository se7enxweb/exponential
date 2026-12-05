# api/export Specification

## Purpose

Gives content as PDF through the API contract, drawn by the kernel's PDF export, as a job with a signed download.

## Requirements

### Requirement: The site's PDF
`export.pdf` SHALL draw the PDF with the templates of the kernel's PDF export, as the user who asked for it.

#### Scenario: A tree with a front page
- **WHEN** a user with content/pdf starts a PDF of node 2 with its folder and article children and a title
- **THEN** the job ends done and its download is a PDF whose sha256 matches the one answered

### Requirement: Signed download
The file SHALL be served without signing in only for a valid, unexpired signature.

#### Scenario: A tampered address
- **WHEN** a client changes the signature of a download address
- **THEN** the answer is 403

### Requirement: Permission
The set SHALL need content/pdf (with its limitations for the node) and a signed-in user.

#### Scenario: An anonymous request
- **WHEN** an anonymous client posts to /api/content/v1/export/pdf
- **THEN** the answer is 401
