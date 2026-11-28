<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Str;
use View;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {   
        return view('companies.v1.admin.dashboard', ['title' => 'Dashboard']);
    }

    public function database(Request $request)
    {   
        return view('companies.v1.admin.database', ['title' => 'Database']);
    }

    public function settings (Request $request, $slug)
    {   
        if (!View::exists('companies.v1.admin.settings.'.$slug)) {
            abort(404);
        }

        return view('companies.v1.admin.settings.'.$slug, ['title' => Str::ucwords($slug).' Settings']);
    }

    public function product (Request $request)
    {   
        return view('companies.v1.admin.product', ['title' => 'Produk']);
    }

    public function transaction (Request $request)
    {   
        return view('companies.v1.admin.transaction', ['title' => 'Transaksi']);
    }
}