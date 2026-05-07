<?php

namespace App\Livewire\Client\Concerns;

use App\Models\Client;
use App\Models\Company;

trait HasClientProfile
{
    protected function clientProfile(): Company
    {
        return Client::activeCompanyFromSession();
    }
}
