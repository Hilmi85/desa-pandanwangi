<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends BasePublicController
{
    public function index(Request $request): View
    {
        return app(PublicContentController::class)->listing($request, 'agenda');
    }

    public function show(string $slug): View
    {
        return app(PublicContentController::class)->detail('agenda', $slug);
    }

    public function calendar(string $slug)
    {
        return app(PublicContentController::class)->eventCalendar($slug);
    }
}
