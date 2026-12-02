<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\User;
use App\Services\BranchContextService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait BelongsToBranch
{
    public static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $builder): void {
            $user = Auth::user();
            if ($user instanceof User && !$user->isOwner() && !empty($user->branch_id)) {
                $builder->where($builder->getModel()->getTable() . '.branch_id', (int) $user->branch_id);
            }
        });

        static::creating(function ($model): void {
            if (empty($model->branch_id)) {
                $model->branch_id = BranchContextService::resolveBranchId();
            }
        });
    }

    public function scopeForBranch(Builder $query, ?int $branchId): Builder
    {
        if ($branchId) {
            return $query->where($this->getTable() . '.branch_id', $branchId);
        }

        return $query;
    }

    public function scopeWithoutBranchScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('branch');
    }
}
