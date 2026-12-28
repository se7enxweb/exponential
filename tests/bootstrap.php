<?php
/**
 * PHPUnit 10 bootstrap for Exponential / eZ Publish Legacy 6.0.x.
 *
 * Loaded via the bootstrap="" attribute in phpunit.xml before any test file
 * is parsed.  Provides:
 *
 *  1. A PHP-namespace-to-underscore compat shim so the legacy toolkit classes
 *     (written for PHPUnit 3.7) can still extend PHPUnit_TextUI_Command,
 *     PHPUnit_Framework_TestRunner, etc. without a full rewrite.
 *
 *  2. require_once of every toolkit class so ezpTestCase, ezpDatabaseTestCase,
 *     ezpTestRunner and friends are autoloaded for every test file.
 *
 * IMPORTANT: Do NOT bootstrap the full eZ Publish kernel here.  Tests that
 * need it use ezpTestSuite / ezpDatabaseTestCase which do so via eZScript.
 *
 * @license For full copyright and license information view LICENSE file.
 * @package tests
 */

// ── 1. Composer autoloader ────────────────────────────────────────────────────
require_once __DIR__ . '/../vendor/autoload.php';

// The test array var/autoload/ezp_tests.php (ezpgenerateautoloads.php -s), which the site itself does not load
if ( class_exists( 'ezpAutoloader', false ) && method_exists( 'ezpAutoloader', 'enableTests' ) )
{
    ezpAutoloader::enableTests();
}

// PHPUnit 11 isolated-process child processes use the PHPUNIT_COMPOSER_INSTALL
// constant to locate vendor/autoload.php.  When tests are run via
// tests/runtests.php (rather than vendor/bin/phpunit), the constant is never
// defined, so child processes receive an empty autoload path and cannot load
// any PHPUnit classes — including PHPUnit\TextUI\Configuration\Registry.
// Define it here so SeparateProcessTestRunner injects the correct path.
if ( !defined( 'PHPUNIT_COMPOSER_INSTALL' ) )
{
    define( 'PHPUNIT_COMPOSER_INSTALL', __DIR__ . '/../vendor/autoload.php' );
}

// ── 1b. PHPUnit isolated-process children: locate tests/xdebug.ini
//
// PHPUnit 13 child processes re-read php.ini and scan directories.  Instead of
// hardcoding the repository path in phpunit.xml, derive the existing system scan
// dir from php_ini_scanned_files() and append the tests directory (__DIR__).
// This is a no-op if PHP_INI_SCAN_DIR is already set.
if ( !getenv( 'PHP_INI_SCAN_DIR' ) )
{
    $scanDir = null;
    $scannedFiles = php_ini_scanned_files();
    if ( is_string( $scannedFiles ) && $scannedFiles !== '' )
    {
        $firstFile = trim( current( explode( ',', $scannedFiles ) ) );
        if ( $firstFile !== '' )
        {
            $scanDir = dirname( $firstFile );
        }
    }
    if ( $scanDir !== null )
    {
        putenv( 'PHP_INI_SCAN_DIR=' . $scanDir . PATH_SEPARATOR . __DIR__ );
    }
}

// ── 2. PHPUnit 3.7 → 10 compatibility shims ──────────────────────────────────
// These lightweight shim classes let the legacy toolkit load without a full
// rewrite.  They expose the $arguments / $longOptions array API that
// ezpTestRunner's constructor fills in, and delegate the actual test run to
// PHPUnit\TextUI\Application.

