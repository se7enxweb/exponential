---
title: file.ini [eZDFSS3Settings]
audience: developer, admin
category: examples
summary: "The settings of [eZDFSS3Settings] in file.ini: Bucket, Region, Prefix, PublicBaseUrl, MultipartThreshold, PartSize, Profile, AccessKeyIdSecret ..."
keywords: file.ini, eZDFSS3Settings, INI, setting, Bucket, Region, Prefix, PublicBaseUrl, MultipartThreshold, PartSize, Profile, AccessKeyIdSecret, SecretAccessKeySecret, Endpoint, UsePathStyleEndpoint, ConnectTimeout, Timeout, PresignedUploads, PresignedUploadTTL, PresignedUploadMaxSize
type: generated
generated: exp:help:examples
---
# file.ini [eZDFSS3Settings]

The block `[eZDFSS3Settings]` of `settings/file.ini`, with 16 setting(s).

> Optional DB table name caches should be stored to  
> This is useful for staging use cases where the storage entries and DB are shared  
> across different Exponential installations, but the caches should not.  
> MetaDataTableNameCache=  

Never edit `settings/file.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/file.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/file.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/file.ini.append.php` in an extension (read when the extension is active).

## Bucket

> The object store of DFSBackend=expDFSFileHandlerS3Backend (doc/eng-us/features/6.0/dfs-s3-backend.md).  
> Bucket name and region; both required. An S3-compatible store accepts any region (us-east-1).  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Bucket=
*/ ?>
```

## Region

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Region=
*/ ?>
```

## Prefix

> Key prefix, so several installations can share one bucket (e.g. site-a/). Empty: the DFS paths are the keys.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Prefix=
*/ ?>
```

## PublicBaseUrl

> Address files are served from: a CDN (CloudFront with origin access to the bucket) or the bucket's own address.  
> Image and file URLs then point there and never pass through PHP. Empty: URLs stay as with the NFS backend.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
PublicBaseUrl=
*/ ?>
```

## MultipartThreshold

> Files larger than MultipartThreshold MB are uploaded in parts of PartSize MB (at least 5)  

Default: `16`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
MultipartThreshold=16
*/ ?>
```

## PartSize

Default: `16`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
PartSize=16
*/ ?>
```

## Profile

> Credentials. Empty (recommended on AWS): the AWS SDK's default provider chain - environment variables  
> AWS\_ACCESS\_KEY\_ID/AWS\_SECRET\_ACCESS\_KEY/AWS\_SESSION\_TOKEN, web identity, the shared profile, the ECS task role,  
> the EC2 instance profile or the Lambda execution role. Profile names a profile of the shared credentials file.  
> Outside AWS, name two secrets of the kernel's secret store (Setup > Secrets): env:<VARIABLE> for an environment  
> variable or the name of a stored secret. Never write a key itself into an INI file.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Profile=
*/ ?>
```

## AccessKeyIdSecret

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
AccessKeyIdSecret=
*/ ?>
```

## SecretAccessKeySecret

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
SecretAccessKeySecret=
*/ ?>
```

## Endpoint

> S3-compatible store: its address (https://s3.example.com) and, for MinIO and most others, path-style addressing  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Endpoint=
*/ ?>
```

## UsePathStyleEndpoint

Default: `false`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
UsePathStyleEndpoint=false
*/ ?>
```

## ConnectTimeout

> Seconds to wait for a connection; seconds a request may take (0: no limit)  

Default: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
ConnectTimeout=5
*/ ?>
```

## Timeout

Default: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Timeout=0
*/ ?>
```

## PresignedUploads

> enabled: uploads (admin file, image and media fields, front-end forms, the REST and headless APIs) go from the  
> browser straight to the bucket with a presigned address valid for PresignedUploadTTL seconds, up to  
> PresignedUploadMaxSize MB, instead of through PHP (policy directupload/presign; expDirectUpload). Needs the bucket's  
> CORS rule for PUT from the site's address (doc/eng-us/features/6.0/dfs-s3-backend.md).  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
PresignedUploads=disabled
*/ ?>
```

## PresignedUploadTTL

Default: `900`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
PresignedUploadTTL=900
*/ ?>
```

## PresignedUploadMaxSize

Default: `1024`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
PresignedUploadMaxSize=1024
*/ ?>
```

## Related

- [All blocks of file.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/file.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
