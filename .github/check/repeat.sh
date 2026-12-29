#!/usr/bin/env bash
# The encryption step again and again; the failures of every round
export PATH="/c/Windows/System32/OpenSSH:$PATH"
bad=0; n=0; end=$((SECONDS + ${LIMIT:-2400}))
while [ $n -lt "${ROUNDS:-50}" ] && [ $SECONDS -lt $end ]; do
  n=$((n + 1)); : > "$RUNNER_TEMP/trace.txt"
  if ! php vendor/bin/phpunit --colors=never --group encryption > "$RUNNER_TEMP/round.txt" 2>&1; then
    bad=$((bad + 1)); echo "[probe] round $n failed"
    grep -aE -A7 '^[0-9]+\) ' "$RUNNER_TEMP/round.txt" | cut -c1-400 | head -40
    grep -n gpg.exe "$RUNNER_TEMP/trace.txt" | head -40
  fi
done
echo "[probe] E $n rounds, $bad failed"
tail -n 3 "$RUNNER_TEMP/round.txt"
