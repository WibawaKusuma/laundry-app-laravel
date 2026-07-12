<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Kasir = 'kasir';
    case Produksi = 'produksi';
    case Finance = 'finance';
}
