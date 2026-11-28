<?php

namespace App\Enums;

enum VoucherSource: string
{
    case Order = 'order';
    case Admin = 'admin';
    case Campaign = 'campaign';
}
