#!/bin/sh
# Starts Valkey with an ACL user "exponential" whose password is the secret file, and no default user.
set -eu
password="$(cat /run/secrets/valkey_password)"
exec valkey-server --maxmemory 256mb --maxmemory-policy volatile-lru \
    --user default off \
    --user exponential on ">$password" '~*' '&*' '+@all'