// PHPUnit_Framework_TestSuite — composition shim.
//
// PHPUnit 10 made TestSuite::__construct() "final private", so no subclass
// can define a constructor.  The legacy toolkit classes (ezpTestSuite,
// ezpTestRegressionSuite) extend this class and override __construct().
// We therefore cannot alias __construct directly to PHPUnit\Framework\TestSuite.
// Instead we provide a standalone shim class that:
//  - Has an overridable constructor (not final)
//  - Wraps a real PHPUnit\Framework\TestSuite via composition
//  - Implements PHPUnit\Framework\Test so PHPUnit can run it
//  - Delegates addTest / tests / run / count / getName to the inner suite
//
// Toolkit files KEEP their "extends PHPUnit_Framework_TestSuite" declarations.
// PHPUnit_Framework_TestCase — simple alias to the modern namespace.
// Required by ezpTestCase (extends PHPUnit_Framework_TestCase).
if ( !class_exists( 'PHPUnit_Framework_TestCase', false ) )
{
    class_alias( \PHPUnit\Framework\TestCase::class, 'PHPUnit_Framework_TestCase' );
}

if ( !class_exists( 'PHPUnit_Runner_Version', false ) )
{
    class PHPUnit_Runner_Version
    {
        public static function id(): string
        {
            return \PHPUnit\Runner\Version::id();
        }
    }
}

if ( !function_exists( 'expTestBarePhpCommand' ) )
{
    /**
     * The command of a PHP process without php.ini (-n), for tests that need one: PHP_BINARY and -n. Before
     * PHP 8.0 json may be a shared extension (php-json on RHEL and Plesk builds) that -n leaves out, so it is
     * loaded again there.
     *
     * @return string[]
     */
    function expTestBarePhpCommand()
    {
        $command = array( PHP_BINARY, '-n' );
        if ( PHP_VERSION_ID < 80000 && extension_loaded( 'json' ) && ini_get( 'extension_dir' ) !== false
             && is_file( rtrim( ini_get( 'extension_dir' ), '/' ) . '/json.so' ) )
        {
            $command = array_merge( $command, array( '-d', 'extension_dir=' . ini_get( 'extension_dir' ), '-d', 'extension=json' ) );
        }
        return $command;
    }
}

// PHPUnit 9.6 (the PHPUnit that runs on PHP 7.4 and 8.0) still has a constructible TestSuite with
// run( TestResult ): the old name is an alias there. The wrapper below is for PHPUnit 10 and later.
if ( !class_exists( 'PHPUnit_Framework_TestSuite', false ) && version_compare( \PHPUnit\Runner\Version::id(), '10', '<' ) )
{
    class_alias( \PHPUnit\Framework\TestSuite::class, 'PHPUnit_Framework_TestSuite' );
}

if ( !class_exists( 'PHPUnit_Framework_TestSuite', false ) )
{
    class PHPUnit_Framework_TestSuite
        implements PHPUnit\Framework\Test, PHPUnit\Framework\SelfDescribing, Countable, IteratorAggregate
    {
        protected PHPUnit\Framework\TestSuite $inner;

        public function __construct( $theClass = '', string $name = '' )
        {
            if ( is_object( $theClass ) && $theClass instanceof ReflectionClass )
            {
                $suiteName = $name !== '' ? $name : $theClass->getName();
                $this->inner = PHPUnit\Framework\TestSuite::fromClassReflector( $theClass );
            }
            elseif ( is_string( $theClass ) && $theClass !== '' )
            {
                $suiteName = $name !== '' ? $name : $theClass;
                $this->inner = PHPUnit\Framework\TestSuite::empty( $suiteName );
            }
            else
            {
                $suiteName = $name;
                $this->inner = PHPUnit\Framework\TestSuite::empty( $suiteName );
            }
        }

        /** @var string Override name set via setName() */
        protected string $shimName = '';

        public function setName( string $name ): void
        {
            $this->shimName = $name;
        }

        public function addTest( PHPUnit\Framework\Test $test, array $groups = [] ): void
        {
            $this->inner->addTest( $test, $groups );
        }

        public function addTestFile( string $filename ): void
        {
            $this->inner->addTestFile( $filename );
        }

        public function tests(): array { return $this->inner->tests(); }
        public function count(): int   { return $this->inner->count(); }
        public function getName(): string { return $this->shimName !== '' ? $this->shimName : $this->inner->name(); }
        public function toString(): string { return $this->getName(); }
        public function run(): void    { $this->inner->run(); }
        public function getIterator(): Iterator { return $this->inner->getIterator(); }
    }
}

