<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DocumentController extends PublicContentController
{
    public function index(Request $request)
    {
        return $this->documents($request);
    }

    public function show(string $slug)
    {
        return $this->documentShow($slug);
    }

    public function download(string $slug)
    {
        return $this->documentDownload($slug);
    }

    public function preview(string $slug)
    {
        return $this->documentPreview($slug);
    }
}
