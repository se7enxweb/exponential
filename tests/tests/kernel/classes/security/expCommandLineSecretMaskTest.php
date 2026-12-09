<?php
/**
 * A command line never reaches a log with a password in it. exp:install, the kickstarter and other commands take
 * --password and the like on their command line, and eZLog's line prefix names the command line of a command line
 * script in every log the kernel writes. No database.
 *
 *  CM-01 - --opt=value: the values of --password, --pass, --db-password, --admin-password, --token, --secret,
 *          --api-key, --dsn and -p are masked
 *  CM-02 - --opt value: the argument after such an option is masked, also for -p; a following long option is not
 *  CM-03 - -pVALUE (the mysql form) is masked
 *  CM-04 - Other options, the script and plain arguments stay as they were; addresses with user:password@ and
 *          password=... pairs inside any argument are masked; after -- only those inline secrets are masked
 *  CM-05 - eZLog::requestContext() of a command line script masks them (every log line prefix: error.log,
 *          site-spec.log, the debug output ...)
 *  CM-06 - The audit log's cli.command masks both forms
 *  CM-07 - The setup log masks both forms and several option names
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCommandLineSecretMaskTest extends PHPUnit\Framework\TestCase
{
    /** @var array */
    private $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
    }

    /** The secret options, without dashes */
    public static function secretOptions()
    {
        return array( array( 'password' ), array( 'pass' ), array( 'db-password' ), array( 'admin-password' ),
                      array( 'db-pass' ), array( 'pw' ), array( 'token' ), array( 'secret' ), array( 'client-secret' ),
                      array( 'api-key' ), array( 'apikey' ), array( 'license-key' ), array( 'dsn' ), array( 'DbPassword' ) );
    }

    /** CM-01 */
    #[\PHPUnit\Framework\Attributes\DataProvider('secretOptions')]
    public function testEqualsFormIsMasked( $name )
    {
        $out = expSecretRule::maskArgv( array( 'bin/console', 'exp:install', '--' . $name . '=S3cr3t-Value', '--siteaccess=site' ) );
        $this->assertSame( array( 'bin/console', 'exp:install', '--' . $name . '=***', '--siteaccess=site' ), $out );
    }

    /** CM-02 */
    #[\PHPUnit\Framework\Attributes\DataProvider('secretOptions')]
    public function testSpaceFormIsMasked( $name )
    {
        $out = expSecretRule::maskArgv( array( 'bin/console', 'exp:install', '--' . $name, 'S3cr3t-Value', 'site' ) );
        $this->assertSame( array( 'bin/console', 'exp:install', '--' . $name, '***', 'site' ), $out );
    }

    /** CM-01, CM-02, CM-03 */
    public function testShortPasswordOption()
    {
        $this->assertSame( array( 'x.php', '-p', '***', '-u', 'root' ), expSecretRule::maskArgv( array( 'x.php', '-p', 'S3cr3t', '-u', 'root' ) ) );
        $this->assertSame( array( 'x.php', '-p=***' ), expSecretRule::maskArgv( array( 'x.php', '-p=S3cr3t' ) ) );
        $this->assertSame( array( 'x.php', '-p***', '-uroot' ), expSecretRule::maskArgv( array( 'x.php', '-pS3cr3t', '-uroot' ) ) );
    }

    /** CM-02 */
    public function testOptionWithoutValueDoesNotHideTheNextOption()
    {
        $out = expSecretRule::maskArgv( array( 'x.php', '--generate-password', '--force', '--password', '--odd' ) );
        $this->assertSame( array( 'x.php', '--generate-password', '--force', '--password', '--odd' ), $out );
    }

    /** CM-04 */
    public function testEverythingElseStays()
    {
        $argv = array( 'bin/php/ezcache.php', '--clear-all', '--allow-root-user', '-s', 'site', '--sort-by=name', 'node', '42' );
        $this->assertSame( $argv, expSecretRule::maskArgv( $argv ) );
        $this->assertSame( array( 'x.php', '--db=mysql://u:***@db/x', 'password=***', '--', '--password', 'pgsql://:***@h' ),
                           expSecretRule::maskArgv( array( 'x.php', '--db=mysql://u:pw1@db/x', 'password=pw2', '--', '--password', 'pgsql://:pw3@h' ) ) );
        $this->assertSame( array( 'x.php', '--password=[secret]' ), expSecretRule::maskArgv( array( 'x.php', '--password=a b' ), '[secret]' ) );
    }

    /** CM-05 */
    public function testLogLinePrefixMasksTheCommandLine()
    {
        unset( $_SERVER['REQUEST_URI'], $_SERVER['HTTP_HOST'], $_SERVER['SERVER_NAME'] );
        $_SERVER['argv'] = array( 'bin/console', 'exp:install', '--admin-password=S3cr3t1', '--db-password', 'S3cr3t2',
                                  '--token=S3cr3t3', '-p', 'S3cr3t4', '--api-key', 'S3cr3t5', '--name=demo' );
        $line = eZLog::requestContext();
        $this->assertStringNotContainsString( 'S3cr3t', $line );
        $this->assertSame( 'bin/console exp:install --admin-password=*** --db-password *** --token=*** -p *** --api-key *** --name=demo', $line );
        $this->assertSame( 'x.php --pass ***', eZLog::commandLine( array( 'x.php', '--pass', 'S3cr3t' ) ) );
    }

    /** CM-06 */
    public function testAuditCommandLine()
    {
        $_SERVER['argv'] = array( 'bin/console', 'exp:install', '--password', 'S3cr3t1', '--secret=S3cr3t2', '--siteaccess=site' );
        $method = new ReflectionMethod( 'expAudit', 'commandLine' );
        if ( PHP_VERSION_ID < 80100 )
            $method->setAccessible( true );
        $this->assertSame( 'bin/console exp:install --password [secret] --secret=[secret] --siteaccess=site', $method->invoke( null ) );
    }

    /** CM-07 */
    public function testSetupLogMask()
    {
        $method = new ReflectionMethod( 'expSetupLog', 'mask' );
        if ( PHP_VERSION_ID < 80100 )
            $method->setAccessible( true );
        $text = 'bin/console exp:install --password S3cr3t1 --db-password=S3cr3t2 --admin-password S3cr3t3 --token S3cr3t4 '
              . '--api-key=S3cr3t5 --pass S3cr3t6 -p S3cr3t7 --name=demo --bypass-check';
        $masked = $method->invoke( null, $text );
        $this->assertStringNotContainsString( 'S3cr3t', $masked );
        $this->assertStringContainsString( '--name=demo --bypass-check', $masked );
    }
}