if ( !class_exists( 'PHPUnit_TextUI_Command', false ) )
{
    /**
     * Shim for PHPUnit_TextUI_Command (removed in PHPUnit 9).
     * Preserves the $arguments/$longOptions API used by ezpTestRunner.
     * Delegates test execution to PHPUnit\TextUI\Application (PHPUnit 10).
     */
    class PHPUnit_TextUI_Command
    {
        /** @var array<string,mixed> */
        public array $arguments = [];

        /** @var array<string,string> long-option → handler method name */
        public array $longOptions = [];

        /** Parse custom long-opts then hand off to PHPUnit\TextUI\Application. */
        public function run( array $argv, bool $exit = true ): int
        {
            $filtered = [ $argv[0] ?? 'phpunit' ];
            $index = 1;
            $argc = count( $argv );
            while ( $index < $argc )
            {
                $arg = $argv[$index];
                foreach ( $this->longOptions as $opt => $handler )
                {
                    $key = rtrim( $opt, '=' );
                    if ( str_ends_with( $opt, '=' ) && str_starts_with( $arg, "--{$key}=" ) )
                    {
                        $value = substr( $arg, strlen( "--{$key}=" ) );
                        if ( method_exists( $this, $handler ) )
                            $this->$handler( $value );
                        $index++;
                        continue 2;
                    }
                    if ( str_ends_with( $opt, '=' ) && $arg === "--{$key}" && ( $index + 1 ) < $argc )
                    {
                        $value = $argv[$index + 1];
                        if ( method_exists( $this, $handler ) )
                            $this->$handler( $value );
                        $index += 2;
                        continue 2;
                    }
                    if ( !str_ends_with( $opt, '=' ) && $arg === "--{$key}" )
                    {
                        if ( method_exists( $this, $handler ) )
                            $this->$handler();
                        $index++;
                        continue 2;
                    }
                }
                $filtered[] = $arg;
                $index++;
            }

            // The exit code of the run (failures, errors) is the caller's result: runtests.php
            // exits with it, so a failing database test fails the job that runs it
            $app = new PHPUnit\TextUI\Application();
            $exitCode = $app->run( $filtered );
            if ( $exit )
            {
                exit( $exitCode );
            }
            return $exitCode;
        }
    }
}

if ( !class_exists( 'PHPUnit_TextUI_TestRunner', false ) )
{
    /**
     * Shim for PHPUnit_TextUI_TestRunner (removed in PHPUnit 9).
     * Provides the exit-code constants and showError() used by ezpTestRunner.
     */
    class PHPUnit_TextUI_TestRunner
    {
        const SUCCESS_EXIT = 0;
        const FAILURE_EXIT = 1;
        const EXCEPTION_EXIT = 2;

        public static function showError( string $message ): void
        {
            fwrite( STDERR, $message . PHP_EOL );
        }
    }
}

// PHPUnit_Framework_ExpectationFailedException → still exists in PHPUnit 13 under new namespace.
if ( !class_exists( 'PHPUnit_Framework_ExpectationFailedException', false ) )
{
    class_alias( \PHPUnit\Framework\ExpectationFailedException::class, 'PHPUnit_Framework_ExpectationFailedException' );
}

// PHPUnit_Framework_Warning — removed in PHPUnit 10.
// Old toolkit code does: $this->addTest( new PHPUnit_Framework_Warning("message") )
// We extend TestCase WITHOUT overriding __construct() so PHPUnit
// instantiates it with the message as the test name; it surfaces as a test
// error ("Method not found") when actually run, which is acceptable warning
// behaviour for modern PHPUnit.
if ( !class_exists( 'PHPUnit_Framework_Warning', false ) )
{
    class PHPUnit_Framework_Warning extends PHPUnit\Framework\TestCase
    {
        // Inherits final TestCase::__construct(string $name) — no override needed.
        // The warning message is passed as $name; if run it will report
        // "method not found" which surfaces the warning to the developer.
    }
}

