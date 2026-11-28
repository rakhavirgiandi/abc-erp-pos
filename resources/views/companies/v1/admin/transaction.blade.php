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
    <div class="row">
        <div class="col-12">
            <h3 class="mb-3">{{ $title }}</h3>
            <div class="card w-100">
                <div class="card-body">
                    <div class="d-flex gap-2">
                        <select id="input-filter-branch_id" class="form-select"></select>
                        <select id="input-filter-warehouse_id" class="form-select"></select>
                    </div>
                    <table id="main-table" class="table">
                        <thead>
                          <tr>
                            <th></th>
                            <th>Tanggal</th>
                            <th>Nomor Transaksi</th>
                            <th>Pelanggan</th>
                            <th>Dibuat</th>
                            <th>Cabang</th>
                            <th>Gudang</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                          </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('modal')
<div class="modal fade" id="detail-modal" tabindex="-1" aria-labelledby="detailModalLabel">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detail-modal-title">Detail</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3" style="--bs-gutter-y: 16px;">
                    <div class="col-6">
                        <h6>No</h6>
                        <p class="mb-0" id="detail-number"></p>
                    </div>
                    <div class="col-6">
                        <h6>Nomor Referensi</h6>
                        <p class="mb-0" id="detail-ref_number"></p>
                    </div>
                    <div class="col-6">
                        <h6>Tanggal</h6>
                        <p class="mb-0" id="detail-date"></p>
                    </div>
                    <div class="col-6">
                        <h6>Cabang</h6>
                        <p class="mb-0" id="detail-branch_name"></p>
                    </div>
                    <div class="col-6">
                        <h6>Pelanggan</h6>
                        <p class="mb-0" id="detail-customer_name"></p>
                    </div>
                    <div class="col-6">
                        <h6>Gudang</h6>
                        <p class="mb-0" id="detail-warehouse_name"></p>
                    </div>
                    <div class="col-6">
                        <h6>Proyek</h6>
                        <p class="mb-0" id="detail-project_name"></p>
                    </div>
                    <div class="col-6">
                        <h6>Mata Uang</h6>
                        <p class="mb-0" id="detail-currency_name"></p>
                    </div>
                    <div class="col-6">
                        <h6>Status</h6>
                        <p class="mb-0" id="detail-is_need_sync-status"></p>
                    </div>
                </div>
                <table class="table" id="transaction-detail-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Produk</th>
                            <th>Qty</th>
                            <th>Satuan</th>
                            <th>Harga Satuan</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
                <div class="row mb-3" style="--bs-gutter-y: 16px;">
                    <div class="col-6">
                        <h6>Deskripsi</h6>
                        <p class="mb-0" id="detail-desscription"></p>
                    </div>
                    <div class="col-6">
                        <div class="mb-2 d-flex justify-content-between w-100">
                            <h6>Subtotal</h6>
                            <p class="mb-0 text-end" id="detail-subtotal"></p>
                        </div>
                        <div class="mb-2 d-flex justify-content-between w-100">
                            <h6>Discount</h6>
                            <p class="mb-0 text-end" id="detail-discount"></p>
                        </div>
                        <div class="mb-2 d-flex justify-content-between w-100">
                            <h6>Total</h6>
                            <p class="mb-0 text-end" id="detail-total"></p>
                        </div>
                        <div class="mb-2 d-flex justify-content-between w-100">
                            <h6>Total Bayar</h6>
                            <p class="mb-0 text-end" id="detail-total_payment"></p>
                        </div>
                        <div class="mb-2 d-flex justify-content-between w-100">
                            <h6>Total Kembalian</h6>
                            <p class="mb-0 text-end" id="detail-total_change"></p>
                        </div>
                    </div>
                </div>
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
    // drawDatatable();
    let transactionDetailDt;
    let dt;

    const branchIds = @json(config('user_companies.branch_ids'));
    const warehouseIds = @json(config('user_companies.warehouse_ids'));

    function drawDatatable() {
        dt = $("#main-table").addClass('nowrap').DataTable({
            dom:
            "<'row mb-3'<'col-md-6'B><'col-md-6'f>>" +
            "<'row'<'col-12'tr>>" +
            "<'row mt-3'<'col-md-5'i><'col-md-4'p><'col-md-3 text-end'l>>",
            buttons: [
                { 
                    extend: "copy", 
                    className: "btn btn-warning border-0", 
                    text: '<i class="fas fa-clipboard"></i> Copy',
                    exportOptions: {
                        columns: ':visible'
                    }
                },
                { 
                    extend: "csv", 
                    className: "btn btn-info border-0", 
                    text: '<i class="fas fa-file-csv"></i> CSV',
                    exportOptions: {
                        columns: ':visible'
                    }
                },
                { 
                    extend: "excel", 
                    className: "btn btn-success border-0", 
                    text: '<i class="fas fa-file-excel"></i> Excel',
                    exportOptions: {
                        columns: ':visible'
                    }
                },
                { 
                    extend: "pdf", 
                    className: "btn btn-danger border-0", 
                    text: '<i class="fas fa-file-pdf"></i> PDF',
                    exportOptions: {
                        columns: ':visible'
                    }
                },
                { 
                    extend: "print", 
                    className: "btn btn-secondary border-0", 
                    text: '<i class="fas fa-print"></i> Print',
                    exportOptions: {
                        columns: ':visible'
                    }
                },
            ],
            "destroy": true,
            "pageLength": 10,
            "processing": true,
            "serverSide": true,
            "responsive": false,
            "scrollX": false,
            "scrollCollapse": false,
            "scrollY": '50vh',
            "ajax": {
                "url": BASE_URL + "/api/v1/sales_invoices_datatables",
                "headers": {
                    'Authorization': TOKEN,
                    'company-id': COMPANY_ID
                },
                "dataType": "json",
                "type": "POST",
                "data": (d) => {
                    d.filter = {
                        branch_id: $('#input-filter-branch_id').val(),
                        warehouse_id: $('#input-filter-warehouse_id').val(),
                        created_by: '{{ !config('user_companies.is_supervisor') && !config('user_companies.details')->hasRole('SuperAdmin') ? config('user_companies.id') : "" }}'
                    }
                }
            },
            "columns": [
                {
                    data: 'id',
                    name: 'id',
                    width: '5%',
                    "visible": false
                },
                {
                    data: 'date',
                    name: 'date',
                    render: function (data, type, row) {
                        if (data) {
                            return moment(data).format('DD MMM YYYY');
                        }

                        return '-';
                    }
                },
                {
                    data: 'ref_number',
                    name: 'ref_number',
                    render: function (data, type, row) {
                        if (data) {
                            return data;
                        } else if (row['sales_order_number']) {
                            return row['sales_order_number'];
                        } else if (row['is_from_sales_delivery'] == 1) {
                            return '<span class="badge badge-info">{{ __('language.delivery') }}</span>'
                        }

                        return '-';
                    }
                },
                {
                    data: 'customer_name',
                    name: 'customer_name'
                },
                {
                    data: 'created_at',
                    name: 'created_at',
                    render: (data, type, row) => {
                        return moment(data).format('DD MMM YYYY H:mm:ss') + ' Oleh ' + row.created_by_name;
                    }
                },
                {
                    data: 'branch_name',
                    name: 'branch_name'
                },
                {
                    data: 'warehouse_name',
                    name: 'warehouse_name'
                },
                {
                    data: 'total',
                    name: 'total',
                    render: function (data, type, row) {
                        if (data) {
                            return parseFloat(data).toLocaleString('en')
                        } else {
                            return 0
                        }
                    }
                },
                {
                    data: 'status',
                    name: 'status',
                    render: function (data, type, row) {
                        if (row.is_need_sync) {
                            return '<span class="badge badge-label-danger">Belum Sinkron</span>'
                        } else {
                            return '<span class="badge badge-label-success">Sinkron</span>'
                        }
                    }
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    className: 'text-end'
                }
            ],
            "columnDefs": [
                {
                    targets: '_all',
                    orderSequence: ['asc', 'desc']
                }
            ],
            "order": [0, 'desc'],
        });
    }

    const transactionDetailTableRender = (data) => {
        transactionDetailDt = new DataTable('#transaction-detail-table', {
                paging: false,
                paging: false,
                info: false,
                data: data,
                columns: [
                    {
		            	className: 'dt-control',
		            	orderable: false,
		            	data: null,
		            	defaultContent: ''
		            },
                    { data: 'product_name' },
                    { data: 'qty' },
                    { data: 'unit_name' },
                    { data: 'unit_price', render: (data, type, row) => {
                        return parseFloat(data)?.toLocaleString('en')
                    } },
                    { data: 'subtotal',     render: (data, type, row) => {
                            const qty = parseFloat(row.qty) || 0;
                            const unit_price = parseFloat(row.unit_price) || 0;
                                        
                            const gross_amount = qty * unit_price;
                                        
                            let discount = 0;
                                        
                            if (row.discount_type === 'percentage') {
                                discount = gross_amount * (parseFloat(row.discount_percentage) || 0) / 100;
                            } else {
                                discount = parseFloat(row.discount_amount) || 0;
                            }
                        
                            const tax = gross_amount * (parseFloat(row.tax_percentage) || 0) / 100;
                        
                            const subtotal = gross_amount - discount + tax;
                        
                            return subtotal.toLocaleString('en');
                        }
                    }
                ],
                order: [[1, 'asc']]
            });

        transactionDetailDt.on('click', 'tbody td.dt-control', function (e) {
        	let tr = e.target.closest('tr');
        	let row = transactionDetailDt.row(tr);
                
        	if (row.child.isShown()) {
        		row.child.hide();
        	}
        	else {
        		// Open this row
        		row.child(transactionRowExpandHTML(row.data())).show();
        	}
        });
    }

    const transactionRowExpandHTML = (data) => {

        const {
            note = '',
            discount_percentage = 0,
            discount_amount = 0,
            discount_type = 'amount',
            tax_percentage = null,
            tax_name = ''
        } = data

	    return (
            '<p class="mb-1">Note: '+note+'</p>'+
            '<p class="mb-1">Discount: '+( discount_type == 'percentage' ? (discount_percentage+'%') : parseFloat(discount_amount)?.toLocaleString('en') )+'</p>'+
            '<p class="mb-1">Tax: '+( tax_percentage ? parseFloat(tax_percentage)?.toLocaleString('en')+'%' : 'Tidak ada')+'</p>'
	    );
    }

    $(document).on('click',  '#detail-data', function(e) {
        e.preventDefault();

        const dataId = $(this).data('id');

        $.ajax({
            url: BASE_URL + "/api/v1/sales_invoices/"+dataId,
            type: 'GET',
            headers: {
                'Authorization': TOKEN,
                'company-id': COMPANY_ID
            },
            beforeSend: () => {
                transactionDetailDt?.destroy();
                showLoadingAlert()
            },
            dataType: 'JSON',
            success: function(res, textStatus, jqXHR) {
                $('#detail-number').html(res.number ?? '-');
                $('#detail-ref_number').html(res.ref_number ?? '-');
                $('#detail-date').html(res.date ? moment(res?.date).format('DD MMM YYYY') : '-');
                $('#detail-branch_name').html(res.branch_name ?? '-');
                $('#detail-customer_name').html(res.customer_name ?? '-');
                $('#detail-warehouse_name').html(res.warehouse_name ?? '-');
                $('#detail-project_name').html(res.project_name ?? '-');
                $('#detail-currency_name').html(res.currency_name ?? '-');
                $('#detail-is_need_sync-status').html(parseInt(res.is_need_sync) ? '<div class="badge badge-label-danger">Belum Sinkron</div>' : '<div class="badge badge-label-success">Sinkron</div>');
                $('#detail-subtotal').html(res.subtotal ? parseFloat(res.subtotal)?.toLocaleString('en') : 0);
                $('#detail-discount').html(parseFloat(res.discount_amount) > 0 ? (res.discount_type == 'percentage' ? parseFloat(res.discount_amount)?.toLocaleString('en')+'%' : parseFloat(res.discount_amount)?.toLocaleString('en')) : 0);
                $('#detail-total').html(res.total ? parseFloat(res.total)?.toLocaleString('en') : 0);
                $('#detail-total_payment').html(res.total_payment ? parseFloat(res.total_payment)?.toLocaleString('en') : 0);
                $('#detail-total_change').html(res.total_change ? parseFloat(res.total_change)?.toLocaleString('en') : 0);
                $('#detail-modal').modal('show')
                transactionDetailTableRender(res.sales_invoice_details);
                
                Swal.close();
            },
            error: generalAjaxErrorHandler
        });
    });

    getBranchSearch({
        element: '#input-filter-branch_id',
        filter: 'ids='+branchIds?.join(','),
        selected_val_object: {
            id: '{{ config('local_user_settings.branch_id_selected') }}',
            text: '{{ config('local_user_settings.branch_code_selected') }} | {{ config('local_user_settings.branch_name_selected') }}',
        },
        width: '250px'
    });

    getWarehouseSearch({
        element: '#input-filter-warehouse_id',
        filter: 'ids='+warehouseIds?.join(','),
        selected_val_object: {
            id: '{{ config('local_user_settings.warehouse_id_selected') }}',
            text: '{{ config('local_user_settings.warehouse_code_selected') }} | {{ config('local_user_settings.warehouse_name_selected') }}',
        },
        width: '250px'
    });

    $(document).on('select2:select', '#input-filter-branch_id', function() {
        drawDatatable();
    });

    $('#input-filter-branch_id').trigger('select2:select')

</script>
@endsection