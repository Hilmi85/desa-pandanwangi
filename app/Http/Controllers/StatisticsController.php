<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StatisticsController extends PublicContentController
{
    public function index(Request $request)
    {
        return $this->statistics($request);
    }

    public function csv(Request $request)
    {
        return $this->statisticsCsv($request);
    }
}
