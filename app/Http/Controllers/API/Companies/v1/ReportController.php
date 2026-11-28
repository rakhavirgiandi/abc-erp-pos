<?php

namespace App\Http\Controllers\API\Companies\v1;

use App\Http\Controllers\Controller;
use App\Models\Companies\v1\SalesInvoices;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    //
    public function productSales(Request $request)
    {
       
        $columns = [

        ];
    
        $data_order = [];
        $limit = $request->length;
        $start = $request->start;
    
        if (!empty($request->order)) {
            foreach ($request->order as $row) {
    
                $columnIndex = $row['column'];
                $dir = $row['dir'];
    
                if (!empty($columns[$columnIndex])) {
                    $data_order[] = [
                        'column' => $columns[$columnIndex],
                        'dir' => $dir
                    ];
                }
            }
        }
    
        $order = $data_order;
        $search = $request->search['value'] ?? '';
        $filter = $request->filter ?? [];
    
        $res = SalesInvoices::productSalesReport(
            $start,
            $limit,
            $order,
            null,
            $search,
            $filter
        );
    
        return response()->json([
            'draw' => intval($request->draw),
            'recordsTotal' => intval($res['totalData']),
            'recordsFiltered' => intval($res['totalFiltered']),
            'data' => $res['data'],
        ]);
    }
}
