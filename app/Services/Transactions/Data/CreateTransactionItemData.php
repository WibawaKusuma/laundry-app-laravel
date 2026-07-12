<?php

namespace App\Services\Transactions\Data;

readonly class CreateTransactionItemData
{
    public function __construct(
        public int $laundryPackageId,
        public string|float|int $qty,
        public ?string $customerNotes = null,
    ) {}
}
