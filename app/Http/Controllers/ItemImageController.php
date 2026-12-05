<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemImageController extends Controller
{
    /**
     * Stream a protected item photograph to authenticated users only.
     */
    public function __invoke(Item $item): StreamedResponse
    {
        abort_if(! $item->image_path || ! Storage::disk('local')->exists($item->image_path), 404);

        return Storage::disk('local')->response($item->image_path);
    }
}
