<?php

namespace App\Monedas;

use RuntimeException;

/** El proveedor de tipos de cambio no respondió o devolvió datos no válidos. */
class ErrorProveedor extends RuntimeException {}
