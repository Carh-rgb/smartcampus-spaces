<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Controlador base del proyecto.
 *
 * Incorpora AuthorizesRequests para que todos los controladores puedan
 * llamar a $this->authorize(...) y a authorizeResource(...), que conectan
 * cada accion con la Policy correspondiente.
 */
abstract class Controller
{
    use AuthorizesRequests;
}
