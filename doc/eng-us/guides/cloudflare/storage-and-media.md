---
title: Cloudflare R2, Images and Stream with Exponential
audience: admin, hosting, developer
summary: Stored files, images and video with Cloudflare - R2 as the bucket of the kernel's S3 DFS backend (endpoint, region, path style, credentials from the secret store, a custom domain as PublicBaseUrl, direct uploads with the bucket's CORS rule, the cluster gateway), Polish and image transformations next to Exponential's image aliases, and Cloudflare Stream for video, which is not built in.
keywords: Cloudflare, R2, S3, S3-compatible, DFS, eZDFSFileHandler, expDFSFileHandlerS3Backend, eZDFSS3Settings, Endpoint, r2.cloudflarestorage.com, Region=auto, UsePathStyleEndpoint, AccessKeyIdSecret, SecretAccessKeySecret, PublicBaseUrl, custom domain, PresignedUploads, CORS, exp:cluster:s3:check, exp:cluster:s3:migrate, index_cluster.php, CLUSTER_S3_ENDPOINT, image alias, image.ini, Polish, WebP, AVIF, image transformations, cdn-cgi/image, Cloudflare Images, Stream, video, ezmedia
type: guide
---
# Storage and media

[Cloudflare guide](README.md) · Previous: [Security](security.md) · Next: [Headless and edge](headless-and-edge.md)

## Contents

