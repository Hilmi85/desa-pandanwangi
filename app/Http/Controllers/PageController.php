<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\RichTextSanitizer;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends BasePublicController
{
    public function privacy(): View
    {
        return $this->show('kebijakan-privasi');
    }

    public function show(string $slug): View
    {
        $page = Page::query()->published()->where('slug', $slug)->firstOrFail();

        return view('public.halaman.show', [
            'page' => $page,
            'title' => $page->title,
            'metaTitle' => $page->meta_title ?: $page->title,
            'metaDescription' => $page->meta_description ?: Str::limit(strip_tags((string) $page->content), 160),
            'richText' => app(RichTextSanitizer::class),
            'breadcrumbs' => [['label' => $page->title]],
        ]);
    }
}
