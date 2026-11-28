@extends('companies.v1.layouts.main')

@section('title', $title)

@section('style')
<link rel="stylesheet" href="{{ asset('assets/libs/simplebar/simplebar.min.css')}}">
@endsection

@section('content')
<div class="row">
    <div class="col-3">
       @include('companies.v1.layouts.admin.settings_navbar')
    </div>
    <div class="col-9">
        <div class="card">
            <div class="card-body">
                <form id="main-form">
                    <div class="mb-3">
                        <label class="form-label">Pilih Cabang</label>
                        <select name="" class="form-select" id="input-branch_id">
                            <option value="">Pilih Cabang</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pilih Gudang</label>
                        <select name="" class="form-select" id="input-warehouse_id">
                            <option value="">Pilih Cabang</option>
                        </select>
                    </div>
                    <div class="w-100 d-flex justify-content-end gap-1">
                        <button type="submit" id="submit-button" class="btn btn-lg btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
    <script>
        const branchIds = @json(config('user_companies.branch_ids'));
        const warehouseIds = @json(config('user_companies.warehouse_ids'));

        const branchSelected = {
            id: '{{ config('local_user_settings.branch_id_selected') }}',
            name: '{{ config('local_user_settings.branch_name_selected') }}',
            code: '{{ config('local_user_settings.branch_code_selected') }}',
        }

        const warehouseSelected = {
            id: '{{ config('local_user_settings.warehouse_id_selected') }}',
            name: '{{ config('local_user_settings.warehouse_name_selected') }}',
            code: '{{ config('local_user_settings.warehouse_code_selected') }}',
        }
    
        $('#input-branch_id').select2({
            width: '100%',
            // minimumInputLength: 3,
            // dropdownParent: modal,
            language: {
                inputTooShort: function(val) {
                    return 'Ketikan minimal ' + val.minimum + ' karakter.';
                }
            },
            placeholder: 'Select Branch',
            selectionCssClass: "select2-sm",
            dropdownCssClass: "select2-sm",
            minimumResultsForSearch: '',
            ajax: {
                url: BASE_URL + "/api/v1/branches?per_page=10&order[id]=desc&ids="+branchIds?.join(','),
                headers: {
                    'Authorization': TOKEN,
                    'Company-Id': COMPANY_ID
                },
                dataType: "json",
                type: "GET",
                delay: 300,
                data: function(params) {
                    var queryParameters = {
                        name: params.term
                    }
                    return queryParameters
                },
                processResults: function(data) {
                    let resultsBranches = [];
                    $.each(data.data, function(i, item) {
                        resultsBranches.push({
                            name: item.name,
                            code: item.code,
                            text: (item.code ? item.code + ' | ' : '') + item.name,
                            id: item.id
                        });
                    });
                    return {
                        results: resultsBranches
                    };
                }
            },
        });
        
        let selectedBranchOption = new Option(branchSelected.code+' | '+branchSelected.name, branchSelected.id, true, true);
        $('#input-branch_id').append(selectedBranchOption).trigger('change');

        $('#input-warehouse_id').select2({
            width: '100%',
            // minimumInputLength: 3,
            // dropdownParent: modal,
            language: {
                inputTooShort: function(val) {
                    return 'Ketikan minimal ' + val.minimum + ' karakter.';
                }
            },
            placeholder: 'Select Warehouse',
            selectionCssClass: "select2-sm",
            dropdownCssClass: "select2-sm",
            minimumResultsForSearch: '',
            ajax: {
                url: BASE_URL + "/api/v1/warehouses?per_page=10&order[id]=desc&ids="+warehouseIds?.join(','),
                headers: {
                    'Authorization': TOKEN,
                    'Company-Id': COMPANY_ID
                },
                dataType: "json",
                type: "GET",
                delay: 300,
                data: function(params) {
                    var queryParameters = {
                        name: params.term
                    }
                    return queryParameters
                },
                processResults: function(data) {
                    let result = [];
                    $.each(data.data, function(i, item) {
                        result.push({
                            name: item.name,
                            code: item.code,
                            text: (item.code ? item.code + ' | ' : '') + item.name,
                            id: item.id
                        });
                    });
                    return {
                        results: result
                    };
                }
            },
        });

        let selectedWarehouseOption = new Option(warehouseSelected.code+' | '+warehouseSelected.name, warehouseSelected.id, true, true);
        $('#input-warehouse_id').append(selectedWarehouseOption).trigger('change');

        $(document).on('submit', '#main-form', function (e) {
            e.preventDefault();

            var formData = new FormData(this);

            formData.set('branch_id_selected', $('#input-branch_id').val() ?? '');
            formData.set('warehouse_id_selected', $('#input-warehouse_id').val() ?? '');

            $.ajax({
                type: 'POST',
                url: BASE_URL + "/api/v1/local_user_settings/insert",
                "headers": {
                    'Authorization': TOKEN,
                    'company-id': COMPANY_ID
                },
                data: formData,
                cache: false,
                contentType: false,
                processData: false,
                dataType: 'json',
                beforeSend: function () {
                    showLoadingAlert();
                },
                success: function (res) {
                    Swal.fire({
                        title: "Berhasil",
                        html: "Berhasil mengatur cabang dan gudang",
                        icon: "success"
                    });
                },
                error: generalAjaxErrorHandler
            })
        })
    </script>
@endsection