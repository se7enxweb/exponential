# Proposal

Set 6 (media), last part: signed uploads into a draft field, after `add-api-media-focal`. Meant for upstream.

## Why

A headless editor could write text fields of a draft but had no way to put a file into an image, file or media field
without a GraphQL multipart request carrying its key. Browsers and edge functions want to send a file straight to an
address that expires, without the key, and attach it only after the server checked it.

## What Changes

- `media.upload.sign`: a signed PUT address for one file field of a draft of the requester, with the size it takes
  (at most graphql.ini `MaxUploadSize`); it lives `rest.ini [MediaApiSettings] UploadLinkTTL` seconds.
- `PUT /api/content/v1/media/uploads/{uploadId}/file?expires=&signature=`: the file as the body, no key (the signature is
  the permission); it waits in a quarantine directory (`var/<site>/api/uploads`, denied to the web server) after
  `MaxUploadSize` and `UploadCheckList[]` (the virus scanner, the type filter of the GraphQL uploads).
- `media.upload.status` and `media.upload.commit`: the requester's upload, and writing a received file into the draft's
  field (as the GraphQL API writes an upload, `eZContentObjectAttribute::fromString()`); the draft is not published.
- The field privacy rule applies: a field the contract hides cannot be uploaded into.

## Capabilities

### Modified Capabilities
- `api/media`

## Impact

Kernel: `kernel/classes/api/expapimediauploads.php` (new), `kernel/classes/api/sets/expapimediaoperations.php`,
`kernel/classes/api/rest/expapioperationrestcontroller.php`, `settings/rest.ini`, EN and DE documentation, tests. Off
by default (the set media is off until a siteaccess switches it on).
