<?php

namespace MerchantPortal\Reporting;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use App\Time\ClockInterface;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportCommissionsController extends Controller
{
    public function __construct(
        private QueryBus $queryBus,
        private ClockInterface $clock
    ) {}

    public function __invoke(Request $request): StreamedResponse
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=commissions-export-'.$this->clock->now()->format('Y-m-d').'.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $affiliates = $this->queryBus->ask(
            new ExportCommissionsQuery($request->user()->workspace_id)
        );

        $callback = function () use ($affiliates): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Affiliate ID', 'Affiliate Name', 'Total Owed (Denars)']);

            foreach ($affiliates as $affiliate) {
                fputcsv($file, [
                    $affiliate['id'],
                    $affiliate['display_name'],
                    $affiliate['total_commission'],
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
