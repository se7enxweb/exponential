<?php
/**
 * File containing the eZUserTypeUnchangedPasswordTest class
 *
 * The "unchanged" password value of the user edit form is accepted for a stored account only.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZUserTypeUnchangedPasswordTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false; // If true, user object publishing fails

    private $posted = array();

    public function tearDown(): void
    {
        foreach ( $this->posted as $name )
        {
            unset( $_POST[$name] );
        }
        $this->posted = array();
        ezpINIHelper::restoreINISettings();
        parent::tearDown();
    }

    private function post( eZContentObjectAttribute $attribute, $login, $email, $password, $confirm )
    {
        $values = array( 'login' => $login, 'email' => $email, 'password' => $password, 'password_confirm' => $confirm );
        foreach ( $values as $name => $value )
        {
            $key = 'ContentObjectAttribute_data_user_' . $name . '_' . $attribute->attribute( 'id' );
            $_POST[$key] = $value;
            $this->posted[] = $key;
        }
    }

    private function newObject()
    {
        $ini = eZINI::instance();
        $class = eZContentClass::fetch( (int)$ini->variable( 'UserSettings', 'UserClassID' ) );
        $object = $class->instantiate( (int)$ini->variable( 'UserSettings', 'UserCreatorID' ),
                                       (int)$ini->variable( 'UserSettings', 'DefaultSectionID' ) );
        $object->store();
        return $object;
    }

    private function accountAttribute( $objectID )
    {
        $object = eZContentObject::fetch( (int)$objectID );
        foreach ( $object->currentVersion()->contentObjectAttributes() as $attribute )
        {
            if ( $attribute->attribute( 'data_type_string' ) === eZUserType::DATA_TYPE_STRING )
            {
                return $attribute;
            }
        }
        $this->fail( 'The object has no user attribute' );
    }

    private function validate( eZContentObjectAttribute $attribute )
    {
        return $attribute->dataType()->validateObjectAttributeHTTPInput( eZHTTPTool::instance(), 'ContentObjectAttribute', $attribute );
    }

    public static function minimumLengths()
    {
        return array( 'short' => array( 3 ), 'long' => array( 20 ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('minimumLengths')]
    public function testPlaceholderOnANewAccountIsRefused( $minimum )
    {
        ezpINIHelper::setINISetting( 'site.ini', 'UserSettings', 'MinPasswordLength', $minimum );
        $object = $this->newObject();
        $attribute = $this->accountAttribute( $object->attribute( 'id' ) );
        $suffix = 'x1-new-' . mt_rand( 1000, 999999 );
        $this->post( $attribute, $suffix, $suffix . '@example.invalid', '_ezpassword', '_ezpassword' );

        $this->assertSame( eZInputValidator::STATE_INVALID, $this->validate( $attribute ) );
        $this->assertSame( ezpI18n::tr( 'kernel/classes/datatypes', 'The password cannot be empty.', 'eZUserType' ),
                           (string)$attribute->validationError() );
        $this->assertNull( eZUser::fetch( (int)$object->attribute( 'id' ) ) );
    }

    public function testPlaceholderKeepsTheStoredPassword()
    {
        $object = $this->newObject();
        $id = (int)$object->attribute( 'id' );
        $login = 'x1-stored-' . mt_rand( 1000, 999999 );
        $user = eZUser::create( $id );
        $user->setInformation( $id, $login, $login . '@example.invalid', 'x1-Stored-pw-1', 'x1-Stored-pw-1' );
        $user->store();
        $stored = eZUser::fetch( $id )->attribute( 'password_hash' );
        $this->assertNotSame( '', $stored );

        $attribute = $this->accountAttribute( $id );
        $this->post( $attribute, $login, $login . '@example.invalid', '_ezpassword', '_ezpassword' );
        $this->assertSame( eZInputValidator::STATE_ACCEPTED, $this->validate( $attribute ) );

        $attribute->dataType()->fetchObjectAttributeHTTPInput( eZHTTPTool::instance(), 'ContentObjectAttribute', $attribute );
        $this->assertSame( $stored, $attribute->content()->attribute( 'password_hash' ) );
    }

    public function testPlaceholderOnADirectoryAccount()
    {
        $object = $this->newObject();
        $id = (int)$object->attribute( 'id' );
        $login = 'x1-directory-' . mt_rand( 1000, 999999 );
        $user = eZUser::create( $id );
        $user->setAttribute( 'login', $login );
        $user->setAttribute( 'email', $login . '@example.invalid' );
        $user->setAttribute( 'password_hash', '' );
        $user->setAttribute( 'password_hash_type', eZUser::PASSWORD_HASH_EMPTY );
        $user->store();

        $attribute = $this->accountAttribute( $id );
        $this->post( $attribute, $login, $login . '@example.invalid', '_ezpassword', '_ezpassword' );
        $this->assertSame( eZInputValidator::STATE_ACCEPTED, $this->validate( $attribute ) );

        $attribute->dataType()->fetchObjectAttributeHTTPInput( eZHTTPTool::instance(), 'ContentObjectAttribute', $attribute );
        $this->assertSame( '', (string)$attribute->content()->attribute( 'password_hash' ) );
    }
}
