<?php

namespace App\Proxy\Domain;

enum ProxyStatus: string
{
    case Unchecked = 'unchecked';
    case Active = 'active';
    case AuthFailed = 'auth_failed';
    case Dead = 'dead';
}
