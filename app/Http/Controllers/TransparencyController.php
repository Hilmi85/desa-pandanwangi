<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TransparencyController extends PublicContentController
{
    public function index()
    {
        return $this->transparency();
    }

    public function apbdes(Request $request, ?int $year = null)
    {
        return $this->budget($request, $year);
    }

    public function csv(int $year)
    {
        return $this->budgetCsv($year);
    }
}
