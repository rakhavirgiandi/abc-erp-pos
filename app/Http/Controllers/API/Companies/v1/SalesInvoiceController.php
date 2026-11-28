<?php

namespace App\Http\Controllers\API\Companies\v1;

use App\Helpers\NetworkHelper;
use App\Jobs\SyncInvoice;
use Cache;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Companies\v1\SalesInvoices;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;
use Illuminate\Support\Facades\Artisan;

class SalesInvoiceController extends Controller
{
    public function get(Request $request, $id = null)
    {
        $params = $request->all();

        if ($id != null) {
            $res = SalesInvoices::getById($id, $params, $request);
        } else if (isset($params['all']) && $params['all']) {
            $res = SalesInvoices::getAllResult($params, $request);
        } else {
            $res = SalesInvoices::getPaginatedResult($params, $request);
        }

        return $res;
    }

    public function post(Request $request)
    {
        $params = $request->all();
        return SalesInvoices::createOrUpdate($params, $request->method(), $request);
    }

    public function put(Request $request, $id)
    {
        $params = $request->all();
        $params['id'] = $id;
        return SalesInvoices::createOrUpdate($params, $request->method(), $request);
    }

    public function patch(Request $request, $id)
    {
        $params = $request->all();
        $params['id'] = $id;
        return SalesInvoices::createOrUpdate($params, $request->method(), $request);
    }

    public function delete(Request $request, $id)
    {
        $params = $request->all();

        return SalesInvoices::deleteById($id, $params, $request);
    }

    public function approve(Request $request, $id)
    {
        $params = $request->all();

        return SalesInvoices::approveById($id, $params, $request);
    }

    public function datatables(Request $request)
    {
        $user = auth()->guard('sanctum')->user();

        $columns = [
            'sales_invoices.id'
        ];

        $dataOrder = [];

        $limit = $request->length;

        $start = $request->start;

        foreach ($request->order as $row) {
            $nestedOrder['column'] = $columns[$row['column']];
            $nestedOrder['dir'] = $row['dir'];

            $dataOrder[] = $nestedOrder;
        }

        $order = $dataOrder;

        $dir = $request->order[0]['dir'];

        $search = $request->search['value'];

        $filter = $request->filter;

        $res = SalesInvoices::datatables($start, $limit, $order, $dir, $search, $filter);

        $data = [];

        if (!empty($res['data'])) {
            foreach ($res['data'] as $row) {
                $nestedData = $row;
                $nestedData['action'] = '';
                $nestedData['action'] .= '<div class="dropdown">';
                $nestedData['action'] .= '    <button type="button" class="btn btn-transparent btn-sm btn-icon" data-bs-toggle="dropdown" aria-expanded="false"><span class="mdi mdi-dots-horizontal text-muted fs-5"></span></button>';
                $nestedData['action'] .= '    <div class="dropdown-menu dropdown-menu-animated">';
                $nestedData['action'] .= '        <a class="dropdown-item cursor-pointer" id="detail-data" data-id="'.$row['id'].'">Detail</a>';
                if ($row['is_need_sync'] == 1) {
                    $nestedData['action'] .= '        <a class="dropdown-item cursor-pointer" id="sync-data" data-id="'.$row['id'].'">Sinkron</a>';
                }
                $nestedData['action'] .= '    </div>';
                $nestedData['action'] .= '</div>';

                $data[] = $nestedData;
            }
        }

        $json_data = [
            'draw'  => intval($request->draw),
            'recordsTotal'  => intval($res['totalData']),
            'recordsFiltered' => intval($res['totalFiltered']),
            'data'  => $data,
            'order' => $order
        ];

        return json_encode($json_data);
    }

    public function syncToServer(Request $request, $id)
    {
        if (!NetworkHelper::isConnected()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada koneksi'
            ], 400);
        }

        if (!$id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi tidak ditemukan'
            ], 400);
        }

        if ($request->is_running_in_background == 1) {
            // return
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi tidak ditemukan'
            ], 400);
        }
        
        $lock = Cache::lock('sync_sales_invoice_to_server:' . $id, 120);
        if (!$lock->get()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi sedang disinkronkan'
            ], 409);
        }

        try {
            $invoice = SalesInvoices::with(['sales_invoice_details', 'point_histories'])
                ->where('id', $id)
                ->where('is_need_sync', 1)
                ->where('status', '!=', 'draft')
                ->first();

            if (!$invoice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Transaksi tidak ditemukan atau masih draft'
                ], 404);
            }

            if (!$invoice->is_need_sync) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Transaksi sudah tersinkron',
                    'number' => $invoice->number,
                ]);
            }

            if (!$invoice->uuid) {
                $invoice->update([
                    'uuid' => Str::uuid(),
                ]);

                $invoice = SalesInvoices::with(['sales_invoice_details', 'point_histories'])
                    ->where('id', $id)
                    ->first();
            }

            $url = config('services.admin_credentials.server_url') . '/api/v1/sync/sync_sales_invoices';

            try {
                $response = NetworkHelper::postWithToken($url, $invoice->toArray());
            } catch (\Throwable $e) {
                $response = ['status' => 'error', 'message' => $e->getMessage()];
            }

            $confirmed = collect($response['data'] ?? [])
                ->first(fn ($row) => ($row['local_id'] ?? null) == $invoice->id && !empty($row['number']));

            if (($response['status'] ?? 'error') === 'success' && $confirmed) {
                $invoice->update([
                    'number' => $confirmed['number'],
                    'is_need_sync' => $confirmed['is_need_sync'] ?? 0,
                ]);

                return response()->json([
                    'status' => 'success',
                    'message' => 'Sync berhasil',
                    'number' => $confirmed['number'],
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => $response['message'] ?? 'Gagal sync ke server',
                'errors' => $response['errors'] ?? [],
            ], 500);
        } finally {
            $lock->release();
        }
    }

    public function syncToServerJob(Request $request)
    {
        $ids = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'required',
        ])['ids'];

        if (!NetworkHelper::isConnected()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada koneksi'
            ], 400);
        }

        $device_token = config('device_token');
        $db_company = config('companies.db_database');

        foreach (array_unique($ids) as $id) {
            SyncInvoice::dispatch($id, $db_company, $device_token['token']);
        }

        return response()->json(['status' => 'queued', 'count' => count(array_unique($ids))]);
    }

    public function syncStatus(Request $request)
    {
        $ids = (array) $request->input('ids', []);
    
        return response()->json([
            'pending_ids' => SalesInvoices::whereIn('id', $ids)
                ->where('is_need_sync', 1)
                ->pluck('id'),
        ]);
    }

    public function pendingStatusTotal(Request $request)
    {   
        $branch_id = $request->query('branch_id');
        $warehouse_id = $request->query('warehouse_id');

        $q = SalesInvoices::where('is_need_sync', 1)->where('status', '!=', 'draft');
        
        if (!config('user_companies.is_supervisor') && !config('user_companies.details')->hasRole('SuperAdmin')) {
            $q->where('created_by', config('user_companies.id'));
        }
        
        if ($branch_id) {
            $q->where('branch_id', $branch_id);
        }

        if ($warehouse_id) {
            $q->where('warehouse_id', $warehouse_id);
        }

        return response()->json([
            'data' => $q->count(),
            'get' => $q->get()
        ]);
    }
}
