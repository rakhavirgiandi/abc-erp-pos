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
                <h5>{{ $title }}</h5>
                <form id="main-form">
                    <div class="mb-3">
                        <label for="#" class="form-label">Padding</label>
                        <div class="row">
                            <div class="col-6 col-md-3">
                                <div class="input-group">
                                    <input type="number" name="receipts[layouts][padding][top]" class="form-control" placeholder="Top" value="{{ localSettings('receipts.layouts.padding.top', 0) }}">
                                    <span class="input-group-text">mm</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="input-group">
                                    <input type="number" name="receipts[layouts][padding][right]" class="form-control" placeholder="Right" value="{{ localSettings('receipts.layouts.padding.right', 0) }}">
                                    <span class="input-group-text">mm</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="input-group">
                                    <input type="number" name="receipts[layouts][padding][bottom]" class="form-control" placeholder="Bottom" value="{{ localSettings('receipts.layouts.padding.bottom', 0) }}">
                                    <span class="input-group-text">mm</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="input-group">
                                    <input type="number" name="receipts[layouts][padding][left]" class="form-control" placeholder="Left" value="{{ localSettings('receipts.layouts.padding.left', 0) }}">
                                    <span class="input-group-text">mm</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="#">Gunakan data cabang pada header?</label>
                        <div class="form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_use_branch_in_header_receipt" {{ localSettings('receipts.header.data', false) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_use_branch_in_header_receipt">{{ localSettings('receipts.header.data', false) ? 'YA' : 'TIDAK' }}</label>
                        </div>
                    </div>
                </form>
                <div class="w-100 d-flex justify-content-end gap-1">
                    <button type="button" id="print-test-button" class="btn btn-lg btn-success">Print Test</button>
                    <button type="button" id="submit-button" class="btn btn-lg btn-primary">Simpan</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
    $(function () {
        $(document).on('change', '#is_use_branch_in_header_receipt', function () {
            if ($(this).is(':checked')) {
                $('label[for=is_use_branch_in_header_receipt]').html('YA')
            } else {
                $('label[for=is_use_branch_in_header_receipt]').html('TIDAK')
            }
        });
    });

    $(document).on('submit', '#main-form', function (e) {
        e.preventDefault();
        var formData = new FormData(this);
        
        const endpoint = BASE_URL + '/api/config/post';

        if($('#is_use_branch_in_header_receipt').is(':checked')) {
            formData.set('receipts[header][data]', true);
        } else {
            formData.set('receipts[header][data]', false);
        }

        $.ajax({
            type: 'POST',
            url: endpoint,
            headers: { 
                'Authorization': TOKEN,
                'company-id': COMPANY_ID
            },
            data: formData,
            cache: false,
            contentType: false,
            processData: false,
            dataType: 'json',
            beforeSend: function() {
                showLoadingAlert();
            },
            success: function(res) {
                Swal.close();
                showAlertOnSubmit(res, '', '', '');
            },
            error: generalAjaxErrorHandler
        });
    });

    $(document).on('click', '#submit-button', function () {
        $('#main-form').trigger('submit');
    });

    $(document).on('click', '#print-test-button', function() {
        $.ajax({
            type: 'post',
            url: BASE_URL+'/api/v1/pos/print-receipts/dummy',
            "headers": {
                'Authorization': TOKEN,
                'company-id': COMPANY_ID
            },
            "data": {
                "paper_size": '{{ localSettings('printer.paper_size') }}'
            },
            error: generalAjaxErrorHandler,
        });
    })

</script>
@endsection