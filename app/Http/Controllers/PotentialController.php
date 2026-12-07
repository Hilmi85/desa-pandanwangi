<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PotentialController extends BasePublicController
{
    public function index(Request $request): View
    {
        return app(PublicContentController::class)->listing($request, 'potensi');
    }

    public function show(string $slug): View
    {
        return app(PublicContentController::class)->detail('potensi', $slug);
    }
}
