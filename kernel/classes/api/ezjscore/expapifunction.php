<?php
/**
 * Declares the contract of an ezjscore server function for the services bridge (expApiEzjscoreBridge,
 * doc/eng-us/headless/services-bridge.md): its input and output as JSON Schema. The input properties are the
 * positional arguments of the function, in order.
 *
 *   #[expApiFunction( summary: 'The rating of a node.', output: array( 'type' => 'object', ... ),
 *                     input: array( 'type' => 'object', 'required' => array( 'nodeId' ),
 *                                   'properties' => array( 'nodeId' => array( 'type' => 'integer' ) ) ) )]
 *   public static function rating( $args ) { ... }
 *
 * The docblock tags @api-summary, @api-input, @api-output (JSON) and @api-write do the same for code that cannot use
 * attributes. expservices functions declare the same in their $services entry ('post', 'output').
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

#[Attribute( Attribute::TARGET_METHOD )]
class expApiFunction
{
    /** @var string */
    public $summary;

    /** @var array JSON Schema of type object: the positional arguments, in order */
    public $input;

    /** @var array JSON Schema of the answer */
    public $output;

    /** @var bool the function changes data (a mutation, POST) */
    public $write;

    /**
     * @param array $output
     * @param array $input
     * @param string $summary
     * @param bool $write
     */
    public function __construct( array $output, array $input = array( 'type' => 'object', 'properties' => array() ), $summary = '', $write = false )
    {
        $this->output = $output;
        $this->input = $input;
        $this->summary = (string)$summary;
        $this->write = (bool)$write;
    }
}

?>
