<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends PublicContentController
{
    public function index(Request $request): View
    {
        return $this->gallery($request);
    }

    public function show(string $slug): View
    {
        return $this->galleryDetail($slug);
    }
}
