<?php

namespace App\Enums;

enum PromotionType: string
{
    case RewardMember = 'reward_member';
    case Opening = 'opening';
    case DailyLaundry = 'daily_laundry';
    case Shoes = 'shoes';
}
