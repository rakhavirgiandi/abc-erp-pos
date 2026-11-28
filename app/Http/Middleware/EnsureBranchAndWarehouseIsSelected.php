<?php

namespace App\Http\Middleware;

use App\Models\Companies\v1\Branches;
use App\Models\Companies\v1\UserSettings;
use App\Models\Companies\v1\Warehouses;
use Cache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBranchAndWarehouseIsSelected
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {   
        $user_companies = config('user_companies');
        
        if (!$user_companies) {
            return redirect('/choose_company');
        }

        $selected_branch_id = config('local_user_settings.branch_id_selected');
        $selected_warehouse_id = config('local_user_settings.warehouse_id_selected');

        $selected_branch = Branches::where('id', $selected_branch_id)->first();
        $selected_warehouse = Warehouses::where('id', $selected_warehouse_id)->first();
        
        if (!$selected_branch || !$selected_warehouse) {
            return redirect('/choose-branch');
        }

        config(['local_user_settings.branch_name_selected' => $selected_branch->name]);
        config(['local_user_settings.warehouse_name_selected' => $selected_warehouse->name]);
        config(['local_user_settings.branch_code_selected' => $selected_branch->code]);
        config(['local_user_settings.warehouse_code_selected' => $selected_warehouse->code]);

        $auth_context = Cache::store('file')->get('auth_context', []);

        $auth_context['branch_id_selected'] = $selected_branch['id'];
        $auth_context['warehouse_id_selected'] = $selected_warehouse['id'];

        Cache::store('file')->forever('auth_context', $auth_context);

        return $next($request);
    }
}
