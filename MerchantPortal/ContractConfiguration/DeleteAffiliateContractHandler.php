<?php

namespace MerchantPortal\ContractConfiguration;

final readonly class DeleteAffiliateContractHandler
{
    public function handle(DeleteAffiliateContractCommand $command): void
    {
        $contract = AffiliateContract::findOrFail($command->contractId);
        $contract->delete();
    }
}
