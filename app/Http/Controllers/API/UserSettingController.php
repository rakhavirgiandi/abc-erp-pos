<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Companies\v1\UserSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use DB;

class UserSettingController extends Controller
{
    public function get(Request $request, $id = null)
    {
        $params = $request->all();

        if ($id != null) {
            $res = UserSettings::getById($id, $params, $request);
        } else if (isset($params['all']) && $params['all']) {
            $res = UserSettings::getAllResult($params, $request);
        } else {
            $res = UserSettings::getPaginatedResult($params, $request);
        }

        return $res;
    }

    public function post(Request $request)
    {
        $params = $request->all();
        return UserSettings::createOrUpdate($params, $request->method(), $request);
    }

    public function put(Request $request, $id)
    {
        $params = $request->all();
        $params['id'] = $id;
        return UserSettings::createOrUpdate($params, $request->method(), $request);
    }

    public function patch(Request $request, $id)
    {
        $params = $request->all();
        $params['id'] = $id;
        return UserSettings::createOrUpdate($params, $request->method(), $request);
    }

    public function delete(Request $request, $id)
    {
        $params = $request->all();

        return UserSettings::deleteById($id, $params, $request);
    }

    public function approve(Request $request, $id)
    {
        $params = $request->all();

        return UserSettings::approveById($id, $params, $request);
    }

    public function datatables(Request $request)
    {
        $user = auth()->guard('sanctum')->user();

        $columns = [
            'user_settings.id'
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

        $res = UserSettings::datatables($start, $limit, $order, $dir, $search, $filter);

        $data = [];

        if (!empty($res['data'])) {
            foreach ($res['data'] as $row) {
                $nestedData = $row;
                $nestedData['action'] = '';
                $nestedData['action'] .= '<div class="actions">';
                $nestedData['action'] .= '<a href="#" class="btn btn-icon btn-warning" id="edit-data" data-id="'.$row['id'].'"><i class="fa fa-pencil"></i></a>';
                $nestedData['action'] .= '&nbsp;';
                $nestedData['action'] .= '<a href="#" class="btn btn-icon btn-danger" id="delete-data" data-id="'.$row['id'].'"><i class="fa fa-trash-o"></i></a>';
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

    
    public function insert(Request $request)
    {
        $settings = collect(UserSettings::settingLists())->keyBy('key');
        $params   = $request->only($settings->keys()->all());

        $errors = [];
        foreach ($params as $key => $value) {
            if (!empty($settings[$key]['is_required']) && !$value) {
                $errors[$key] = $settings[$key]['name'] . ' Harus diisi';
            }
        }

        if ($errors) {
            return response()->json(['success' => false, 'errors' => $errors], 422);
        }

        $existing = UserSettings::whereIn('key', array_keys($params))->where('user_id', '=', config('user_companies.id'))->pluck('id', 'key');

        $now      = now();
        $to_insert = [];
        $toUpdate = [];

        foreach ($params as $key => $value) {
            if (isset($existing[$key])) {
                $toUpdate[$existing[$key]] = $value;
            } else {
                $to_insert[] = Arr::except($settings[$key], ['is_required']) + [
                    'value' => $value,
                    'user_id' => config('user_companies.id'),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::transaction(function () use ($to_insert, $toUpdate) {
            if ($to_insert) {
                UserSettings::insert($to_insert);
            }

            foreach ($toUpdate as $id => $value) {
                UserSettings::whereKey($id)->update(['value' => $value]);
            }
        });

        return response()->json(['success' => true]);
    }
}
