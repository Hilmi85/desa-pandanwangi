<?php

namespace App\Http\Controllers;

use App\PublicSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SearchController extends BasePublicController
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'tipe' => ['nullable', 'string', Rule::in(['news', 'announcement', 'agenda', 'document', 'service', 'potential'])],
        ], [
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian maksimal 120 karakter.',
            'tipe.in' => 'Jenis informasi yang dipilih tidak tersedia.',
        ], ['q' => 'Kata pencarian', 'tipe' => 'Jenis informasi']);

        $query = trim((string) ($filters['q'] ?? ''));
        $kind = $filters['tipe'] ?? null;
        $search = app(PublicSearch::class);
        $results = mb_strlen($query) >= 3 ? $search->results($query, $kind) : null;

        return view('public.pencarian.index', [
            'title' => 'Pencarian',
            'metaTitle' => 'Pencarian Informasi Desa',
            'metaDescription' => 'Cari berita, agenda, dokumen, layanan, dan potensi Desa Pandanwangi.',
            'query' => $query,
            'kind' => $kind,
            'selectedType' => $kind,
            'results' => $results,
            'counts' => mb_strlen($query) >= 3 ? $search->counts($query) : [],
            'breadcrumbs' => [['label' => 'Pencarian']],
        ]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
        ], [
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian maksimal 120 karakter.',
        ], ['q' => 'Kata pencarian']);

        $query = trim((string) ($filters['q'] ?? ''));

        if (mb_strlen($query) < 3) {
            return response()->json([]);
        }

        return response()->json(app(PublicSearch::class)->suggestions($query)->values());
    }
}
