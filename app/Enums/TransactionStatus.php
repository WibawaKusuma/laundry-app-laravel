<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case Baru = 'baru';
    case Proses = 'proses';
    case Selesai = 'selesai';
    case Diambil = 'diambil';
    case Dibatalkan = 'dibatalkan';
}
