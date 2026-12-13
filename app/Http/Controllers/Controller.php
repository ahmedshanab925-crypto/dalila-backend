<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesMediaAndCache;

abstract class Controller
{
    use HandlesMediaAndCache;
}
