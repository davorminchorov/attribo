<?php

namespace Integration\PromoCodeValidation;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PromoCodeController extends Controller
{
    public function __construct(
        private QueryBus $queryBus,
        private PromoCodeValidationTransformer $transformer
    ) {}

    public function __invoke(Request $request, string $code): JsonResponse
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $validation = $this->queryBus->ask(
            new ValidatePromoCodeQuery($workspace->id, $code)
        );

        $statusCode = $validation->valid ? 200 : 404;

        return new JsonResponse($this->transformer->transform($validation), $statusCode);
    }
}
