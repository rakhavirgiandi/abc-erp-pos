@extends('companies.v1.layouts.main')

@section('title', $title)

@section('style')
<link rel="stylesheet" href="{{ asset('assets/libs/simplebar/simplebar.min.css')}}">
  <link href="{{ asset('assets/libs/datatables.net-bs5/css/dataTables.bootstrap5.min.css')}}" rel="stylesheet" type="text/css">

  <!-- Responsive datatable examples -->
  <link href="{{ asset('assets/libs/datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css')}}" rel="stylesheet" type="text/css">

  <!-- Datatable extensions -->
  <link href="{{ asset('assets/libs/datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css')}}" rel="stylesheet" type="text/css">
  <link href="{{ asset('assets/libs/datatables.net-select-bs5/css/select.bootstrap5.min.css')}}" rel="stylesheet" type="text/css">
  <link href="{{ asset('assets/libs/bootstrap-touchspin/jquery.bootstrap-touchspin.min.css') }}" rel="stylesheet">
@endsection

@section('content')
    <div class="d-flex align-items-center gap-2 mb-3">
        <a href="{{ url('admin/reports') }}" class="btn btn-sm btn-icon btn-primary"><i class="ti ti-arrow-left"></i></a>
        <h3 class="mb-0">{{ $title }}</h3>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="d-flex w-100 justify-content-end mb-2">
                <button class="btn btn-icon btn-warning" id="filter-button"><i class="ti ti-filter"></i></button>
            </div>
            <div class="table-responsive">
                <table id="main-table" class="table  w-100 display text-nowrap">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori Barang</th>
                            <th class="text-end">Qty</th>
                            <th>Satuan</th>
                            <th class="text-end">Harga Jual</th>
                        </tr>
                    </thead>
                    <tbody id="table-content">
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <th>Total</th>
                            <th></th>
                            <th></th>
                            <th class="text-end" id="total-qty">0</th>
                            <th></th>
                            <th class="text-end" id="total-sales">0</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('modal')
