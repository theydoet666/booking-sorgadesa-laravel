<?php

namespace App\Enums;

enum StatusPembayaran: string
{
    case BelumBayar = 'Belum Bayar';
    case DP = 'DP';
    case Lunas = 'Lunas';
}
