<?php

namespace App\Enums;

enum StatusLapangan: string
{
    case Aktif = 'Aktif';
    case NonAktif = 'Non-Aktif';
    case Maintenance = 'Maintenance';
}
