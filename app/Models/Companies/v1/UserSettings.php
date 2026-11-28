<?php

namespace App\Models\Companies\v1;

use DB;
use Illuminate\Support\Str;
use App\Helpers\ModelHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string name
 * @property string key
 * @property string value
 * @property string type
 * @property string description
 * @property int    is_protected
 * @property int    is_hidden
 * @property int    user_id
 * @property int    order
 * @property int    created_at
 * @property int    updated_at
 * @property int    deleted_at
 */
class UserSettings extends Model
{
    use SoftDeletes;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $connection = 'pgsql_companies';

    protected $table = 'user_settings';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'id';
    
    /**
     * Attributes that should be mass-assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
		'key',
		'value',
		'type',
		'description',
		'is_protected',
		'is_hidden',
		'user_id',
		'order',
		'created_at',
		'updated_at',
		'deleted_at',
    ];

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = [
        
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'name' => 'string', 'key' => 'string', 'value' => 'string', 'type' => 'string', 'description' => 'string', 'is_protected' => 'int', 'is_hidden' => 'int', 'user_id' => 'int', 'order' => 'int', 'created_at' => 'datetime', 'updated_at' => 'datetime', 'deleted_at' => 'datetime'
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $dates = [

    ];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var boolean
     */
    public $timestamps = true;

    public $incrementing = true;

    // Scopes...

    // Functions ...

    // Relations ...

    public static function mapSchema($params = [], $user = [])
    {
        $model = new self;

        return [
            'field' => [
                'id' => ['column' => $model->table.'.id', 'alias' => 'id', 'type' => 'int'],
				'name' => ['column' => $model->table.'.name', 'alias' => 'name', 'type' => 'string'],
				'key' => ['column' => $model->table.'.key', 'alias' => 'key', 'type' => 'string'],
				'value' => ['column' => $model->table.'.value', 'alias' => 'value', 'type' => 'string'],
				'type' => ['column' => $model->table.'.type', 'alias' => 'type', 'type' => 'string'],
				'description' => ['column' => $model->table.'.description', 'alias' => 'description', 'type' => 'string'],
				'is_protected' => ['column' => $model->table.'.is_protected', 'alias' => 'is_protected', 'type' => 'int'],
				'is_hidden' => ['column' => $model->table.'.is_hidden', 'alias' => 'is_hidden', 'type' => 'int'],
				'user_id' => ['column' => $model->table.'.user_id', 'alias' => 'user_id', 'type' => 'int'],
				'order' => ['column' => $model->table.'.order', 'alias' => 'order', 'type' => 'int'],
				'created_at' => ['column' => $model->table.'.created_at', 'alias' => 'created_at', 'type' => 'date'],
				'updated_at' => ['column' => $model->table.'.updated_at', 'alias' => 'updated_at', 'type' => 'date'],
				'deleted_at' => ['column' => $model->table.'.deleted_at', 'alias' => 'deleted_at', 'type' => 'date'],
            ],
            'join' => [

            ],
            'where' => [

            ]
        ];
    }

    public static function datatables($start, $length, $order, $dir, $search, $filter = [])
    {
        $schema = self::mapSchema();

        $totalData = self::count();

        $qry = ModelHelper::select($schema['field'], null, __CLASS__);
        ModelHelper::join($schema['join'], null, $qry);
        
        //FILTER

        $totalFiltered = $qry->count();

        if (empty($search)) {
            
            if ($length > 0) {
                $qry->skip($start)
                    ->take($length);
            }

            foreach ($order as $row) {
                $qry->orderBy($row['column'], $row['dir']);
            }

        } else {
            foreach (array_values($schema['field']) as $key => $val) {
                if ($key < 1) {
                    $qry->whereRaw('('.$val['column'].'::varchar(255) ILIKE \'%'.$search.'%\'');
                } else if (count(array_values($schema['field'])) == ($key + 1)) {
                    $qry->orWhereRaw($val['column'].'::varchar(255) ILIKE \'%'.$search.'%\')');
                } else {
                    $qry->orWhereRaw($val['column'].'::varchar(255) ILIKE \'%'.$search.'%\'');
                }
            }

            $totalFiltered = $qry->count();

            if ($length > 0) {
                $qry->skip($start)
                    ->take($length);
            }

            foreach ($order as $row) {
                $qry->orderBy($row['column'], $row['dir']);
            }
        }

        return [
            'data' => $qry->get(),
            'totalData' => $totalData,
            'totalFiltered' => $totalFiltered
        ];
    }

