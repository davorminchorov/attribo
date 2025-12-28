<?php

namespace MerchantPortal\ContractConfiguration;

final readonly class DeleteAffiliateContractHandler
{
    public function handle(DeleteAffiliateContractCommand $command): void
    {
        // Load aggregate (handler responsibility - infrastructure)
        $contract = AffiliateContract::findOrFail($command->contractId);

        // Execute business logic (aggregate responsibility)
        $contract->terminate();
    }
}
