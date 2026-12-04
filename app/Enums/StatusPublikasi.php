<?php

namespace App\Enums;

enum StatusPublikasi: string
{
    case Pending = 'Pending';
    case Aktif = 'Aktif';
    case Nonaktif = 'Nonaktif';
}
