<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

interface OrderIntegrationInterface
{
    /**
     * Fetch orders from the external platform.
     *
     * @param array $params Optional parameters like date range, status, etc.
     * @return Collection Collection of order data properly mapped to standard structure.
     */
    public function fetchOrders(array $params = []): Collection;

    /**
     * Validate if the connection credentials are correct.
     * 
     * @return bool
     */
    public function validateCredentials(): bool;
}
