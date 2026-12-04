# Proposal

Feature set S6 of the headless program (after `add-api-search`). Meant for upstream (se7enxweb/exponential).

## Why

Front ends build responsive images from the GraphQL `Image` value alias by alias, with no srcset, no focal point and
no view of the aliases a site has. The on-demand aliases, focal points and WebP/AVIF negotiation of 6.0.15 are not
visible to a headless client at all, and file metadata (size, pages, EXIF) needs a download.

## What Changes

- The set `media` (`expApiMediaOperations`), reads:
  - `media.aliases`: the alias catalogue (largest box from the geometry filters, filters), the generation mode and the
    formats negotiated.
  - `media.image`: an image field with its original and variations (the addresses the site links, signed on demand),
    a `srcset` with width descriptors, focal point, crop, alternative text, negotiated formats.
  - `media.metadata`: image, file or media field: name, type, size, dimensions, PDF pages, a fixed EXIF subset that
    never holds a position, serial number or owner.
- All public; a field is answered only for readable content of a class the contract shows, and not for hidden fields.

## Capabilities

### New Capabilities
- `api/media`: images and files for front ends on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini` (`ProviderList[]`), EN and DE documentation, tests. Off by
default. Writes (focal point, signed uploads) follow in a later change.
