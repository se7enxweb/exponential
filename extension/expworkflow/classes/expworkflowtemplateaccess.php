<?php
/**
 * Lets templates read the public properties of a plain object: the template engine reads objects only through
 * hasAttribute()/attribute() (as eZPersistentObject offers), so {$hook.name} on a plain object was empty and
 * {$hook.enabled} false.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package expworkflow
 */
trait expWorkflowTemplateAccess
{
    /** @return string[] the public property names */
    public function attributes()
    {
        $names = array();
        foreach ( ( new ReflectionObject( $this ) )->getProperties( ReflectionProperty::IS_PUBLIC ) as $property )
        {
            if ( !$property->isStatic() )
                $names[] = $property->getName();
        }
        return $names;
    }

    public function hasAttribute( $name )
    {
        return in_array( (string) $name, $this->attributes(), true );
    }

    public function attribute( $name )
    {
        return $this->hasAttribute( $name ) ? $this->{$name} : null;
    }
}
