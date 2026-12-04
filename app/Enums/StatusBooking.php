<?php

namespace App\Enums;

enum StatusBooking: string
{
    case Pending = 'Pending';
    case Dikonfirmasi = 'Dikonfirmasi';
    case Dibatalkan = 'Dibatalkan';
    case Selesai = 'Selesai';
}
