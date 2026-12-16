## 2026-12-16: Uploads go from the browser straight to the bucket of the S3 DFS backend

### Added

- Added: direct uploads (`expDirectUpload`, `file.ini [eZDFSS3Settings] PresignedUploads`, `PresignedUploadTTL`,
  `PresignedUploadMaxSize`): the module view `directupload/presign` (policy `directupload/presign`) gives a presigned
  address and a signed ticket, the script `exp_direct_upload.js` puts the file into the bucket, and `eZHTTPFile` takes
  the ticket as the upload, so the file, image and media datatypes, front-end forms and multipart API uploads work
  unchanged. Abandoned uploads are removed by the cronjob `directuploadcleanup.php`. Off by default.
