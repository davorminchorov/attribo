<?php

namespace MerchantPortal\Reporting;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GetWorkspaceSummaryController extends Controller
{
    public function __construct(
        private QueryBus $queryBus,
        private WorkspaceSummaryTransformer $transformer
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $summary = $this->queryBus->ask(
            new GetWorkspaceSummaryQuery($request->user()->workspace_id)
        );

        return new JsonResponse($this->transformer->transform($summary));
    }
}
