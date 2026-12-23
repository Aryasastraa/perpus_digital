<?php

declare(strict_types=1);

namespace App\Core\Http\Controllers;

/**
 * Base class for every controller in the application, module or otherwise.
 *
 * Deliberately empty: shared behaviour belongs in middleware, form requests
 * or services, not in a base controller that every module inherits from.
 */
abstract class Controller
{
    //
}
