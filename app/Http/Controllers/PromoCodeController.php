<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePromoCodeRequest;
use App\Http\Requests\UpdatePromoCodeRequest;
use App\Models\PromoCode;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromoCodeController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PromoCode::class);

        $promoCodes = PromoCode::query()
            ->where('workspace_id', $request->user()->workspace_id)
            ->get();

        return response()->json($promoCodes);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePromoCodeRequest $request): JsonResponse
    {
        $this->authorize('create', PromoCode::class);

        $promoCode = PromoCode::create($request->validated() + [
            'workspace_id' => $request->user()->workspace_id,
        ]);

        return response()->json($promoCode, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(PromoCode $promoCode): JsonResponse
    {
        $this->authorize('view', $promoCode);

        return response()->json($promoCode);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePromoCodeRequest $request, PromoCode $promoCode): JsonResponse
    {
        $this->authorize('update', $promoCode);

        $promoCode->update($request->validated());

        return response()->json($promoCode);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PromoCode $promoCode): JsonResponse
    {
        $this->authorize('delete', $promoCode);

        $promoCode->delete();

        return response()->json(null, 204);
    }
}
