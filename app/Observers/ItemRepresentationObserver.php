<?php

namespace App\Observers;

use App\Http\Resources\v1\ItemRepresentationResource;
use App\Models\ItemRepresentation;
use App\Traits\DispatchesDataChangeEvents;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Storage;

class ItemRepresentationObserver
{

    /**
     * Handle the ItemRepresentation "deleted" event.
     */
    public function deleted(ItemRepresentation $itemRepresentation): void
    {
        if ($itemRepresentation->image_path !== null && Storage::disk('item')->exists($itemRepresentation->image_path)) {
            Storage::disk('item')->delete($itemRepresentation->image_path);
        }
    }
}
