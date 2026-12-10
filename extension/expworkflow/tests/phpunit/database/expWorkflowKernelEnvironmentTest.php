<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowKernelEnvironment against the throwaway database. D:add-workflow-definitions/1
 *
 * @group database
 */
class expWorkflowKernelEnvironmentTest extends expWorkflowDatabaseTestCase
{
    /** @var expWorkflowKernelEnvironment */
    private $env;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        $this->env = new expWorkflowKernelEnvironment();
    }

    public function testRoleIsFoundAndMissingIdIsNot(): void
    {
        $role = eZRole::createNew();
        $role->setAttribute( 'name', 'expwf_test_role' );
        $role->store();
        self::assertTrue( $this->env->roleExists( $role->attribute( 'id' ) ) );
        self::assertFalse( $this->env->roleExists( 999999 ) );
    }

    public function testUserGroupIsFoundAndMissingIdIsNot(): void
    {
        $groupId = (int) eZINI::instance( 'site.ini' )->variable( 'UserSettings', 'UserGroupClassID' );
        $row = eZDB::instance()->arrayQuery( "SELECT id FROM ezcontentobject WHERE contentclass_id = $groupId LIMIT 1" );
        self::assertNotEmpty( $row, 'cleandata holds user groups' );
        self::assertTrue( $this->env->userGroupExists( $row[0]['id'] ) );
        self::assertFalse( $this->env->userGroupExists( 999999 ) );
        $other = eZDB::instance()->arrayQuery( "SELECT id FROM ezcontentobject WHERE contentclass_id <> $groupId LIMIT 1" );
        if ( $other )
            self::assertFalse( $this->env->userGroupExists( $other[0]['id'] ), 'an object of another class is no group' );
    }

    public function testDatetimeAttributeDatatype(): void
    {
        $class = eZContentClass::create( 14, array( 'identifier' => 'expwf_test_class', 'name' => 'expwf', 'is_container' => 0, 'version' => 0 ) );
        $class->store();
        $attribute = eZContentClassAttribute::create( $class->attribute( 'id' ), 'ezdatetime', array( 'identifier' => 'when', 'name' => 'When', 'version' => 0 ) );
        $attribute->store();
        self::assertSame( 'ezdatetime', $this->env->attributeDatatype( 'expwf_test_class', 'when' ) );
        self::assertNull( $this->env->attributeDatatype( 'expwf_test_class', 'nope' ) );
        self::assertNull( $this->env->attributeDatatype( 'expwf_no_such_class', 'when' ) );
    }

    public function testActionNamesAndJobActions(): void
    {
        self::assertContains( 'notify', $this->env->actionNames() );
        self::assertFalse( $this->env->isJobAction( 'notify' ) );
    }

    /** D:add-workflow-inbound-callbacks/1 */
    public function testHookNamesReadsExpwfHook(): void
    {
        self::assertSame( array(), $this->env->hookNames() );
        ( new expWorkflowHook( array( 'name' => 'crm', 'url' => 'https://hooks.example/in', 'secret_ref' => 'main', 'events' => array() ) ) )->save();
        self::assertSame( array( 'crm' ), $this->env->hookNames() );
    }

    /** D:add-workflow-translation-join/2 */
    public function testContentLanguagesReadsTheKernelLocales(): void
    {
        $expected = array();
        foreach ( eZContentLanguage::fetchList() as $language )
            $expected[] = (string) $language->attribute( 'locale' );
        self::assertNotSame( array(), $expected );
        self::assertSame( $expected, $this->env->contentLanguages() );
    }

    public function testBoundClassesReadsEnabledRulesOnly(): void
    {
        $db = eZDB::instance();
        $db->query( "DELETE FROM expwf_binding" );
        $insert = function ( $class, $enabled ) use ( $db ) {
            $db->query( "INSERT INTO expwf_binding (wf_identifier, class_identifier, subtree_path, section_id, language_code, priority, enabled) VALUES ('wf1', '$class', '', 0, '', 0, $enabled)" );
        };
        $insert( 'article', 1 );
        $insert( 'news', 0 );
        $insert( '*', 1 );
        self::assertSame( array( 'article' ), $this->env->boundClasses( 'wf1' ) );
        self::assertSame( array(), $this->env->boundClasses( 'other' ) );
    }
}
