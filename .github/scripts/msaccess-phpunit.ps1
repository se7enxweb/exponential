# Runs one PHPUnit command of the MS Access job (phpunit.yml, msaccess-windows) under cdb, the Windows debugger, so
# that a crash can be told apart from a test failure, and runs it again, at most three times in all, only when the
# crash is the known one in Microsoft's Access Database Engine described below. Every other crash, a failed test and
# an error fail the step as before.
#
# The known crash (tracked in .github/workflows/phpunit.yml next to the job): the Access Database Engine 2016
# redistributable loads Office's shared libraries into php.exe, and their own background thread asks
# nexus.officeapps.live.com and officeclient.microsoft.com (Office telemetry and configuration) for data over
# WinHTTP. On windows-2025 (Windows Server 2025, build 26100) that thread ends now and then (12 of 550 runs of the
# live test file) in an access violation, always with the same stack and no PHP or ODBC frame on it:
#
#   WINHTTP!HANDLE_OBJECT::IsValid+0xc
#   WINHTTP!WinHttpEtwSetActivityIdFromHandle+0x68
#   WINHTTP!WinHttpReceiveResponse+0x5c
#   mso20win32client!Ordinal882+0x232b
#   ...  mso20win32client / mso30win32client  ...
#   KERNEL32!BaseThreadInitThunk
#
# php.exe then exits with 0xC0000005 (139 in bash) in the middle of a test or after the last one. It has not been
# seen on windows-2022 with the same installer. Measured on the CI branch before this script: neither the Office privacy
# and telemetry policies in HKCU and HKLM (7 crashes in 400 runs), nor the non-policy telemetry keys (2 in 200), nor
# a firewall rule blocking php.exe (2 in 200), nor those two host names sent to 0.0.0.0 (4 in 200), nor a connection
# that keeps the engine loaded for the whole process (23 in 400) made it go away. The bug is in Microsoft's engine;
# the 2010 engine, which has no such thread, is no longer downloadable.
#
# Under cdb the crash did not happen at all in 420 runs of the live test file (it did with full page heap on, 3 in
# 100), so the debugger alone makes it rarer; the check below is there for the time it still comes.
#
# A run that crashed this way after PHPUnit wrote its JUnit report with every test passed counts as passed; one that
# crashed before is run again on fresh copies of the Access files (a test killed half way leaves its tables behind).
#
# Usage: pwsh .github/scripts/msaccess-phpunit.ps1 <phpunit arguments>

$ErrorActionPreference = 'Stop'
$phpunitArgs = @($args)
$php = (Get-Command php).Source
$cdb = 'C:\Program Files (x86)\Windows Kits\10\Debuggers\x64\cdb.exe'
$junit = Join-Path $env:RUNNER_TEMP 'msaccess-phpunit-junit.xml'
$attempts = 3

if (-not (Test-Path $cdb)) {
    Write-Output "::warning::cdb.exe not found: running PHPUnit without the crash check"
    & $php vendor/bin/phpunit @phpunitArgs
    exit $LASTEXITCODE
}

# fresh copies of the Access files for every attempt
$accessFiles = @($env:EXP_TEST_MSACCESS_FILE, $env:EXP_TEST_MSACCESS_KERNEL_FILE) | Where-Object { $_ -and (Test-Path $_) }
foreach ($file in $accessFiles) {
    if (-not (Test-Path "$file.pristine")) { Copy-Item $file "$file.pristine" }
}

# the debugger's own lines, left out of the log (its module loads can share a line with PHPUnit's progress)
$noise = '^\s*$|^(Microsoft \(R\) Windows Debugger|Copyright \(c\) Microsoft|CommandLine:|Symbol search path|Executable search path|NatVis script|>{5}|Response +Time|Deferred +srv|\+-{20}|\|.*\|$|\(\w+\.\w+\): (C\+\+ EH exception|Unknown exception))|^\s+(ExtensionRepository|UseExperimentalFeature|AllowNuget|NonInteractiveNuget|AllowParallelInitialization|EnableRedirectTo|-- Configuring|----> Repository)'

function Get-JUnitProblems([string]$path) {
    if (-not (Test-Path $path)) { return $null }
    [xml]$report = Get-Content -Raw $path
    $suite = @($report.testsuites.testsuite)[0]
    if ($null -eq $suite) { return 0 }
    return [int]$suite.failures + [int]$suite.errors
}

for ($attempt = 1; $attempt -le $attempts; $attempt++) {
    foreach ($file in $accessFiles) { Copy-Item "$file.pristine" $file -Force }
    Remove-Item $junit -ErrorAction SilentlyContinue

    # -g/-G: no stop at the start or the end; the commands run only when the process breaks (a crash)
    $out = & $cdb -g -G -c '.echo EXP-ACCESS-CRASH; .ecxr; kn 40; q' $php vendor/bin/phpunit --log-junit $junit @phpunitArgs 2>&1
    $text = $out -join "`n"
    $crashed = $text -match 'EXP-ACCESS-CRASH'
    $out | ForEach-Object { "$_" -replace 'ModLoad: .*$', '' } | Where-Object { $_ -notmatch $noise }
    $problems = Get-JUnitProblems $junit

    if (-not $crashed) {
        if ($null -eq $problems) { Write-Output "::error::PHPUnit wrote no JUnit report"; exit 1 }
        if ($problems -gt 0) { exit 1 }
        exit 0
    }

    $known = ($text -match 'mso20win32client!') -and ($text -match 'WINHTTP!WinHttpReceiveResponse') -and ($text -match 'c0000005|Access violation')
    if (-not $known) {
        Write-Output "::error::php.exe crashed, and not in the Access Database Engine's Office network thread (stack above)"
        exit 1
    }
    if ($null -ne $problems -and $problems -eq 0) {
        Write-Output "::warning::The Access Database Engine's Office network thread crashed php.exe after PHPUnit reported every test passed (known engine bug on windows-2025, see .github/scripts/msaccess-phpunit.ps1): counted as passed"
        exit 0
    }
    if ($null -ne $problems -and $problems -gt 0) { exit 1 }
    Write-Output "::warning::The Access Database Engine's Office network thread crashed php.exe during the tests (attempt $attempt of $attempts, known engine bug on windows-2025, see .github/scripts/msaccess-phpunit.ps1)"
}
Write-Output "::error::php.exe crashed in the Access Database Engine's Office network thread $attempts times in a row"
exit 1
