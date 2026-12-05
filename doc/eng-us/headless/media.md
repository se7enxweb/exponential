# Media

**What this is.** The feature set `media` ([Feature sets](feature-sets.md)) gives front ends what responsive images
and file links need, through the API contract: the image alias catalogue of the site, an image field with every
variation, a ready `srcset`, the focal point and crop rectangle editors set, and the metadata of image and file fields.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `media.aliases` | `GET /api/content/v1/media/aliases` | `mediaAliases` | the aliases (`image.ini [AliasSettings] AliasList[]`) with their largest box and filters, the generation mode, the formats negotiated |
| `media.image` | `GET /api/content/v1/media/images/{contentId}/{attribute}[?aliases=small,large&language=]` | `mediaImage` | original, variations (url, width, height, type), `srcset`, `focalPoint`, `crop`, `alternativeText`, `formats` |
| `media.metadata` | `GET /api/content/v1/media/files/{contentId}/{attribute}` | `mediaMetadata` | image, file or media field: file name, type, size, dimensions, PDF pages, EXIF without position |

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=media
```

## A responsive image

```bash
curl -s 'https://www.example.com/api/content/v1/media/images/99/image?aliases=small,medium,large'
```

```json
{"contentId":99,"attribute":"image","alternativeText":"",
 "original":{"alias":"original","url":"https://www.example.com/var/site/storage/images/.../mornings.jpg","width":1920,"height":1440,"mimeType":"image/jpeg"},
 "variations":[{"alias":"small","url":"https://www.example.com/site/content/image/eyJh.../mornings_small.jpg","width":100,"height":75,"mimeType":"image/jpeg"}],
 "srcset":"https://www.example.com/site/content/image/eyJh.../mornings_small.jpg 100w, ... 1066w",
 "focalPoint":null,"crop":null,"formats":["webp","avif"]}
```

```html
<img src="{{ variations[0].url }}" srcset="{{ srcset }}" sizes="(min-width: 60em) 50vw, 100vw" alt="{{ alternativeText }}"
     style="object-position: {{ focalPoint.x * 100 }}% {{ focalPoint.y * 100 }}%">
```

- **Addresses** are the ones the site links itself. With `AliasGeneration=on-demand` a variation not made yet has a
  signed address (`content/image/<token>/...`) that makes it on the first request and redirects to the file; once made,
  the address is the file's.
- **WebP and AVIF** are negotiated on the same address by the browser's `Accept` header (`[AliasSettings]
  Negotiate=enabled`): `formats` lists what this server can write, and a `<picture>` per format is not needed.
- `srcset` has one address per width, narrowest first; a variation without a width (SVG) is left out of it.
- `focalPoint` and `crop` are fractions of the original (0 to 1, from the top left), as editors set them in the
  administration; use them for `object-position` or your own crops. Null when none is set.
- An unknown alias answers 400 `bad_request`.

## File metadata

```json
{"contentId":99,"attribute":"image","datatype":"ezimage","fileName":"b6a0b1fd.jpg","mimeType":"image/jpeg",
 "size":455692,"width":1920,"height":1440,"pageCount":null,"exif":[{"tag":"Model","value":"EOS R5"}]}
```

`exif` is a fixed subset (Make, Model, LensModel, DateTimeOriginal, ExposureTime, FNumber, ISOSpeedRatings,
FocalLength, Orientation, Software): **never a GPS position, a serial number or an owner name**. `pageCount` is given
for PDF files (`ezbinaryfile`).

## Permissions

All three are public operations, but a field is answered only when the requester may read the content
(`content/read`), the contract shows its class (never a user account to a public request) and the field is not hidden
(`graphql.ini HiddenFieldList[]`, `HiddenDatatypeList[]`); otherwise 404.

## Errors

| HTTP | `code` | When |
|---|---|---|
| 400 | `bad_request` | an unknown alias; a field of another datatype |
| 404 | `not_found` | no such content for the requester, no such field, or the set is off |

## Next in this set

Writes follow in a later change: setting the focal point and crop (`content/edit`, on a draft), and signed uploads
(`media.upload.sign`, a quarantined upload checked by `UploadCheckList[]`, `media.upload.commit` into a draft field).

## Tests

`tests/tests/kernel/classes/api/expApiMediaOperationsTest.php`: descriptors, the alias catalogue from the geometry
filters, srcset, the EXIF subset without position, PDF pages, answers fitting their schemas.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [Datatypes in GraphQL](datatypes.md): the `Image` value of content queries
