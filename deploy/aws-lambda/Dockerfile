# Exponential on AWS Lambda: one container image for the web function (PHP-FPM) and the console function (cronjob
# parts and CLI commands), on Bref's runtime. Build it with build.sh, which prepares the code first (composer, the
# AWS SDK trimmed to S3, exp:build with the writable directory /tmp/exp). Redmine #16915.
#
#   docker build -f deploy/aws-lambda/Dockerfile --build-arg PHP_VERSION=84 -t exponential-lambda .
#
# PHP_VERSION: the Bref image line (84 = PHP 8.4). Bref's extra extension layers add redis/igbinary (Valkey) and
# imagick; gd and pdo_mysql/pdo_pgsql are in the base image.
ARG PHP_VERSION=84
ARG BREF_VERSION=2

FROM bref/extra-redis-php-${PHP_VERSION}:1 AS redis
FROM bref/extra-imagick-php-${PHP_VERSION}:1 AS imagick
FROM bref/php-${PHP_VERSION}-fpm:${BREF_VERSION}

COPY --from=redis /opt /opt
COPY --from=imagick /opt /opt

# PHP settings for Lambda: logs to stderr, sessions, upload size, OPcache for a read-only tree
COPY deploy/aws-lambda/php/conf.d/ /var/task/php/conf.d/

# The prepared code: read-only at runtime; var/ is a link to /tmp/exp/var (exp:build --writable-dir=/tmp/exp)
COPY --chown=root:root . /var/task

ENV EXP_WRITABLE_DIR=/tmp/exp \
    EXP_LOG_OUTPUT=stderr \
    EXP_LOG_FORMAT=json

# The web function: PHP-FPM on index.php. The console function overrides the command with
# "runcronjobs.php" or "bin/php/<script>.php" (template.yaml) and the handler with Bref's console runtime.
CMD ["index.php"]
