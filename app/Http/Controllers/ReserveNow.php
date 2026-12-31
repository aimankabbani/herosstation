<?php

namespace App\Http\Controllers;

use App\Models\Countries;
use App\Models\Site;
use Illuminate\Http\Request;

class ReserveNow extends Controller
{
    public function index()
    {
        $sites = Site::all();
        $countries = Countries::all();

        return view('reservation', compact('sites', 'countries'));
    }
}
