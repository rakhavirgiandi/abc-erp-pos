<?php

namespace App\Http\Controllers\Web\Companies\v1;

use App\Http\Controllers\Controller;
use App\Models\Companies\v1\Branches;
use App\Models\Companies\v1\SalesInvoices;
use App\Services\PostgresWindowsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\Process\Process;

class PointOfSalesController extends Controller
{
    //
    public function cashier()
    {
        $title = __('language.cashier');

        return view('companies.v1.pos.cashier.index', compact('title'));
    }

    public function printReceipt(Request $request, $number)
    {
        $find_sales_invoice = SalesInvoices::where('ref_number', '=', $number)->first();

        if (!$find_sales_invoice) {
            abort(404);
        }

        $headers = [
            'company_name' => config('general_settings.company_name'),
            'company_address' => config('general_settings.company_address'),
            'company_phone' => config('general_settings.company_phone'),
        ];
        
        if (localSettings('receipts.header.data', 'company') == 'branch') {

            $branch_id = config('user_companies.branch_id') ?? config('general_settings.default_branch');

            $branch = Branches::where('id', '=', $branch_id)->first();

            $headers = [
                'company_name' => $branch->name ?? '',
                'company_address' => $branch->address ?? '',
                'company_phone' => $branch->phone ?? '',
            ];    
        }

        $data = SalesInvoices::getById($find_sales_invoice['id'])->original;

        return view('companies.v1.pos.print.receipt', ['data' => $data->toArray(), 'paper_size' => localSettings('printer.paper_size', 80), 'headers' => $headers]);

    }

    public function settings(Request $request)
    {
        return view('companies.v1.pos.settings', ['title' => 'Settings']);
    }

    public function authorize(Request $request)
    {
        $request->session()->put('_is_access_to_pos', true);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
            ], 200);
        }
        return redirect('/pos/cashier');
    }

    public function logout(Request $request)
    {
        $request->session()->put('_is_access_to_pos', false);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
            ], 200);
        }
        return redirect('/home');
    }

    public function exportDatabase(Request $request)
    {
        $tables = [
            'public.sales_invoices',
            'public.sales_invoice_details',
            'public.point_histories',
        ];

        $dir = storage_path('app/backups');

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $pg_service = app(PostgresWindowsService::class);

        $pg_dump_path = $pg_service->getBinPath().DIRECTORY_SEPARATOR.'pg_dump.exe';

        $file = $dir . '/'.config('app.name').' '.config('nativephp.version').' ' . now()->format('Ymd_His') . '.sql';
        $db   = config('database.connections.pgsql_companies');

        $cmd = [
            $pg_dump_path,
            '-h', $db['host'],
            '-p', (string) $db['port'],
            '-U', $db['username'],
            '-d', $db['database'],
            '--no-owner',
            '--inserts', 
            '--on-conflict-do-nothing',
            '-f', $file,
        ];

        foreach ($tables as $t) {
            array_push($cmd, '-t', $t);
        }

        $process = new Process($cmd, null, ['PGPASSWORD' => $db['password']]);
        $process->setTimeout(300);
        $process->mustRun();

        return response()
            ->download($file, basename($file), [
                'Content-Type' => 'application/sql',
            ])
            ->deleteFileAfterSend(true);
    }

    // public function importDatabase
}
