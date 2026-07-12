<?php

namespace App\Http\Controllers;

use App\Enums\PromotionType;
use App\Http\Requests\PromotionRules\UpdatePromotionRuleRequest;
use App\Models\PromotionRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PromotionRuleController extends Controller
{
    public function index(): View
    {
        return view('promotions.index', [
            'rules' => PromotionRule::query()
                ->orderBy('priority')
                ->orderBy('name')
                ->paginate(12),
        ]);
    }

    public function edit(PromotionRule $promotion): View
    {
        return view('promotions.edit', [
            'promotion' => $promotion,
            'types' => PromotionType::cases(),
        ]);
    }

    public function update(UpdatePromotionRuleRequest $request, PromotionRule $promotion): RedirectResponse
    {
        $promotion->update($request->ruleData());

        return redirect()
            ->route('promotions.edit', $promotion)
            ->with('status', 'Aturan promo berhasil diperbarui.');
    }
}
