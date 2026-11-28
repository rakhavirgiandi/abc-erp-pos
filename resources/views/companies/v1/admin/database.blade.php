@extends('companies.v1.layouts.main')

@section('title', $title)

@section('style')
<link rel="stylesheet" href="{{ asset('assets/libs/simplebar/simplebar.min.css')}}">
@endsection

@section('content')
    <div class="card w-100">
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-md-12">
                    <div class="mb-3">
                        <label for="input-export" class="form-label">Export</label>
                        <br>
                        <button type="button" class="btn btn-primary" id="export-button">Export Database</button>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="mb-3">
                        <label for="input-import-file" class="form-label">Import</label>
                        <div class="input-group mb-3">
                            <input type="file" id="input-import-file" class="form-control">
                            <button type="button" class="btn btn-primary" id="import-submit-button">Import</button>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="reset-input">
                            <label class="form-check-label" for="reset-input">Reset</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
<script>
    $(function() {
        $(document).on('click',  '#export-button', function () {
            $.ajax({
                url: BASE_URL + '/database_export',
                type: "POST",
                data: { _token: "{{ csrf_token() }}" },
                xhrFields: { responseType: 'blob' },
                headers: {
                    'Authorization': TOKEN,
                    'company-id': COMPANY_ID
                },
                beforeSend: function () {
                    showLoadingAlert();
                },
                success: function (blob, status, xhr) {
                    Swal.close()
                    const cd = xhr.getResponseHeader('Content-Disposition') || '';
                    const match = cd.match(/filename="?([^"]+)"?/);
                    const filename = match ? match[1] : 'sales_backup.sql';

                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    URL.revokeObjectURL(url);
                },
            });
        });
    })
</script>
@endsection