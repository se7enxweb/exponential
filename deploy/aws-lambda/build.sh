#!/usr/bin/env bash
# Builds the Lambda image of an Exponential installation (Redmine #16915):
#   1. composer install --no-dev, the AWS SDK trimmed to S3
#   2. exp:build --writable-dir=/tmp/exp (compiled INI files, templates, translations, the seed, var/ as a link)
#   3. design and extension assets uploaded to the assets bucket (ASSETS_BUCKET), if set
#   4. docker build, and with ECR_REPOSITORY a push tagged with the commit
#
#   deploy/aws-lambda/build.sh [--siteaccess-list=site,admin] [--php=84]
#
# Run it in a clean checkout (it changes var/ and vendor/). Needs: php, composer, docker (or podman), aws (for the
# asset upload and the push).
set -euo pipefail

root="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$root"
php_version=84
build_args=()
for arg in "$@"; do
  case "$arg" in
    --php=*) php_version="${arg#--php=}" ;;
    --siteaccess-list=*) build_args+=("$arg") ;;
    *) echo "FAIL unknown option $arg" >&2; exit 2 ;;
  esac
done
engine="${CONTAINER_ENGINE:-docker}"
tag="$(git rev-parse --short=12 HEAD 2>/dev/null || date +%Y%m%d%H%M%S)"

step() { printf '== %s\n' "$*"; }

step "composer install --no-dev"
composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
# keep only the S3 client of the AWS SDK (the SDK's own Composer script): the image stays small
composer config extra.aws/aws-sdk-php --json '["S3"]'
composer config scripts.pre-autoload-dump 'Aws\\Script\\Composer\\Composer::removeUnusedServices'
composer dump-autoload --optimize --no-interaction

step "exp:build --writable-dir=/tmp/exp"
php bin/php/expbuild.php --writable-dir=/tmp/exp "${build_args[@]}" --allow-root-user

if [ -n "${ASSETS_BUCKET:-}" ]; then
  step "upload design and extension assets to s3://$ASSETS_BUCKET"
  aws s3 sync design "s3://$ASSETS_BUCKET/design" --exclude '*' --include '*/images/*' --include '*/stylesheets/*' --include '*/javascript/*' --include '*/fonts/*'
  for ext in extension/*/design; do
    aws s3 sync "$ext" "s3://$ASSETS_BUCKET/$ext" --exclude '*' --include '*/images/*' --include '*/stylesheets/*' --include '*/javascript/*' --include '*/fonts/*'
  done
  aws s3 sync share/icons "s3://$ASSETS_BUCKET/share/icons"
fi

step "$engine build"
"$engine" build -f deploy/aws-lambda/Dockerfile --build-arg PHP_VERSION="$php_version" -t "exponential-lambda:$tag" .

if [ -n "${ECR_REPOSITORY:-}" ]; then
  step "push $ECR_REPOSITORY:$tag"
  "$engine" tag "exponential-lambda:$tag" "$ECR_REPOSITORY:$tag"
  "$engine" push "$ECR_REPOSITORY:$tag"
fi
echo "PASS image exponential-lambda:$tag"
