<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class AdminTourController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.tourism-partners.index');
    }
}
