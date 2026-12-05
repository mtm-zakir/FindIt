<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemImageController extends Controller
{
    /**
     * Stream a protected item photograph to authenticated users only.
     */
    public function __invoke(Request $request, Item $item): StreamedResponse
    {
        $paths = $item->allImagePaths();
        $index = max(0, $request->integer('index', 0));
        $path = $paths[$index] ?? null;

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
