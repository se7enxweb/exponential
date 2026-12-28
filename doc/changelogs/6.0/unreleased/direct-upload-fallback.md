## 2026-12-28: A form with a file is sent although the address for direct uploads is refused

### Added

- Added: A file field with `data-exp-direct-upload="off"` is left alone by `exp_direct_upload.js`, for datatypes that have an
  upload of their own.

### Fixed

- Fixed: With direct uploads to the bucket off, the script `exp_direct_upload.js` still asked `directupload/presign` before
  it sent a form with a file, and only the answer 404 let the form go. A guard in front of the site that did not know the
  address answered 405, the script showed an error, and no file could be uploaded in any form. Now the form is sent the
  usual way whenever no presigned upload comes back: 403, 404, 405, an answer that is no JSON, or none at all. Only the
  kernel's own refusal of the file (`"refused": true`) and a bucket that does not take the file stop the form.

### Updated

- Updated: While direct uploads are off, pages that load their scripts through the packer (`ezscript_load`) leave
  `exp_direct_upload.js` out, so no needless request is sent.