    public static function getPaginatedResult($params, $request)
    {
        $append = [];
        $schema = self::mapSchema();

        $paramsPage = isset($params['page']) ? $params['page'] : 0;
        
        $or = [];

        unset($params['page']);

        if (isset($params['or']) && $params['or']) {
            $or = $params['or'];
            unset($params['or']);
        }

        $db = ModelHelper::select($schema['field'], $request, __CLASS__);
        ModelHelper::join($schema['join'], $request, $db);

        if ($params) {
            ModelHelper::dynamicFilterAnd($params, $request, $db, __CLASS__);
        }

        if ($or) {
            ModelHelper::dynamicFilterOr($or, $request, $db, __CLASS__);
        }

        $results = ModelHelper::generatePagingResults($schema, $paramsPage, $params, $request, $db, $append);

        return response()->json($results);
    }

    public static function getById($id, $params = [], $request = null)
    {
        $models = new self;

        $append = [];

        $schema = self::mapSchema();
        
        $db = ModelHelper::select($schema['field'], $request, __CLASS__)->where($models->table.'.id', $id);
        
        ModelHelper::join($schema['join'], $request, $db);
        
        return response()->json($db->first());
    }

    public static function getAllResult($params, $request)
    {
        $append = [];
        $schema = self::mapSchema();

        $or = [];
        
        unset($params['all']);

        if (isset($params['or']) && $params['or']) {
            $or = $params['or'];
            unset($params['or']);
        }

        $db = ModelHelper::select($schema['field'], $request, __CLASS__);
        ModelHelper::join($schema['join'], $request, $db);

        if ($params) {
            ModelHelper::dynamicFilterAnd($params, $request, $db, __CLASS__);
        }

        if ($or) {
            ModelHelper::dynamicFilterOr($or, $request, $db, __CLASS__);
        }

        $results = ModelHelper::generateAllResults($schema, $params, $request, $db, $append);

        return response()->json($results);
    }

    public static function createOrUpdate($params, $method, $request)
    {
        DB::beginTransaction();

        $filename = null;

        if (isset($params['_token']) && $params['_token']) {
            unset($params['_token']);
        }

        $create_settings = [];

        foreach ($params as $key => $value) {
            $data = self::where('key', $key)->where('user_id', '=', config('user_companies.id'))->first();
            if ($data) {
                if ($data->type == 'file') {
                    $upload_file = self::uploadImage($request->file($key), 'general_setting');
                    if ($upload_file['status']) {
                        $data->update([
                            'value' => $upload_file['value'],
                        ]);
                    } else {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'gagal upload image, harus bertipe jpeg, jpg, png',
                            'data' => null
                        ], 400);
                    }
                } else {
                    $data->update([
                        'value' => $value ?? $data->value,
                    ]);
                }
            } else {
                $user_settings = self::where('user_id', '=', config('user_companies.id'))->orderBy('order', 'desc')->first();
                
                $settings_property = [
                    "pos_printer_paper_size" => [
                        "name" => "Printer Size",
                        "type" => "select",
                    ],
                    "pos_printer_selected_printer" => [
                        "name" => "Printer",
                        "type" => "text"
                    ],
                ];

                if (!empty($settings_property[$key])) {
                    $create_settings[] = [
                        "name" => $settings_property[$key]['name'],
                        "key" => $key,
                        "value" => $value,
                        "type" => $settings_property[$key]['type'],
                        "description" => "",
                        "is_protected" => "0",
                        "is_hidden" => "0",
                        "user_id" => config('user_companies.id'),
                        "order" => 0,
                        "created_at" => date('Y-m-d H:i:s'),
                        "updated_at" => date('Y-m-d H:i:s'),
                        "deleted_at" => null
                    ];
                }
            }

            if (count($create_settings) > 0) {
                UserSettings::insert($create_settings);
            }
        }

        DB::commit();
        return response()->json([
            'status' => 'success',
            'message' => 'Succesfully Updated Data',
            'data' => null
        ]);
    }

    public static function deleteById($id, $params, $request)
    {
        // $old = self::getById($id)->original;

        self::where('id', $id)->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Succesfully Deleted Data'
        ]);
    }

    public static function approveById($id, $params, $request)
    {
        // $data = self::getById($id)->original;

        return response()->json([
            'status' => 'success',
            'message' => 'Succesfully Approved Data',
            'data' => null
        ]);
    }

    public static function settingLists () {
        return [
            [   
                'key' => 'branch_id_selected',
                'name' => 'Cabang Dipilih',
                'type' =>  'App\Models\Companies\v1\Branches',
                'description' =>  null,
                'is_protected' =>  0,
                'is_hidden' => 0,
                'order' => 1,
                'is_required' => true
            ],
            [   
                'key' => 'warehouse_id_selected',
                'name' => 'Gudang Dipilih',
                'type' =>  'App\Models\Companies\v1\Warehouses',
                'description' =>  null,
                'is_protected' =>  0,
                'is_hidden' => 0,
                'order' => 2,
                'is_required' => true
            ]
        ];
    }
}
