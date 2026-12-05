# api/media Specification (delta)

## ADDED Requirements

### Requirement: The focal point in a draft only
`media.focalPoint.set` SHALL change only a draft of the requester and never the published version.

#### Scenario: The published version
- **WHEN** a client sets the focal point of the published version
- **THEN** the answer is 409 not_a_draft and the published image is unchanged
