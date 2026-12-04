<?php

namespace App\Enums;

enum MetodeBayar: string
{
    case Tunai = 'Tunai';
    case QRIS = 'QRIS';
    case Transfer = 'Transfer';
}
