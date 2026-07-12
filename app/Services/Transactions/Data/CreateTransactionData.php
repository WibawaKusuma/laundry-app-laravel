<?php

namespace App\Services\Transactions\Data;

use App\Services\Promotions\Data\PromotionEvaluationOptions;
use Illuminate\Support\Carbon;

readonly class CreateTransactionData
{
    /**
     * @param  array<int, CreateTransactionItemData>  $items
     */
    public function __construct(
        public ?int $customerId,
        public ?int $userId,
        public array $items,
        public ?int $paymentMethodId = null,
        public ?Carbon $receivedAt = null,
        public ?string $notes = null,
        public ?PromotionEvaluationOptions $promotionOptions = null,
    ) {}
}