if ( !class_exists( 'PHP_CodeCoverage_Filter', false ) )
{
    /** Minimal shim — code coverage filter API changed; stub prevents fatal. */
    class PHP_CodeCoverage_Filter
    {
        public function addFilesToWhitelist( array $files ): void {}
    }
}

// ── 3. Test toolkit classes (order matters) ───────────────────────────────────
$toolkit = __DIR__ . '/toolkit/';

$toolkitFiles = [
    'ezptestcase.php',
    'ezptestsuite.php',
    'ezptestregressionsuite.php',
    'ezpdsn.php',
    'ezpdatabasetestcase.php',
    'ezptestrunner.php',
    // the PHPUnit extension of phpunit.xml that releases a test class's static properties after the class
    'exptestreleaseclassstatics.php',
];

foreach ( $toolkitFiles as $file )
{
    $path = $toolkit . $file;
    if ( file_exists( $path ) )
        require_once $path;
}

// Additional toolkit helpers loaded if present
$optional = [
    'ezpinihelper.php',
    'ezpextensionhelper.php',
    'ezpdatabasehelper.php',
    'ezptestdatabasehelper.php',
    'ezpregressiontest.php',
    'ezpdatabaseregressiontest.php',
    'ezpdatabasesuite.php',
    'ezpthrowawaydatabase.php',
    'ezpliveinstallation.php',
    'ezploopbackserver.php',
    'exptestchildenvironment.php',
];
foreach ( $optional as $file )
{
    $path = $toolkit . $file;
    if ( file_exists( $path ) )
        require_once $path;
}

// eZUpdateDebugSettings is referenced by eZSiteAccess::change, which is used
// by the eZSys tests.  The global functions file is lightweight and does not
// bootstrap the full kernel.
if ( file_exists( __DIR__ . '/../kernel/private/classes/global_functions.php' ) )
{
    require_once __DIR__ . '/../kernel/private/classes/global_functions.php';
}

// ── 3b. No database server the run does not name ─────────────────────────────
// Without --dsn or the EXP_TEST_DB_* variables, the kernel's default connection (MySQL on localhost) is refused.
require_once __DIR__ . '/toolkit/exptestdatabaseguard.php';
expTestDatabaseGuard::apply();

// ── 4. The audit trail of the test run ───────────────────────────────────────
// Tests that change content, run a content job or sign in a user write audit records. They go into a directory
// of this run under var/tmp, removed when the run ends, never into the site's live, hash-chained audit files
// (var/<site>/log/audit). A test that sets its own directory (expAuditConfig::setOverride(), the audit
// fixtures) still uses that one.
if ( class_exists( 'expAuditConfig' ) && method_exists( 'expAuditConfig', 'setTestLogDir' ) )
{
    $expTestAuditDir = dirname( __DIR__ ) . '/var/tmp/phpunit-audit/run-' . date( 'Ymd-His' ) . '-' . getmypid();
    if ( !is_dir( $expTestAuditDir ) )
        @mkdir( $expTestAuditDir, 0750, true );
    expAuditConfig::setTestLogDir( $expTestAuditDir );
    $expTestAuditPid = getmypid();
    $expTestAuditRemove = function () use ( $expTestAuditDir, $expTestAuditPid ) {
        // only the process that made it: a forked child (the content job tests) ends before the run does
        if ( getmypid() !== $expTestAuditPid || !is_dir( $expTestAuditDir ) )
            return;
        $items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $expTestAuditDir, FilesystemIterator::SKIP_DOTS ),
                                                RecursiveIteratorIterator::CHILD_FIRST );
        foreach ( $items as $item )
            $item->isDir() && !$item->isLink() ? @rmdir( $item->getPathname() ) : @unlink( $item->getPathname() );
        @rmdir( $expTestAuditDir );
    };
    // registered from a shutdown function, so it runs after the audit's own, which writes the last records
    register_shutdown_function( function () use ( $expTestAuditRemove ) {
        register_shutdown_function( $expTestAuditRemove );
    } );
    unset( $expTestAuditRemove );
    unset( $expTestAuditDir, $expTestAuditPid );
}
