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
                    <table id="main-table" class="table">
                        <thead>
                          <tr>
                            <th></th>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Satuan</th>
                            <th>Harga Jual</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                          </tr>
                        </thead>
                    </table>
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
        drawDatatable()
        function drawDatatable() {
            
            $("#main-table").addClass('nowrap').DataTable({
                dom:
                "<'row mb-3'<'col-md-6'B><'col-md-6'f>>" +
                "<'row'<'col-12'tr>>" +
                "<'row mt-3'<'col-md-5'i><'col-md-4'p><'col-md-3 text-end'l>>",
                buttons: [
                    { extend: "copy",  className: "btn btn-warning border-0", text: '<i class="fas fa-clipboard"></i> Copy',  exportOptions: { columns: ':visible' } },
                    { extend: "csv",   className: "btn btn-info border-0",    text: '<i class="fas fa-file-csv"></i> CSV',    exportOptions: { columns: ':visible' } },
                    { extend: "excel", className: "btn btn-success border-0", text: '<i class="fas fa-file-excel"></i> Excel',exportOptions: { columns: ':visible' } },
                    { extend: "pdf",   className: "btn btn-danger border-0",  text: '<i class="fas fa-file-pdf"></i> PDF',   exportOptions: { columns: ':visible' } },
                    { extend: "print", className: "btn btn-primary border-0", text: '<i class="fas fa-print"></i> Print',    exportOptions: { columns: ':visible' } },
                ],
                "destroy": true,
                "pageLength": 10,
                "processing": true,
                "serverSide": true,
                "responsive": true,
                "scrollX": false,
                "scrollCollapse": false,
                "scrollY": '50vh',
                "ajax": {
                    "url": BASE_URL + "/api/v1/products_datatables",
                    "headers": { 'Authorization': TOKEN, 'company-id': COMPANY_ID },
                    "dataType": "json",
                    "type": "POST",
                },
                "columns": [
                    { data: 'id', name: 'id', width: '5%', "visible": false },
                    {
                        data: 'code',
                        name: 'code',
                        render: function (data, type, row) {
                            // return `<a href="/produk/${row.id}" class="text-info fw-semibold" data-bs-toggle="offcanvas" data-bs-target="#offcanvasRight" aria-label="Toggle Switcher">${data}</a>`;
                            return data;
                        }
                    },
                    {
                        data: 'name',
                        name: 'name',
                        render: function (data, type, row) {
                            let html = '<div>' + data + '</div>';

                            if (row.product_variants && row.product_variants.length > 0) {
                                row.product_variants.forEach(function(variant) {
                                    if (variant.variant_options) {
                                        html += '<span class="badge bg-info me-1">' + variant.variant_options.value + '</span>';
                                    }
                                });
                            }

                            return html;
                        }
                    },
                    { data: 'category_name', name: 'category_name' },
                    {
                        data: 'unit_name',
                        name: 'unit_name',
                    },
                    {
                        data: 'sale_price',
                        name: 'sale_price',
                        render: function (data) {
                            if (!data) return 0;
                            return parseFloat(data).toLocaleString('en');
                        }
                    },
                    {
                        data: 'qty_on_hand',
                        name: 'qty_on_hand',
                        className: 'text-end',
                        render: function (data, type, row) {
                            if (!row.is_control_stock || row.is_control_stock == 0) {
                                return 'Tidak ada kontrol stok';
                            }

                            return parseFloat(data)?.toLocaleString('en');
                        }
                    },
                    { data: 'action', name: 'action', orderable: false, className: 'text-end' }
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

        
</script>
@endsection