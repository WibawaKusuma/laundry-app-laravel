<?php

namespace App\Enums;

enum BenefitType: string
{
    case RewardMember = 'reward_member';
    case PromoOpening = 'promo_opening';
    case PromoDaily = 'promo_daily';
    case PromoSepatu = 'promo_sepatu';
    case MultiplePromos = 'multiple_promos';
}
