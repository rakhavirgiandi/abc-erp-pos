


@extends('companies.v1.layouts.guest.index')

@section('title', $title)

@section('style')
{{-- <link href="{{ asset('assets/libs/select2/css/select2.min.css')}}" rel="stylesheet" type="text/css"> --}}
   <style>

        .custom-card {
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1), 0 20px 60px rgba(0, 0, 0, 0.15);
        }

        /* .select2-container--default .select2-selection--single .select2-selection__clear {
            height: 0px !important;
            margin-right: 35px !important;
            padding-right: 0px !important;
            margin-top: -6px !important;
        } */

        input[readonly] {
            background-color: #e9ecef !important;
            cursor: not-allowed;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #aaa;
        }

        /* Custom Modal Transition */
        .modal.fade {
            transition: opacity 0.15s linear;
        }
        .modal.fade .modal-dialog {
            transform: scale(0.9) translateY(20px);
            transition: transform 0.15s ease-out; /* Smooth transition for closing */
        }
        .modal.show .modal-dialog {
            transform: scale(1) translateY(0);
            transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); /* Bouncy transition for opening */
        }
    </style>
@endsection

@section('content')
<script type="text/javascript">
	// let BASE_URL = '{{ env('APP_URL') }}';
	// let TOKEN = 'Bearer {{Session::get('_access_token')}}';
	let EMAIL = '{{Session::get('_email')}}';
	let NAME = '{{Session::get('_name')}}';
	let PHONE = '{{Session::get('_phone')}}';
</script>
    <div class="container d-flex align-items-center justify-content-center" style="min-height: 100vh;">
        <div class="w-100" style="max-width: 400px;">
            <div class="card custom-card border-0 rounded-4 p-4">
                <div class="d-flex align-items-between justify-content-between mb-3">
                    @if (
                            config('local_user_settings.branch_id_selected') &&
                            config('local_user_settings.warehouse_id_selected')
                        )
                        <a href="{{url('/pos/cashier')}}" class="btn btn-success btn-sm">
                            <i class="fa fa-arrow-left"></i> Kembali
                        </a>
                    @endif
                    <a href="{{url('/logout')}}" class="btn btn-danger btn-sm">
                        <i class="fa fa-power-off"></i> Logout
                    </a>
                </div>
                <div class="text-center">
                    <img src="{{ asset('assets/images/logo.png') }}" class="authentication-logo">
                </div>
    
                <hr>
    
                <!-- HEADER -->
                <div>
                    <div class="text-center">
                        <h5 class="mb-1">
                            Halo, <b>{{Session::get('_name')}}</b>
                        </h5>
                        <div class="text-muted small mb-1">{{Session::get('_email')}}</div>
                        <small class="text-muted fst-italic">
                            Please Select Your Branch And Warehouse
                        </small>
                    </div>
                
                    <!-- KANAN -->
                    {{-- <div class="d-flex gap-2">
            
                
                    </div> --}}
                </div>
    
                <hr>

                <!-- COMPANY LIST -->
                <div class="pe-2 custom-scrollbar" style="max-height: 400px; overflow-y: auto;">
                    <form id="main-form">
                        <div class="mb-3">
                            <label class="form-label" for="input-branch_id">Cabang</label>
                            <select id="input-branch_id" class="form-select mb-3"></select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="input-warehouse_id">Gudang</label>
                            <select id="input-warehouse_id" class="form-select mb-3"></select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mt-1">Lanjutkan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script src="{{ asset('assets/libs/jquery/jquery.min.js') }}"></script>

    <!-- Metimenu js -->
    <script src="{{ asset('assets/libs/metismenu/metisMenu.min.js') }}"></script>

    <!-- simplebar js -->
    <script src="{{ asset('assets/libs/simplebar/simplebar.min.js') }}"></script>

    <script src="{{ asset('assets/libs/eva-icons/eva.min.js') }}"></script>

    <!-- Scroll Top init -->
    <script src="{{ asset('assets/js/scroll-top.init.js') }}"></script>
    <!-- slick-carousel js -->
    <script src="{{ asset('assets/libs/slick-carousel/slick/slick.min.js') }}"></script>
    <!-- select2 -->
    <script src="{{ asset('assets/libs/select2/js/select2.min.js')}}"></script>
    <!-- Sweet Alerts js -->
    <script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js')}}"></script>
    <!-- Bootstrap datepicker -->
    <script src="{{ asset('assets/libs/bootstrap-datepicker/js/bootstrap-datepicker.min.js') }}"></script>
    <script src="{{ asset('assets/libs/flatpickr/flatpickr.min.js')}}"></script>
    <script src="{{ asset('assets/libs/moment/dist/moment.min.js')}}"></script>
    <script src="{{ asset('assets/libs/accounting.min.js') }}"></script>
    <script src="{{ asset('assets/js/numeric-input/numeric-input.js') }}"></script>

    <script type="text/javascript">

        const branchIds = @json(config('user_companies.branch_ids'));
        const warehouseIds = @json(config('user_companies.warehouse_ids'));
    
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
                    }).then((result) => {
                        window.location.replace(BASE_URL + '/pos/cashier');
                    })
                },
                error: generalAjaxErrorHandler
            })
        })
    </script>
@endsection