1. [R2 as the S3 DFS backend](#r2-as-the-s3-dfs-backend)
2. [Serving the files from R2](#serving-the-files-from-r2)
3. [Direct uploads to R2](#direct-uploads-to-r2)
4. [Moving an existing installation to R2](#moving-an-existing-installation-to-r2)
5. [Images: aliases, Polish and transformations](#images-aliases-polish-and-transformations)
6. [Video and Cloudflare Stream](#video-and-cloudflare-stream)

## R2 as the S3 DFS backend

The kernel stores files in any bucket that speaks the S3 API through its S3 DFS backend
([Files in Amazon S3: the S3 DFS backend](../../features/6.0/dfs-s3-backend.md)). R2 speaks that API, so it can hold
`var/<site>/storage/` (images, uploaded files) and, if you like, the public cache files. The kernel's tests run the
backend against MinIO; R2 is not part of that test run, so check your setup with `exp:cluster:s3:check` before you
switch, as for every S3-compatible store.

Requirements: the DFS cluster (`file.ini [ClusteringSettings] FileHandler=eZDFSFileHandler`) with one of its
metadata databases, and the AWS SDK for PHP (`composer require aws/aws-sdk-php`).

1. In Cloudflare, create an R2 bucket (private) and an **R2 API token** with "Object Read & Write" on that bucket only.
   It gives an access key id and a secret access key.
2. Put the two secrets where the kernel's secret store finds them, for example as environment variables of PHP-FPM
   or Velocity (`R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`).
3. Configure the backend:

```ini
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DFSBackend=expDFSFileHandlerS3Backend

[eZDFSS3Settings]
Bucket=my-exponential-files
# R2 takes any region; "auto" is what Cloudflare documents
Region=auto
# the account's S3 endpoint, from the R2 overview page
Endpoint=https://<account-id>.r2.cloudflarestorage.com
UsePathStyleEndpoint=true
AccessKeyIdSecret=env:R2_ACCESS_KEY_ID
SecretAccessKeySecret=env:R2_SECRET_ACCESS_KEY
# optional: several installations in one bucket
Prefix=site-a/
# the custom domain of the bucket, see below
PublicBaseUrl=https://files.example.com
```

4. Check it, then clear all caches:

```bash
./console exp:cluster:s3:check --siteaccess=<siteaccess>
```

The account id is part of the endpoint and is not a secret, but keep it out of public repositories anyway; the
settings file belongs in `settings/override/`, which is not published.

## Serving the files from R2

**With a custom domain** (recommended): connect a host of your zone (`files.example.com`) to the bucket in the R2
settings and set it as `PublicBaseUrl`. Every image and file URL the installation generates then points there, the
files never pass through PHP, and Cloudflare's cache sits in front of the bucket.

- Make public only what is public. A custom domain serves every object of the bucket; add a WAF custom rule on
  `files.example.com` that blocks every path outside `var/*/storage/` (and the public cache paths if packed scripts
  and stylesheets are in the bucket). Private files such as `var/*/cache/` must not be reachable.
- Do not use the bucket's `r2.dev` development address for a live site.
- Files behind a read permission (downloads through `content/download`) still go through PHP; signed download URLs for
  private files are not generated.

**Without a custom domain**, the cluster gateway (`index_cluster.php`) streams the files from R2. In
`config.cluster.php`:

```php
define( 'CLUSTER_S3_BUCKET', 'my-exponential-files' );
define( 'CLUSTER_S3_REGION', 'auto' );
define( 'CLUSTER_S3_PREFIX', 'site-a/' );                                // optional
define( 'CLUSTER_S3_ENDPOINT', 'https://<account-id>.r2.cloudflarestorage.com' );
define( 'CLUSTER_S3_PATH_STYLE', true );
```

The gateway takes credentials from the provider chain only (environment variables), so set `AWS_ACCESS_KEY_ID` and
`AWS_SECRET_ACCESS_KEY` for it.

## Direct uploads to R2

With `PresignedUploads=enabled`, a file chosen in a form goes from the browser straight to the bucket and the request
to the site carries only a signed ticket ([Direct uploads](../../features/6.0/dfs-s3-backend.md#direct-uploads-to-the-bucket)).
R2 accepts these signed `PUT` requests. Add a CORS policy to the bucket (R2 > bucket > Settings > CORS Policy) that
allows `PUT` from the site's address:

```json
[{ "AllowedOrigins": ["https://www.example.com"], "AllowedMethods": ["PUT"], "AllowedHeaders": ["Content-Type"], "MaxAgeSeconds": 3600 }]
```

## Moving an existing installation to R2

The steps are those of any S3 store: configure `[eZDFSS3Settings]` with `DFSBackend` unchanged, copy the files with
`./console exp:cluster:s3:migrate` (files already in the bucket with the same size are skipped, so it can run again),
then set `DFSBackend=expDFSFileHandlerS3Backend` and `PublicBaseUrl` and clear all caches. To go back, set the old
`DFSBackend` again; the migration only reads the old share.

## Images: aliases, Polish and transformations

Exponential makes its own image variations: **image aliases** (`image.ini`), each a size, a crop or a filter chain,
stored next to the original and named in templates (`{attribute_view_gui attribute=$node.data_map.image image_class='large'}`).
They stay the source of truth: an editor's crop, focal point and the alias's filters only exist there.

What Cloudflare adds on top:

| Cloudflare | With Exponential | Changes needed |
|---|---|---|
| **Polish** | recompresses the aliases at the edge and can serve WebP to browsers that accept it | none; switch it on for the zone (paid plans) |
| **Image transformations** (`/cdn-cgi/image/<options>/<image URL>`) | resizes an alias further on the fly, for `srcset` widths or device pixel ratios | your templates build such URLs; there is no operator for it in the kernel |
| **Cloudflare Images** (stored images with variants) | a separate image store | not integrated: Exponential's image datatype stores files in its own storage (or R2) |
| **Rocket Loader** | changes how pages load scripts | test with the administration excluded; the administration's scripts expect to load as written |

A transformation needs a source URL Cloudflare can fetch: an alias URL on the site's host or on the R2 custom domain.
Keep the alias as the starting point, so the crop the editor chose survives.

## Video and Cloudflare Stream

Exponential stores video as a file (the `ezmedia` and `ezbinaryfile` datatypes) and serves it with range requests
(from R2 through the gateway, or as a static file). That suits short clips.

**Cloudflare Stream is not built in**: there is no Stream datatype and no upload to Stream from the administration.
To use it:

1. Upload the video to Stream (dashboard, API or a direct creator upload from your own form).
2. Store the Stream video id in a text line attribute of your video class.
3. Render the player in the class's view template with Stream's `<iframe>` or `<stream>` element and that id.

The video is then encoded, streamed with adaptive bitrates and counted by Stream; Exponential keeps the metadata, the
permissions of the page and its place in the tree.

## Related pages

- [Files in Amazon S3: the S3 DFS backend](../../features/6.0/dfs-s3-backend.md)
- [Clustering and shared storage (hosting)](../../help/hosting/operations/clustering-and-shared-storage.md)
- [Running serverless](../serverless/README.md)
- [Caching pages at the edge](edge-caching-without-varnish.md#static-files-images-and-packed-scripts)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
