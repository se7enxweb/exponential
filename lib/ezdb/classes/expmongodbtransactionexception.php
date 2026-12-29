<?php
/**
 * File containing the expMongoDBTransactionException class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * A transaction of expMongoDB could not be stored because of another one: nothing of it is in the database.
 *
 * @since 6.0.15
 */
class expMongoDBTransactionException extends RuntimeException
{
}
