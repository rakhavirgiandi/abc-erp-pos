<?php

namespace App\Http\Controllers\Web;

use App\Helpers\NetworkHelper;
use App\Http\Controllers\Controller;
use App\Models\Companies;
use App\Models\Companies\v1\Branches;
use App\Models\Companies\v1\Permissions;
use App\Models\Companies\v1\Products;
use App\Models\Companies\v1\Roles;
use App\Models\Companies\v1\Users;
use App\Models\Companies\v1\Warehouses;
use App\Models\DeviceTokens;
use App\Models\Subscriptions;
use DB;
use Illuminate\Http\Request;

class ChooseCompanyController extends Controller
{
    public function index()
    {
        $title = 'Choose Company';

        return view('choose_company.'.__FUNCTION__, [
            'title' => $title
        ]);
    }

    public function openDatabase(Request $request)
    {
        $params = $request->all();

        Companies::databaseStarter($params, $request);

        $subscription = Subscriptions::where('company_id', $params['company_id'])->first();

        if ($subscription) {
            if ($subscription['status'] == 'Suspend') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Masa berlaku Aplikasi Mandep anda sudah habis, harap segera melakukan pembayaran untuk melanjutkan penggunaan Aplikasi Mandep. Jika dalam jangka waktu 7 hari tidak ada pembayaran, maka data anda akan terhapus oleh Sistem secara otomatis. Jika Anda mengalami kesulitan silahkan kontak admin melalui WA/Telp. di 0821 2132 8828 untuk konfirmasi Pelatihan Online maupun Offline'
                ]);
            } else if ($subscription['status'] == 'Awaiting Payment') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Harap segera selesaikan pembayaran Anda. Dengan cara klik Aksi -> Invoice -> Klik Tombol hijau pada data paling bawah. Jika Anda mengalami kesulitan silahkan kontak admin melalui WA/Telp. di 0821 2132 8828 untuk konfirmasi Pelatihan Online maupun Offline'
                ]);
            } else if ($subscription['status'] == 'Not Active') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Status data Anda telah Not Active. Data anda telah dihapus dari database kami.'
                ]);
            }
        } else {
            $internet_connection = NetworkHelper::isConnected();
            if (!$internet_connection && config('services.is_onpremise')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Database Anda belum tersinkron dengan Database Server. Pastikan koneksi internet Anda Aktif untuk melakukan proses sinkron',
                    'data' => [
                        'internet_connection' => $internet_connection,
                        'is_onpremise' => config('services.is_onpremise')
                    ]
                ], 400);
            }
        }

        $request->session()->put('_company_id', $params['company_id']);

        $email = $request->session()->get('_email');

        $user = Users::where('email', $email)->get();

        if ($user) {
            $device_token = DeviceTokens::where('user_id', $request->session()->get('_id'))->where('expires_at', '>', now())->orderBy('created_at', 'desc')->first();
            if (!$device_token) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Sesi telah berakhir, Silahkan login ulang'
                ]);
            }
            config(['device_token.token' => $device_token->token]);

            Users::sync($params['company_id']);
            Roles::sync();
            Permissions::sync();
            Branches::sync();
            Warehouses::sync();
        }

        return response()->json([
            'status' => 'success'
        ]);
    }

    public function chooseBranch()
    {
        return view('choose_branch.index', ['title' => 'Choose Branch']);
    }
}
