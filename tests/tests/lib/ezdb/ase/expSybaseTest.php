<?php
/**
 * The Sybase profile of the SAP ASE driver (expSybaseDialect: Sybase ASE 15.0 and 15.5), without a server.
 *
 *  SY-01 - Upsert without MERGE: IF EXISTS ... UPDATE ... ELSE INSERT, insert only as IF NOT EXISTS
 *  SY-02 - Versions: 15.0 and 15.5 supported in the profile, 12.5 not; MD5 needs 15.0.2
 *  SY-03 - The driver: Profile=auto takes the profile for a server before 15.7, keeps ASE's for 16.0; Profile=sybase
 *  SY-04 - The schema handler: NUMERIC(10,0) IDENTITY and DATETIME in the profile, INT IDENTITY and BIGDATETIME without
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expASETestKit.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('ase')]
class expSybaseTest extends PHPUnit\Framework\TestCase
{
    const ASE_155 = 'Adaptive Server Enterprise/15.5/EBF 18164 SMP ESD#2/P/x86_64/Enterprise Linux/asear155/2514/64-bit/FBO/Wed Aug 25 11:17:26 2010';
    const ASE_150 = 'Adaptive Server Enterprise/15.0.1/EBF 13563 ESD#1/P/Linux Intel/Linux 2.4.21-27.ELsmp i686/ase1501/2486/32-bit/FBO/Tue Apr 25 2006';

    private $saved;

    protected function setUp(): void
    {
        $this->saved = expASETestKit::quietDebug();
    }

    protected function tearDown(): void
    {
        expASETestKit::restoreDebug( $this->saved );
    }

    public function testUpsert()
    {
        $this->assertSame( "IF EXISTS (SELECT 1 FROM [ezx] WHERE [id] = 1) UPDATE [ezx] SET [name] = 'a' WHERE [id] = 1 ELSE INSERT INTO [ezx] ([id], [name]) VALUES (1, 'a')",
                           expSybaseDialect::upsert( 'ezx', array( 'id' => 1, 'name' => 'a' ), array( 'id' ) ) );
        $this->assertSame( "IF NOT EXISTS (SELECT 1 FROM [ezx] WHERE [id] = 1) INSERT INTO [ezx] ([id], [name]) VALUES (1, 'a')",
                           expSybaseDialect::upsert( 'ezx', array( 'id' => 1, 'name' => 'a' ), array( 'id' ), array() ) );
        $this->expectException( InvalidArgumentException::class );
        expSybaseDialect::upsert( 'ezx', array( 'name' => 'a' ), array( 'id' ) );
    }

    public function testVersions()
    {
        $info = expSybaseDialect::describeVersion( self::ASE_155 );
        $this->assertSame( array( 'Sybase ASE 15.5', true ), array( $info['name'], $info['supported'] ) );
        $this->assertTrue( expSybaseDialect::needsProfile( $info ) );
        $this->assertFalse( expASEDialect::describeVersion( self::ASE_155 )['supported'] );
        $old = expSybaseDialect::describeVersion( 'Adaptive Server Enterprise/12.5.4/EBF 15432 ESD#8/P/Linux Intel/ase1254/2105/32-bit/OPT/Sat Mar 22 2008' );
        $this->assertFalse( $old['supported'] );
        $this->assertSame( 1, expSybaseDialect::describeVersion( self::ASE_150 )['patch'] );
        $this->assertSame( "lower(hash(x, 'md5'))", expSybaseDialect::md5ForVersion( 'x', array( 15, 0, 2 ) ) );
        $this->expectException( expDBUnsupportedException::class );
        expSybaseDialect::md5ForVersion( 'x', array( 15, 0, 1 ) );
    }

    public function testDriverProfile()
    {
        $t = new expASEFakeTransport();
        $t->version = self::ASE_155;
        $db = expASETestKit::driver( $t );
        $this->assertTrue( $db->isSybase() );
        $this->assertTrue( $db->ServerInfo['supported'] );
        $this->assertStringStartsWith( 'IF EXISTS (SELECT 1 FROM [ezx]', $db->sqlUpsert( 'ezx', array( 'id' => 1, 'name' => 'a' ), array( 'id' ) ) );
        $this->assertFalse( expASETestKit::driver( new expASEFakeTransport() )->isSybase() );
        $this->assertTrue( expASETestKit::driver( new expASEFakeTransport(), array( 'Profile' => 'sybase' ) )->isSybase() );
        $old = new expASEFakeTransport();
        $old->version = self::ASE_150;
        $this->expectException( expDBUnsupportedException::class );
        expASETestKit::driver( $old )->md5( 'x' );
    }

    public function testSchema()
    {
        $sybase = new expASESchema( array( 'instance' => null, 'profile' => 'sybase' ) );
        $this->assertSame( 'NUMERIC(10,0) IDENTITY', $sybase->convertFromStandardType( 'auto_increment' ) );
        $this->assertSame( 'DATETIME', $sybase->convertFromStandardType( 'datetime' ) );
        $ase = new expASESchema( array( 'instance' => null ) );
        $this->assertSame( 'INT IDENTITY', $ase->convertFromStandardType( 'auto_increment' ) );
        $this->assertSame( 'BIGDATETIME', $ase->convertFromStandardType( 'datetime' ) );
        $t = new expASEFakeTransport();
        $t->version = self::ASE_155;
        $viaDriver = new expASESchema( array( 'instance' => expASETestKit::driver( $t ) ) );
        $this->assertSame( 'NUMERIC(10,0) IDENTITY', $viaDriver->convertFromStandardType( 'auto_increment' ) );
    }
}
