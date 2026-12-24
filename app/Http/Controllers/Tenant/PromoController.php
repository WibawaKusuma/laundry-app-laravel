<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\PromoRequest;
use App\Models\Promo;
use App\Services\ActivityLogger;
use App\Services\PromoConflictService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PromoController extends Controller
{
    public function index(): Response
    {
        $promos = Promo::with(['branches:id,name', 'categories:id,name', 'serviceTypes:id,name'])
            ->orderByDesc('id')
            ->get()
            ->map(function ($p) {
                $now = now();
                $p->runtime_status = !$p->is_active ? 'nonaktif' : ($now->lt($p->start_at) ? 'terjadwal' : ($now->gt($p->end_at) ? 'berakhir' : 'berjalan'));
                // Tanggal lokal untuk form edit; start_at/end_at terkirim sebagai UTC.
                $p->start_date = $p->start_at->toDateString();
                $p->end_date = $p->end_at->toDateString();
                return $p;
            });

        return Inertia::render('Promos/Index', [
            'promos' => $promos,
            'branches' => DB::table('branches')->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'categories' => DB::table('categories')->orderBy('name')->get(['id', 'name']),
            'serviceTypes' => DB::table('service_types')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(PromoRequest $request, PromoConflictService $conflictService): RedirectResponse
    {
        $validated = $request->validated();
        if ($validated['discount_type'] === 'percentage' && (float) $validated['discount_value'] > 100) {
            return back()->withErrors(['discount_value' => 'Diskon persentase maksimal 100%.']);
        }

        $startAt = Carbon::parse($validated['start_date'])->startOfDay();
        $endAt = Carbon::parse($validated['end_date'])->endOfDay();
        $isActive = (bool) ($validated['is_active'] ?? true);

        if ($isActive && ($conflict = $conflictService->findOverlappingPromo($startAt, $endAt, (bool) ($validated['apply_to_all_branches'] ?? true), $validated['branch_ids'] ?? []))) {
            return back()->withErrors(['start_date' => "Jadwal bertabrakan dengan promo aktif '{$conflict->name}'. Nonaktifkan promo tersebut terlebih dahulu."]);
        }

        $payload = $this->buildPayload($validated, $startAt, $endAt, $request->user()?->id);
        $promo = DB::transaction(fn () => tap(Promo::create($payload), fn (Promo $p) => $conflictService->syncRelations($p, $validated)));
        ActivityLogger::log('promo.created', "Membuat promo event '{$promo->name}'.", 'Promo', $promo->id);

        return back()->with('success', "Promo Event '{$promo->name}' berhasil disimpan.");
    }

    public function update(PromoRequest $request, int $id, PromoConflictService $conflictService): RedirectResponse
    {
        $promo = Promo::findOrFail($id);
        $validated = $request->validated();
        if ($validated['discount_type'] === 'percentage' && (float) $validated['discount_value'] > 100) {
            return back()->withErrors(['discount_value' => 'Diskon persentase maksimal 100%.']);
        }

        $startAt = Carbon::parse($validated['start_date'])->startOfDay();
        $endAt = Carbon::parse($validated['end_date'])->endOfDay();
        $isActive = (bool) ($validated['is_active'] ?? true);

        if ($isActive && ($conflict = $conflictService->findOverlappingPromo($startAt, $endAt, (bool) ($validated['apply_to_all_branches'] ?? true), $validated['branch_ids'] ?? [], $promo->id))) {
            return back()->withErrors(['start_date' => "Jadwal bertabrakan dengan promo aktif '{$conflict->name}'."]);
        }

        $payload = $this->buildPayload($validated, $startAt, $endAt, $promo->created_by);
        DB::transaction(function () use ($promo, $payload, $validated, $conflictService) {
            $promo->update($payload);
            $conflictService->syncRelations($promo, $validated);
        });
        ActivityLogger::log('promo.updated', "Memperbarui promo event '{$promo->name}'.", 'Promo', $promo->id);

        return back()->with('success', "Promo Event '{$promo->name}' berhasil diperbarui.");
    }

    public function toggleActive(int $id, PromoConflictService $conflictService): RedirectResponse
    {
        $promo = Promo::with('branches:id')->findOrFail($id);
        if (!$promo->is_active) {
            $conflict = $conflictService->findOverlappingPromo($promo->start_at, $promo->end_at, $promo->apply_to_all_branches, $promo->branches->pluck('id')->all(), $promo->id);
            if ($conflict) {
                return back()->with('error', "Tidak dapat mengaktifkan: jadwal bertabrakan dengan promo aktif '{$conflict->name}'.");
            }
        }

        $promo->update(['is_active' => !$promo->is_active]);
        return back()->with('success', "Status promo '{$promo->name}' berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $promo = Promo::findOrFail($id);
        $name = $promo->name;
        $promo->delete();
        ActivityLogger::log('promo.deleted', "Menghapus promo event '{$name}'.", 'Promo', $id);

        return back()->with('success', "Promo Event '{$name}' berhasil dihapus.");
    }

    private function buildPayload(array $data, Carbon $startAt, Carbon $endAt, ?int $userId): array
    {
        return [
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'max_discount_amount' => $data['discount_type'] === 'percentage' ? ($data['max_discount_amount'] ?? null) : null,
            'min_order_amount' => $data['min_order_amount'] ?? 0,
            'apply_to_all_branches' => (bool) ($data['apply_to_all_branches'] ?? true),
            'apply_to_all_categories' => (bool) ($data['apply_to_all_categories'] ?? true),
            'apply_to_all_service_types' => (bool) ($data['apply_to_all_service_types'] ?? true),
            'start_at' => $startAt,
            'end_at' => $endAt,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'created_by' => $userId,
        ];
    }
}