<div class="modal fade" id="filter-modal" tabindex="-1" aria-labelledby="filterModalLabel">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="filterModalTitle">Filter</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="col-md-12">
                    <div class="form-group mb-2">
                        <label class="form-label">Pilih Periode</label>
                        <select id="input-period_type" class="form-control">
                            <option value="today">Hari Ini</option>
                            <option value="this_week">Minggu Ini</option>
                            <option value="this_month" selected>Bulan Ini</option>
                            <option value="this_year">Tahun Ini</option>
                            <option value="custom">Custom</option>
                        </select>
                    </div>
                    <div id="custom-date-range" class="form-group mb-2" style="display:none;">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Dari Tanggal</label>
                                <input type="text" class="form-control" id="input-start_date">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Sampai Tanggal</label>
                                <input type="text" class="form-control" id="input-end_date">
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-2">
                        <label class="form-label">Cabang</label>
                        <select name="branch_id" id="filter-branch_id" class="form-control"></select>
                    </div>
                    {{-- <div class="form-group mb-2">
                        <label>{{ __('language.project') }}</label>
                        <select name="project_id" id="filter-project_id" class="form-control"></select>
                    </div> --}}
                    <div class="form-group mb-2">
                        <label class="form-label">Kategori Produk</label>
                        <select name="product_category_id" id="filter-product_category_id" class="form-control"></select>
                    </div>
                    <div class="form-group mb-2">
                        <label class="form-label">Produk</label>
                        <select name="product_id" id="filter-product_id" class="form-control"></select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-danger" data-bs-dismiss="modal">{{ __('language.cancel') }}</button>
                <button type="button" class="btn btn-primary" id="filter-data">Tampilkan</button> 
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
    <script src="{{ asset('assets/libs/datatables.net/js/dataTables.min.js')}}"></script>
    <script src="{{ asset('assets/libs/datatables.net-bs5/js/dataTables.bootstrap5.min.js')}}"></script>

    <!-- Responsive examples -->
    <script src="{{ asset('assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{ asset('assets/libs/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js')}}"></script>
    <script>
        let dt;
        let filterProduct = 0;
        let filterBranch = 0;
        let filterProject = 0;
        let filterProductCategory = 0;
        let filterStartDate = moment().startOf('month').format('YYYY-MM-DD');
        let filterEndDate   = moment().endOf('month').format('YYYY-MM-DD');

        function formatNumber(val) {
            let num = parseFloat(val) || 0;
            return num.toLocaleString('en', { maximumFractionDigits: 2 });
        }

        dateReady('#input-start_date,#input-end_date');
        $('#input-start_date').val(moment().startOf('month').format('YYYY-MM-DD'));
        $('#input-end_date').val(moment().endOf('month').format('YYYY-MM-DD'));

        // getProjectSearch({
        //     element : '#filter-project_id',
        //     modal: '#filter-modal',
        //     is_need_all : 1
        // });

        getBranchSearch({
            element : '#filter-branch_id',
            modal: '#filter-modal',
            is_need_all : 1
        });

        getProductSearch({
            element : '#filter-product_id',
            modal: '#filter-modal'
        });

        getProductCategorySearch({
            element : '#filter-product_category_id',
            modal: '#filter-modal'
        });

        $('#input-period_type').select2({
            width: '100%',
            dropdownParent : '#filter-modal' 
        });

        $(function () {
            $('h5#filterModalTitle').text('Filter');
            $('#filter-modal').modal('show');
        });

        $(document).on("click", "button#filter-button", function () {
            $('h5#filterModalTitle').text('Filter');
            $('#filter-modal').modal('show');
        });

        $('#input-period_type').on('change', function () {
            let val = $(this).val();
            if (val === 'custom') {
                $('#custom-date-range').show();
            } else {
                $('#custom-date-range').hide();
            }
        });

        $(document).on('click', '#filter-data', function(e) {
            e.preventDefault();

            let dataProduct = $('#filter-product_id').select2('data');
            filterProduct = dataProduct && dataProduct.length ? dataProduct[0].id : 0;

            let dataBranch = $('#filter-branch_id').select2('data');
            filterBranch = dataBranch && dataBranch.length ? dataBranch[0].id : 0;

            // let dataProject = $('#filter-project_id').select2('data');
            // filterProject = dataProject && dataProject.length ? dataProject[0].id : 0;

            let dataProductCategory = $('#filter-product_category_id').select2('data');
            filterProductCategory = dataProductCategory && dataProductCategory.length ? dataProductCategory[0].id : 0;

            let period = $('#input-period_type').val();
            let start = '';
            let end   = '';

            if (period === 'custom') {
                start = $('#input-start_date').val();
                end   = $('#input-end_date').val();
            } else if (period === 'today') {
                start = end = moment().format('YYYY-MM-DD');
            } else if (period === 'this_week') {
                start = moment().startOf('isoWeek').format('YYYY-MM-DD');
                end   = moment().endOf('isoWeek').format('YYYY-MM-DD');
            } else if (period === 'this_month') {
                start = moment().startOf('month').format('YYYY-MM-DD');
                end   = moment().endOf('month').format('YYYY-MM-DD');
            } else if (period === 'this_year') {
                start = moment().startOf('year').format('YYYY-MM-DD');
                end   = moment().endOf('year').format('YYYY-MM-DD');
            }

            filterStartDate = start;
            filterEndDate   = end;

            drawDatatable();
            $('#filter-modal').modal('hide');
        });

        function drawDatatable() {
            dt = $("#main-table").DataTable({
                dom:
                    "<'row mb-3'<'col-md-6'B><'col-md-6'f>>" +
                    "<'row'<'col-12'tr>>" +
                    "<'row mt-3'<'col-md-5'i><'col-md-4'p><'col-md-3 text-end'l>>",

                buttons: [
                    { 
                        extend: "copy", 
                        className: "btn btn-warning border-0", 
                        text: '<i class="fas fa-clipboard"></i> Copy',
                        footer: true,
                        exportOptions: { columns: ':visible' }
                    },
                    { 
                        extend: "csv", 
                        className: "btn btn-info border-0", 
                        text: '<i class="fas fa-file-csv"></i> CSV',
                        footer: true,
                        exportOptions: { columns: ':visible' }
                    },
                    { 
                        extend: "excel", 
                        className: "btn btn-success border-0", 
                        text: '<i class="fas fa-file-excel"></i> Excel',
                        footer: true,
                        exportOptions: { columns: ':visible' }
                    },
                    { 
                        extend: "pdf", 
                        className: "btn btn-danger border-0", 
                        text: '<i class="fas fa-file-pdf"></i> PDF',
                        footer: true,
                        exportOptions: { columns: ':visible' }
                    },
                    { 
                        extend: "print", 
                        className: "btn btn-secondary border-0", 
                        text: '<i class="fas fa-print"></i> Print',
                        footer: true,
                        exportOptions: { columns: ':visible' }
                    },
                ],

                destroy: true,
                pageLength: 25,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"]],
                paging: true,
                searching: true,
                ordering: true,
                order: [[0, 'asc']],
                processing: true,
                serverSide: false,
                scrollX: true,
                scrollY: "450px",
                fixedHeader: true,
                language: {
                    emptyTable: 'Tidak ada data untuk periode dan filter yang dipilih'
                },

                ajax: {
                    url: BASE_URL + "/api/v1/reports/product_sales",
                    headers: {
                        'Authorization': TOKEN,
                        'company-id': COMPANY_ID
                    },
                    dataType: "json",
                    type: "POST",
                    data: function (d) {
                        d.filter = {
                            'product_id': filterProduct,
                            'branch_id': filterBranch,
                            // 'project_id': filterProject,
                            'product_category_id': filterProductCategory,
                            'start_date' : filterStartDate,
                            'end_date' : filterEndDate,
                        }
                    },
                },
                columns: [
                    { data: 'product_code', name: 'product_code' },
                    { data: 'product_name', name: 'product_name' },
                    {
                        data: 'category_name',
                        name: 'category_name',
                        render: function (data) {
                            return data || '-';
                        }
                    },
                    {
                        data: 'total_qty',
                        name: 'total_qty',
                        className: 'text-end',
                        render: function (data) {
                            return formatNumber(data);
                        }
                    },
                    {
                        data: 'unit_name',
                        name: 'unit_name',
                        render: function (data) {
                            return data || '-';
                        }
                    },
                    {
                        data: 'sale_price',
                        name: 'sale_price',
                        className: 'text-end',
                        render: function (data) {
                            return formatNumber(data);
                        }
                    },
                ],
                footerCallback: function (row, data, start, end, display) {
                    let api = this.api();
                    let totalQty = 0;
                    let totalSales = 0;

                    let filteredData = api.rows({ search: 'applied' }).data();
                    for (let i = 0; i < filteredData.length; i++) {
                        let item = filteredData[i];
                        totalQty += parseFloat(item.total_qty || 0);
                        totalSales += parseFloat(item.total_sales || item.sale_price || 0);
                    }

                    $('#total-qty').html(formatNumber(totalQty));
                    $('#total-sales').html(formatNumber(totalSales));
                }
            });
        }
    </script>
@endsection