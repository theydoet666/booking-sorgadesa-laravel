<?php

namespace App\Enums;

enum LogKategori: string
{
    case Auth = 'AUTH';
    case Booking = 'BOOKING';
    case Pos = 'POS';
    case Pengaturan = 'PENGATURAN';
    case System = 'SYSTEM';
}
