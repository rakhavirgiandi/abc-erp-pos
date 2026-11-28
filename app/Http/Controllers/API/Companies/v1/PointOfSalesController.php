<?php

namespace App\Http\Controllers\API\Companies\v1;

use App\Helpers\ModelHelper;
use App\Http\Controllers\Controller;
use App\Models\Companies\v1\BankAccounts;
use App\Models\Companies\v1\Branches;
use App\Models\Companies\v1\ContactGroupPointRules;
use App\Models\Companies\v1\ContactGroups;
use App\Models\Companies\v1\Contacts;
use App\Models\Companies\v1\Currencies;
use App\Models\Companies\v1\PointHistories;
use App\Models\Companies\v1\RewardPoints;
use App\Models\Companies\v1\SalesInvoices;
use App\Models\Companies\v1\User as CentralUser;
use App\Models\Companies\v1\Users;
use App\Models\Companies\v1\Warehouses;
use App\Services\PdfPrinter;
use Carbon\Carbon;
use Exception;
use Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;
use Native\Desktop\Facades\System;

class PointOfSalesController extends Controller
{
    //
    public function payment (Request $request)
    {
        $params = $request->all();

        $warehouse = Warehouses::where('id', '=', config('local_user_settings.warehouse_id_selected'))->first();
        $branch = Branches::where('id', '=', config('local_user_settings.branch_id_selected'))->first();
        $currency = Currencies::where('id', '=', config('general_settings.default_currency'))->first();

        if (!$warehouse) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pilih Cabang terlebih dahulu'
            ], 404);
        }

        if (!$branch) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pilih Gudang terlebih dahulu'
            ], 404);
        }

        
        if (isset($params['id']) && $params['id']) {
            $sales_invoice = SalesInvoices::where('id', '=', $params['id'])->first();
            $params['date'] = $sales_invoice->date;
        } else {
            $params['date'] = now();
        }
                
        $bank_account = null;

        if (isset($params['bank_account_id']) && $params['bank_account_id']) {
            $bank_account = BankAccounts::where('id', $params['bank_account_id'])->first();
        } else {
            $bank_account = BankAccounts::where('id', config('general_settings.default_cash'))->first();
        }

        if (!$bank_account) {
            return response()->json([
                'status' => 'error',
                'message' => 'Metode Pembayaran Tidak Ditemukan'
            ], 404);
        }

        $params['payment_type'] = 'cash';
        $params['warehouse_id'] = $warehouse ? $warehouse['id'] : config('general_settings.default_warehouse');
        $params['warehouse_name'] = $warehouse ? $warehouse['name'] : config('general_settings.warehouse_name');
        $params['branch_id'] = $branch ? $branch['id'] : config('general_settings.default_branch');
        $params['branch_name'] = $branch ? $branch['name'] : config('general_settings.branch_name');
        $params['coa_cash'] = $bank_account['coa'];
        $params['bank_account_id'] = $bank_account['id'];
        $params['currency_id'] = config('general_settings.default_currency');
        $params['currency_name'] = config('general_settings.currency_name');
        $params['exchange_rate'] = 1;
        $params['project_id'] = config('general_settings.default_project');
        $params['project_name'] = config('general_settings.project_name');
        $params['down_payment_amount'] = 0;
        $params['discount_percentage'] = 0;
        $params['created_by'] = config('user_companies.id');

        if (isset($params['is_draft']) && $params['is_draft']) {
            unset($params['is_draft']);
            $params['status'] = 'draft';
        } else {
            $params['status'] = 'paid';
        }

        return SalesInvoices::createPOSTransaction($params, $request);
    }

    public function login (Request $request)
    {   
        $credentials = $request->validate([
            'password' => 'required|string',
            'email' => 'required|string'
        ]);
        
        $user = CentralUser::where('email', $request->email)->first();
        
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid password.'
            ], 401);
        }

        return response()->json(['status' => 'success']);
    }

    public function getRefNumber (Request $request)
    {   
        $now = Carbon::now();
        $branch_id = config('local_user_settings.branch_id_selected') ?? null;
        $branch = Branches::where('id', '=', $branch_id)->first();
        $user_id = config('user_companies.id');
        $prefix = 'POS';

        if (!$branch) {
            return response()->json([
                'status' => 'success',
                'message' => 'Your account is not linked to an active branch.'
            ], 404);
        }

        // POS{branch_code:first'-'}{user_id,3}{year,last:2}{month:2}{date:2}{next}

        $month = $now->month;
        $year = $now->year;
        $date = $now->day;
        $prefix .= explode('-', $branch['code'])[0];
        $prefix .= str_pad($user_id, 3, "0", STR_PAD_LEFT);
        $prefix .= substr($year, -2) . str_pad($month, 2, '0', STR_PAD_LEFT) . str_pad($date, 2, '0', STR_PAD_LEFT);
        $data = SalesInvoices::where('created_by', $user_id)->where('branch_id', $branch_id)->where('ref_number', 'ilike', $prefix.'%')->orderBy('ref_number', 'DESC')->first();

        if (!$data) {
            $prefix .= str_pad($user_id, 5, "0", STR_PAD_LEFT);
        } else {
            $repeat = true;
            $last = substr($data['ref_number'], -5);
            $last = ++$last;

            $new = str_pad($last, 5, "0", STR_PAD_LEFT);

            while ($repeat)
            {
                $data = SalesInvoices::where('ref_number', $prefix . $new)->first();

                if ($data == null) {
                    $repeat = false;
                    $prefix .= str_pad($new, 5, "0", STR_PAD_LEFT);
                } else {
                    $new = $prefix .= str_pad(++$new, 5, "0", STR_PAD_LEFT);
                }
            }
        }

        return response()->json(['ref_number' => $prefix]);
    }

    public function discountPointExchange (Request $request) 
    {   
        $params = $request->all();

        $points = $request->point ?? 0;
        $total = $request->total_payment ?? 0;

        $schema = RewardPoints::mapSchema();

        $paramsPage = isset($params['page']) ? $params['page'] : 1;
        
        $or = [];

        unset($params['page']);

        if (isset($params['or']) && $params['or']) {
            $or = $params['or'];
            unset($params['or']);
        }

        $db = ModelHelper::select($schema['field'], $request, RewardPoints::class);

        $db = $db->where('is_active', 1)
            ->whereIn('discount_type', ['amount', 'percentage'])
            ->where('total_point', '>', 0)
            ->where('benefit_type', 'discount')
            ->where('total_point', '<=', $points)
            // ->
            ->orderByDesc('total_point');

        ModelHelper::join($schema['join'], $request, $db);

        if ($params) {
            ModelHelper::dynamicFilterAnd($params, $request, $db, RewardPoints::class);
        }

        if ($or) {
            ModelHelper::dynamicFilterOr($or, $request, $db, RewardPoints::class);
        }

        $results = ModelHelper::generatePagingResults($schema, $paramsPage, $params, $request, $db, []);

        return response()->json($results);

        // $remaining_points = $points;
        // $remaining_total  = $total;
        // $total_discount   = 0;
        // $used = [];
        
        // foreach ($rewards as $reward) {
        //     if ($remaining_total <= 0) break;

        //     $tp = (float) $reward->total_point;
        //     if ($remaining_points < $tp) continue;

        //     if ($reward->discount_type === 'amount') {
        //         $amount = (float) $reward->discount_amount;
        //         if ($amount <= 0) continue;

        //         $times = (int) min(
        //             floor($remaining_points / $tp),
        //             floor($remaining_total / $amount)
        //         );
        //         if ($times < 1) continue;

        //         $discount = $times * $amount;
        //     } else {
        //         $percent = (float) $reward->discount_percentage;
        //         if ($percent <= 0) continue;

        //         $times    = 1;
        //         $discount = $total * $percent / 100;
        //         if ($discount > $remaining_total) continue;
        //     }

        //     if ($reward->maximum_discount_amount !== null && $reward->maximum_discount_amount > 0 && $discount > (float) $reward->maximum_discount_amount) {
        //         continue;
        //     }

        //     $points_used       = $times * $tp;
        //     $remaining_points -= $points_used;
        //     $remaining_total  -= $discount;
        //     $total_discount   += $discount;

        //     $used[] = [
        //         'reward_point_id' => $reward->id,
        //         'code'            => $reward->code,
        //         'name'            => $reward->name,
        //         'times'           => $times,
        //         'points_used'     => $points_used,
        //         'discount'        => $discount,
        //     ];
        // }
    }

    public function printerConnected (Request $request)
    {   

        $printers = System::printers();
        
        if (!$request->name) {
            return response()->json($printers);
        }

        $target = $request->name;

        $printer = collect($printers)->first(function ($p) use ($target) {
            return stripos($p, $target) !== false;
        });

        return $printer;
    }

    public function findByName(string $name)
    {
        foreach (System::printers() as $printer) {
            if (strcasecmp($printer->name, $name) === 0) {
                return $printer;
            }
        }
        return null;
    }

    public function printReceipt (Request $request, $number)
    {   

        if ($number == 'dummy') {
            $data = [
                'ref_number'       => 'INV-20261113-0001',
                'created_by_name'  => 'John Doe',
                'created_at'       => '2026-11-13 10:25:30',
                'customer_name'    => 'Jane Doe',
                'customer_address' => 'Jl. Braga No. 45, Bandung',
                'subtotal'         => 187500,
                'discount_amount'  => 7500,
                'total'            => 180000,
                'total_payment'    => 200000,
                'total_change'     => 20000,
                'sales_invoice_details' => [
                    [
                        'product_id' => 1, 'product_name' => 'Beras Premium 5kg', 'unit_name' => 'pcs',
                        'qty' => 2, 'unit_price' => 65000,
                        'discount_type' => 'percentage', 'discount_amount' => 5,
                        'note' => 'Kemasan baru',
                    ],
                    [
                        'product_id' => 2, 'product_name' => 'Minyak Goreng 2L', 'unit_name' => 'pcs',
                        'qty' => 1, 'unit_price' => 38000,
                        'discount_type' => 'nominal', 'discount_amount' => 1000,
                        'note' => '',
                    ],
                    [
                        // product_id sama -> tampil sebagai child
                        'product_id' => 2, 'product_name' => 'Minyak Goreng 2L', 'unit_name' => 'dus',
                        'qty' => 0.5, 'unit_price' => 450000,
                        'discount_type' => 'nominal', 'discount_amount' => 0,
                        'note' => '',
                    ],
                    [
                        'product_id' => 3, 'product_name' => 'Gula Pasir 1kg', 'unit_name' => 'kg',
                        'qty' => 1.5, 'unit_price' => 17500,
                        'discount_type' => 'nominal', 'discount_amount' => 0,
                        'note' => '',
                    ],
                ],
            ];
        } else {
            $find_sales_invoice = SalesInvoices::where('ref_number', '=', $number)->first();
            
            if (!$find_sales_invoice) {
                return response()->json(['status' => 'error', 'message' => 'Receipt Not found'], 404);
                }
                
            $data = SalesInvoices::getById($find_sales_invoice['id'])->original->toArray();

        }

        $printer_name = localSettings('printer.name');
        $paper_size = localSettings('printer.paper_size');

        $find_printer = self::findByName($printer_name);
        
        if (
            !$printer_name &&
            !$paper_size
        ) {
            return response()->json(['status' => 'error', 'message' => 'Printer and Paper Size not found'], 404);
        }

        if (!$find_printer) {
            return response()->json(['status' => 'error', 'message' => 'Printer Not Found'], 404);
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

        $html = view('companies.v1.pos.print.receipt', [
            'headers' => $headers,
            'data'  => $data,
            'paper_size' => $paper_size
        ])->render();

        $details = $data['sales_invoice_details'];
        $height_mm = 85 + count($details) * 11;
        $height_mm += collect($details)->filter(fn ($d) => !empty($d['note']))->count() * 5;

        app(PdfPrinter::class)->print($html, $printer_name, $paper_size, $height_mm);

        return response()->json(['ok' => true]);

        // $paper_size = '58';
        
        // if ($request->paper_size) {
        //     $paper_size = $request->paper_size;
        // }

        // function format_amount($n) {
        //     return fmod($n, 1) == 0
        //         ? number_format($n, 0, ',', '.')
        //         : number_format($n, 2, ',', '.');
        // }

        // function col($text, $width, $align = 'left') {
        //     $text = (string)$text;

        //     if (strlen($text) > $width) {
        //         $text = substr($text, 0, $width);
        //     }

        //     return $align === 'right'
        //         ? str_pad($text, $width, ' ', STR_PAD_LEFT)
        //         : str_pad($text, $width, ' ', STR_PAD_RIGHT);
        // }

        // try {

        //     $paper = $paper_size;
        //     $downsizing = 13;
        //     $paper_width = 14;

        //     if ($paper == 58) {
        //         $width = 30;
        //         $col_qty = 5;
        //         $col_unit = 5;
        //         $col_price = 6;
        //         $col_disc = 6;
        //         $col_total = 10;
        //     } else if ($paper == 75) {
        //         $width = 40;
        //         $col_qty = 4;
        //         $col_unit = 11;
        //         $col_price = 10;
        //         $col_disc = 4;
        //         $col_total = 11;
        //         $downsizing = 15;
        //     } else {
        //         $width = 48;
        //         $col_qty = 7;
        //         $col_unit = 7;
        //         $col_price = 10;
        //         $col_disc = 7;
        //         $col_total = 17;
        //         $paper_width = 12;
        //     }

        //     $line = str_repeat('-', $width);

        //     if (!localSettings()->get('printer.name')) {
        //         return response()->json(['status' => 'error', 'message' => 'Printer Not found'], 404);
        //     }

        //     $connector = new WindowsPrintConnector(localSettings()->get('printer.name'));

        //     if (!$connector) {
        //         return response()->json(['status' => 'error', 'message' => 'Printer Not found'], 404);
        //     }

        //     $printer = new Printer($connector);
 
        //     $printer->initialize();

        //     $printer->setJustification(Printer::JUSTIFY_CENTER);
        //     $printer->setEmphasis(true);
        //     $printer->text(config('general_settings.company_name') . "\n");

        //     $printer->setEmphasis(false);
        //     $printer->text(config('general_settings.company_address') . "\n");
        //     $printer->text(config('general_settings.company_phone') . "\n");

        //     $printer->text($line . "\n");

        //     // ================= META =================
        //     $printer->setJustification(Printer::JUSTIFY_LEFT);
        //     $printer->text("No     : {$data['ref_number']}\n");
        //     $printer->text("Kasir  : {$data['created_by_name']}\n");
        //     $printer->text("Tgl    : " . date('d/m/Y H:i:s', strtotime($data['created_at'])) . "\n");
        //     $printer->text("Cust   : {$data['customer_name']}\n");
        //     $printer->text("Alamat : {$data['customer_address']}\n");

        //     $printer->text($line . "\n");

        //     // ================= TABLE HEADER =================
        //     $printer->setEmphasis(true);
        //     $printer->text(
        //         col("Qty", $col_qty) .
        //         col("Unit", $col_unit) .
        //         col("Harga", $col_price) .
        //         col("Disc", $col_disc, 'right') .
        //         col("Total", $col_total, 'right') . "\n"
        //     );
        //     $printer->setEmphasis(false);

        //     $printer->text($line . "\n");

        //     // ================= GROUPING =================
        //     $sales_invoice_details = [];

        //     foreach ($data['sales_invoice_details'] as $item) {
        //         if (isset($sales_invoice_details[$item['product_id']])) {
        //             $sales_invoice_details[$item['product_id']]['child'][] = $item;
        //         } else {
        //             $item['child'] = [];
        //             $sales_invoice_details[$item['product_id']] = $item;
        //         }
        //     }

        //     // ================= ITEMS =================
        //     foreach ($sales_invoice_details as $item) {

        //         $price = floatval($item['unit_price']);
        //         $qty = floatval($item['qty']);

        //         $disc = $item['discount_amount'] > 0
        //             ? ($item['discount_type'] == 'percentage'
        //                 ? $price * ($item['discount_amount'] / 100)
        //                 : $item['discount_amount'])
        //             : 0;

        //         $subtotal = ($price * $qty) - $disc;

        //         // Nama produk (auto wrap)
        //         $printer->setEmphasis(true);
        //         $printer->text(wordwrap($item['product_name'], $width, "\n", true) . "\n");
        //         $printer->setEmphasis(false);

        //         // Row utama
        //         $printer->text(
        //             col($qty, $col_qty) .
        //             col($item['unit_name'], $col_unit) .
        //             col(format_amount($price), $col_price, 'right') .
        //             col("-" . format_amount($disc), $col_disc, 'right') .
        //             col(format_amount($subtotal), $col_total, 'right') . "\n"
        //         );

        //         if (!empty($item['note'])) {
        //             $printer->text("  " . wordwrap($item['note'], $width - 2, "\n  ") . "\n");
        //         }

        //         // CHILD
        //         foreach ($item['child'] as $child) {

        //             $price = floatval($child['unit_price']);
        //             $qty = floatval($child['qty']);

        //             $disc = $child['discount_amount'] > 0
        //                 ? ($child['discount_type'] == 'percentage'
        //                     ? $price * ($child['discount_amount'] / 100)
        //                     : $child['discount_amount'])
        //                 : 0;

        //             $subtotal = ($price * $qty) - $disc;

        //             $printer->text(
        //                 col($qty, $col_qty) .
        //                 col($child['unit_name'], $col_unit) .
        //                 col(format_amount($price), $col_price, 'right') .
        //                 col("-" . format_amount($disc), $col_disc, 'right') .
        //                 col(format_amount($subtotal), $col_total, 'right') . "\n"
        //             );

        //             if (!empty($child['note'])) {
        //                 $printer->text("  " . wordwrap($child['note'], $width - 2, "\n  ") . "\n");
        //             }
        //         }
        //     }

        //     $printer->text($line . "\n");

        //     // ================= SUMMARY =================
        //     $printer->text(sprintf("%-".($width-$downsizing)."s %".($paper_width)."s\n", "Subtotal", format_amount($data['subtotal'])));
        //     $printer->text(sprintf("%-".($width-$downsizing)."s %".($paper_width)."s\n", "Diskon", "-" . format_amount($data['discount_amount'])));

        //     $printer->setEmphasis(true);
        //     $printer->text(sprintf("%-".($width-$downsizing)."s %".($paper_width)."s\n", "Total", format_amount($data['total'])));
        //     $printer->setEmphasis(false);

        //     $printer->text(sprintf("%-".($width-$downsizing)."s %".($paper_width)."s\n", "Bayar", format_amount($data['total_payment'])));
        //     $printer->text(sprintf("%-".($width-$downsizing)."s %".($paper_width)."s\n", "Kembali", format_amount($data['total_change'])));

        //     $printer->text($line . "\n");

        //     // ================= FOOTER =================
        //     $printer->setJustification(Printer::JUSTIFY_CENTER);
        //     $printer->text(wordwrap(config('general_settings.pos_receipt_footer_text'), $width) . "\n");

        //     $printer->feed(5);
        //     $printer->cut();
        //     $printer->close();

        // } catch (\Throwable $th) {
        //     dd($th);
        //     return response()->json(['status' => 'error', 'message' => 'Tolong cek ulang pengaturan printer anda'], 500);
        // }
    }

    public function verifSupervisor (Request $request)
    {   
        $params = $request->all();

        $messages = [
            'user_id.required' => 'Harap pilih user terlebih dahulu',
            'password.required' => 'Harap isi password',
            'branch_id.required' => 'Harap isi cabang'
        ];

        $request->validate([
            'user_id' => 'required',
            'password' => 'required',
            'branch_id' => 'required',
        ], $messages);

        $user = Users::where('id', '=', $params['user_id'])->first();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pengguna tidak ditemukan'
            ], 400);
        }

        if ($user->role_id != 1 && $user->is_supervisor == 1) {
            if ($user['branch_id'] && $user['branch_id'] != $params['branch_id']) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cabang pengguna tidak sesuai'
                ], 400);
            }
        }

        $central_user = CentralUser::where('email', $user->email)->first();
        
        if (Hash::check($params['password'], $central_user->password)) {
            return response()->json([
                'status' => 'success',
                'message' => 'Authenticate success'
            ]);
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid password.'
            ], 401);
        }
    }
}
