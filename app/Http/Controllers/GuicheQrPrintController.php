<?php

namespace App\Http\Controllers;

use App\Models\Guiche;
use App\Services\QrCodeService;
use Illuminate\Contracts\View\View;

class GuicheQrPrintController extends Controller
{
    public function __invoke(Guiche $guiche, QrCodeService $qrCodeService): View
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $publicUrl = $guiche->publicUrl();

        return view('guiches.qrcode-print', [
            'guiche' => $guiche,
            'publicUrl' => $publicUrl,
            'qrSvg' => $qrCodeService->toSvg($publicUrl, 320),
        ]);
    }
}
