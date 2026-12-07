<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends BasePublicController
{
    public function index(Request $request): View
    {
        return app(PublicContentController::class)->listing($request, 'pengumuman');
    }

    public function show(string $slug): View
    {
        return app(PublicContentController::class)->detail('pengumuman', $slug);
    }
}
