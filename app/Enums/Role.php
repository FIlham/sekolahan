<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Bendahara = 'bendahara';
    case Guru = 'guru';
    case Kepsek = 'kepsek';
    case Ortu = 'ortu';
}
