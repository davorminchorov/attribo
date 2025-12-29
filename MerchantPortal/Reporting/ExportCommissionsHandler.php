<?php

namespace MerchantPortal\Reporting;

use Illuminate\Support\Collection;
use MerchantPortal\Affiliate;

final readonly class ExportCommissionsHandler
{
    /**
     * @return Collection<int, array{id: int, display_name: string, total_commission: int}>
     */
    public function handle(ExportCommissionsQuery $query): Collection
    {
        return Affiliate::query()
            ->where('workspace_id', $query->workspaceId)
            ->withSum('commissionEntries as total_commission', 'amount_denars')
            ->get()
            ->map(fn ($affiliate): array => [
                'id' => $affiliate->id,
                'display_name' => $affiliate->display_name,
                'total_commission' => (int) ($affiliate->total_commission ?? 0),
            ]);
    }
}
