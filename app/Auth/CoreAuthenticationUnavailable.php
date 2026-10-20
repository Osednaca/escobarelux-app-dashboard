<?php

namespace App\Auth;

use RuntimeException;

final class CoreAuthenticationUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('El acceso no está disponible temporalmente. Inténtalo de nuevo más tarde.');
    }
}
