<?php
/**
 * The multi-option 2 edit input without a database: the group, multioption and option IDs a posted form may carry
 * (whole numbers only, malformed ones ignored), one name field per group, and the unchanged edit form.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 * @group datatypes
 */

require_once __DIR__ . '/eZDatatypeTestFixtures.php';

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('datatypes')]
class eZMultiOption2EditInputTest extends eZDatatypeTestCase
{
    private const PREFIX = 'ContentObjectAttribute_data_';

    private function fetch( array $post )
    {
        $attribute = $this->objectAttribute( 'ezmultioption2' );
        $http = $this->post( $post );
        $this->dataType( 'ezmultioption2' )->fetchObjectAttributeHTTPInput( $http, 'ContentObjectAttribute', $attribute );
        return $attribute->content();
    }

    private function field( $name )
    {
        return self::PREFIX . $name . '_4711';
    }

    private function form()
    {
        return array(
            $this->field( 'optiongroup_id' ) . '_0' => array( '1' ),
            $this->field( 'optiongroup_name' ) . '_0' => array( 'Colour' ),
            $this->field( 'multioption_id' ) . '_1' => array( '1' ),
            $this->field( 'multioption_name' ) . '_1_1' => 'Colour',
            $this->field( 'option_option_id' ) . '_1_1' => array( '1', '2' ),
            $this->field( 'option_value' ) . '_1_1' => array( 'red', 'blue' ),
            $this->field( 'option_additional_price' ) . '_1_1' => array( '0', '0' ),
        );
    }

    public function testNormalFormIsStoredAsBefore()
    {
        $root = $this->fetch( $this->form() );

        $this->assertCount( 1, $root->ChildGroupList );
        $group = $root->ChildGroupList[0];
        $this->assertSame( 1, (int) $group->GroupID );
        $this->assertSame( 'Colour', $group->Name );
        $this->assertCount( 1, $group->Options );
        $this->assertSame( '1', (string) $group->Options[0]['multioption_id'] );
        $options = $group->Options[0]['optionlist'];
        $this->assertSame( array( '1', '2' ), array_map( 'strval', array_column( $options, 'option_id' ) ) );
        $this->assertSame( array( 'red', 'blue' ), array_column( $options, 'value' ) );
    }

    public function testMalformedGroupIDsAreIgnored()
    {
        $post = $this->form();
        $post[$this->field( 'optiongroup_id' ) . '_0'] = array( '1.5', '1e30', '01' );
        $post[$this->field( 'optiongroup_name' ) . '_0'] = array( 'A', 'B', 'C' );

        $this->assertCount( 0, $this->fetch( $post )->ChildGroupList );
    }

    public function testTheSameGroupIsReadOnce()
    {
        $post = $this->form();
        $post[$this->field( 'optiongroup_id' ) . '_0'] = array( '1', '01', '1' );
        $post[$this->field( 'optiongroup_name' ) . '_0'] = array( 'A', 'B', 'C' );

        $root = $this->fetch( $post );
        $this->assertCount( 1, $root->ChildGroupList );
        $this->assertSame( 1, (int) $root->ChildGroupList[0]->GroupID );
        $this->assertSame( 'A', $root->ChildGroupList[0]->Name );
    }

    public function testGroupWithoutNameFieldIsIgnored()
    {
        $post = $this->form();
        $post[$this->field( 'optiongroup_id' ) . '_0'] = array( '1', '2' );
        $post[$this->field( 'optiongroup_name' ) . '_0'] = array( 'Colour' );

        $root = $this->fetch( $post );
        $this->assertCount( 1, $root->ChildGroupList );
        $this->assertSame( 1, (int) $root->ChildGroupList[0]->GroupID );
    }

    public function testMalformedMultioptionAndOptionIDsAreIgnored()
    {
        $post = $this->form();
        $post[$this->field( 'multioption_id' ) . '_1'] = array( 'abc', '2' );
        $post[$this->field( 'multioption_name' ) . '_1_2'] = 'Size';
        $post[$this->field( 'option_option_id' ) . '_1_2'] = array( '1e30', '3', '' );
        $post[$this->field( 'option_value' ) . '_1_2'] = array( 'x', 'y', 'z' );
        $post[$this->field( 'option_additional_price' ) . '_1_2'] = array( '1', '2', '3' );

        $root = $this->fetch( $post );
        $group = $root->ChildGroupList[0];
        $this->assertCount( 1, $group->Options );
        $this->assertSame( '2', (string) $group->Options[0]['multioption_id'] );

        $options = $group->Options[0]['optionlist'];
        $this->assertCount( 2, $options );
        $this->assertSame( '3', (string) $options[0]['option_id'] );
        $this->assertSame( 'y', $options[0]['value'] );
        $this->assertSame( '2', (string) $options[0]['additional_price'] );
        $this->assertSame( 'z', $options[1]['value'] );
        $this->assertSame( '3', (string) $options[1]['additional_price'] );
        $this->assertMatchesRegularExpression( '/^\d+$/', (string) $options[1]['option_id'] );
        $this->assertNotSame( '3', (string) $options[1]['option_id'] );

        $this->assertMatchesRegularExpression( '/^\d+$/', (string) $root->getOptionCounter() );
        $this->assertMatchesRegularExpression( '/^\d+$/', (string) $root->getMultiOptionIDCounter() );
        $this->assertMatchesRegularExpression( '/^\d+$/', (string) $group->getOptionCounter() );
        $this->assertMatchesRegularExpression( '/^\d+$/', (string) $group->getMultiOptionIDCounter() );
    }
}
