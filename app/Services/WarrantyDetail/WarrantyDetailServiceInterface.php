<?php

declare(strict_types=1);

namespace App\Services\WarrantyDetail;

use Illuminate\Http\Request;

interface WarrantyDetailServiceInterface
{
    public function getAll(Request $request);
}
