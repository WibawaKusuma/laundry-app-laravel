<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case BelumDibayar = 'belum_dibayar';
    case SudahDibayar = 'sudah_dibayar';
}
