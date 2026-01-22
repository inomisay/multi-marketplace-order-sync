<?php

namespace App\Services\Integrations;

interface IntegrationInterface
{
    /**
     * Fetch orders from the integration platform.
     *
     * @param \Carbon\Carbon $startDate
     * @param \Carbon\Carbon $endDate
     * @return void
     */
    public function fetchOrders($startDate, $endDate);
}
