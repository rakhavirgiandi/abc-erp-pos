<?php

namespace App\Http\Controllers\Web\Companies\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    //
    public function index () {
        return view('companies.v1.admin.reports.index', ['title' => 'Laporan']);
    }
    public function productSales () {
        return view('companies.v1.admin.reports.product_sales', ['title' => 'Laporan Produk Terjual']);
    }
}
