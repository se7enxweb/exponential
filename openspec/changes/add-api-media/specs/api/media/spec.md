# api/media Specification

## Purpose

Lets front ends build responsive images and file links through the API contract.

## Requirements

### Requirement: Only readable, shown fields
`media.image` and `media.metadata` SHALL answer a field only when the requester may read the content, the contract
shows its class and the field is not hidden, and SHALL answer 404 otherwise.

#### Scenario: A user account's image to an anonymous request
- **WHEN** an anonymous request asks for an image field of a user object
- **THEN** the answer is 404

### Requirement: A srcset of the variations
`media.image` SHALL answer a `srcset` with one address per width, narrowest first, leaving out variations without a
width.

#### Scenario: Two aliases of the same width
- **WHEN** two aliases have the width 100
- **THEN** the srcset names width 100 once

### Requirement: No position in EXIF
`media.metadata` SHALL give only the EXIF tags Make, Model, LensModel, DateTimeOriginal, ExposureTime, FNumber,
ISOSpeedRatings, FocalLength, Orientation and Software.

#### Scenario: A photo with GPS data
- **WHEN** the image holds GPSLatitude and BodySerialNumber
- **THEN** neither is in the answer
