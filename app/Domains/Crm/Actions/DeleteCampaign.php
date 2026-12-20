<?php

namespace App\Domains\Crm\Actions;

use App\Models\MarketingCampaign;
use App\Services\AuditService;

class DeleteCampaign
{
    public function handle(MarketingCampaign $campaign): void
    {
        $campaign->delete();

        AuditService::log('CRM', 'delete_campaign', "Deleted campaign {$campaign->title}");
    }
}
