<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Promo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PromoConflictService
{
    /**
     * Cek apakah ada promo aktif lain yang bertabrakan tanggal & cabang.
     * Aturan: hanya boleh 1 promo event aktif pada satu rentang waktu per cabang.
     */
    public function findOverlappingPromo(
        Carbon $startAt,
        Carbon $endAt,
        bool $allBranches,
        array $branchIds,
        ?int $ignorePromoId = null
    ): ?object {
        $query = DB::table('promos')
            ->where('is_active', true)
            ->where('start_at', '<=', $endAt)
            ->where('end_at', '>=', $startAt);

        if ($ignorePromoId !== null) {
            $query->where('id', '!=', $ignorePromoId);
        }

        if (!$allBranches) {
            $cleanBranchIds = array_map('intval', $branchIds);
            if (empty($cleanBranchIds)) {
                return null;
            }
            $query->where(function ($q) use ($cleanBranchIds) {
                $q->where('apply_to_all_branches', true)
                    ->orWhereExists(function ($sub) use ($cleanBranchIds) {
                        $sub->select(DB::raw(1))
                            ->from('promo_branches')
                            ->whereColumn('promo_branches.promo_id', 'promos.id')
                            ->whereIn('promo_branches.branch_id', $cleanBranchIds);
                    });
            });
        }

        return $query->first();
    }

    public function syncRelations(Promo $promo, array $data): void
    {
        $allBranches = (bool) ($data['apply_to_all_branches'] ?? true);
        $allCategories = (bool) ($data['apply_to_all_categories'] ?? true);
        $allServiceTypes = (bool) ($data['apply_to_all_service_types'] ?? true);

        $promo->branches()->sync($allBranches ? [] : array_map('intval', $data['branch_ids'] ?? []));
        $promo->categories()->sync($allCategories ? [] : array_map('intval', $data['category_ids'] ?? []));
        $promo->serviceTypes()->sync($allServiceTypes ? [] : array_map('intval', $data['service_type_ids'] ?? []));
    }
}
