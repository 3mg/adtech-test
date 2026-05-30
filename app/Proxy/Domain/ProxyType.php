<?php

namespace App\Proxy\Domain;

enum ProxyType: string
{
    case Http = 'http';
    case Mtproxy = 'mtproxy';
    case Socks4 = 'socks4';
    case Socks5 = 'socks5';
}
