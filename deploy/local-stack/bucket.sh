#!/bin/sh
# Waits for MinIO and creates the bucket "exponential" once.
set -eu
password="$(cat /run/secrets/minio_password)"
i=0
until mc alias set local http://minio:9000 exponential "$password" >/dev/null 2>&1; do
    i=$((i + 1))
    [ "$i" -lt 60 ] || { echo "MinIO does not answer" >&2; exit 1; }
    sleep 2
done
mc mb --ignore-existing local/exponential
