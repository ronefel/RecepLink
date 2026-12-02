<?php

namespace App\Http\Controllers;

use App\Models\Guiche;
use Illuminate\Contracts\View\View;

class PublicGuicheController extends Controller
{
    public function show(string $slug): View
    {
        $guiche = Guiche::query()
            ->with('currentUser:id,name')
            ->where('slug', $slug)
            ->firstOrFail();

        return view('guiche.public', [
            'guiche' => $guiche,
            'isReceiving' => $guiche->isReceiving(),
            'receivingUntil' => $guiche->isReceiving() ? $guiche->receiving_until?->toIso8601String() : null,
            'attendantName' => $guiche->currentUser?->name,
            'chunkEndpoint' => route('api.guiche.chunk', ['slug' => $guiche->slug]),
            'statusEndpoint' => route('api.guiche.status', ['slug' => $guiche->slug]),
        ]);
    }
}
