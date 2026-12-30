# Runs a command and prints the exit code as Windows gives it, and the processes that were started
# meanwhile and are still alive (name and id only). Ends with the same exit code as the command.
#
# Git's bash shows 127 for most fault codes of Windows (0xC0000000 and above), so that it cannot be
# seen there how a program ended.
#
# Usage: pwsh -NoProfile -File .github/scripts/run-with-windows-exit-code.ps1 php vendor/bin/phpunit ...

$command, $arguments = $args
$before = @(Get-Process | ForEach-Object { $_.Id })

& $command @arguments
$code = $LASTEXITCODE

Write-Host ('Exit code of {0}: {1} (0x{1:X8})' -f $command, $code)
$left = @(Get-Process | Where-Object { $_.Id -notin $before } | Sort-Object Id)
Write-Host ('Processes started since then and still alive: {0}' -f $left.Count)
$left | ForEach-Object { Write-Host ('  {0} {1}' -f $_.Id, $_.ProcessName) }

# no exit code: the command could not be started
if ($null -eq $code) { exit 1 }
exit $code
