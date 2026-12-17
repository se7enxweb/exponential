#!/bin/sh
# Reads the passwords of the local stack from their secret files into the environment variables the settings name
# (EXP_INI__... AccessKeyIdSecret/SecretAccessKeySecret=env:..., PasswordEnvVar), then runs the image's entrypoint.
set -eu
if [ -r /run/secrets/minio_password ]; then
    S3_SECRET_ACCESS_KEY="$(cat /run/secrets/minio_password)"
    export S3_SECRET_ACCESS_KEY
fi
if [ -r /run/secrets/valkey_password ]; then
    VALKEY_PASSWORD="$(cat /run/secrets/valkey_password)"
    export VALKEY_PASSWORD
fi
exec /usr/local/bin/exponential-entrypoint "$@"
