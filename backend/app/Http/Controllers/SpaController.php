<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class SpaController extends Controller
{
    public function __invoke(): Response|RedirectResponse
    {
        $spaIndex = public_path('spa/index.html');

        if (is_file($spaIndex)) {
            $html = file_get_contents($spaIndex);
            if ($html !== false) {
                return response($html, 200, [
                    'Content-Type' => 'text/html; charset=utf-8',
                ]);
            }
        }

        return redirect()->route('admin.dashboard');
    }
}
