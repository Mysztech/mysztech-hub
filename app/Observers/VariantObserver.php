<?php

namespace App\Observers;

use App\Models\Variant;

class VariantObserver
{
    public function deleting(Variant $variant): void
    {
        $variant->variantOptions()->delete();
        $variant->saleVariants()->delete();

        $variant->outlets()->detach();
    }
}
