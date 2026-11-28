<div class="modal fade" id="redeem-modal" tabindex="-1" aria-labelledby="redeemModalLabel">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="redeem-modal-title">Penukaran Poin</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 d-flex flex-column">
                    <div class="p-0">
                        <div class="w-100 h-100 p-4 bg-info-subtle">
                            <div class="d-flex gap-4">
                                <div class="p-2 bg-white rounded-3 text-center" style="border: 1px solid var(--bs-info);">
                                    <h6 style="font-size: 8px" class="fw-bold text-info mb-0">TOTAL POINT</h6>
                                    <h3 class="fw-bold text-body mb-0" id="redeem-total-point-placeholder"></h3>
                                </div>
                                <div class="align-self-center flex-1">
                                    <h5 class="mb-0" id="redeem-customer-name-placeholder">John Doe</h5>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0 text-body-secondary" id="redeem-contact-group-name-placeholder">Gold Member</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- <div class="w-100 py-2 px-4 d-flex" style="background-color: rgba(var(--bs-warning-rgb), 0.15); color: var(--bs-warning);">
                            <p class="m-0" style="font-size: 12px">Mendapatkan total diskon sebesar 120,000 dari penggunaan 12 poin</p>
                        </div> --}}
                    </div>
                    <div class="w-100 h-100 p-4">
                        <div class="nav nav-pills" id="exchange-point-type-tabs" role="tablist">
                            <a class="nav-item nav-link active" id="exchange-point-discount-tab-toggle" data-bs-toggle="tab" href="#exchange-point-discount-tab" aria-selected="true" role="tab">Diskon</a>
                            <a class="nav-item nav-link" id="exchange-point-product-tab-toggle" data-bs-toggle="tab" href="#exchange-point-product-tab" aria-selected="false" tabindex="-1" role="tab">Produk</a>
                        </div>
                        <div class="tab-content flex-fill d-flex flex-column" id="exchange-point-discount-tab-content">
                            <div class="tab-pane fade show active" id="exchange-point-discount-tab" role="tabpanel" aria-labelledby="#exchange-point-discount-tab">
                                <div class="mt-3">
                                    <h6 class="mb-2">Tukar Jadi Diskon</h6>
                                    <label for="#" class="form-label">Jumlah Poin</label>
                                    <input type="text" class="form-control form-control-lg mb-3" id="input-point">
                                    <input type="hidden" id="input-discount-point">
                                    <div class="row w-100 mx-0" id="reward-point-discount">
                                        {{-- <div class="col-3">
                                            <div class="card border discount-reward-point-card">
                                                <div class="card-body p-2">
                                                    <h1 class="mb-0 text-center">10</h1>
                                                    <p class="mb-0 text-center">Point</p>
                                                    <p class="mb-0 text-center" style="font-size: 9px">Rp 200,000</p>
                                                    <p class="mb-0 text-center" style="font-size: 9px">Max: 400,000</p>
                                                </div>
                                            </div>
                                        </div> --}}
                                    </div>
                                    <div id="reward-point-pagination" class="d-flex justify-content-center mt-2"></div>
                                </div>
                            </div>
                        </div>
                        <div class="tab-content flex-fill d-flex flex-column" id="exchange-point-product-tab-content">
                            <div class="tab-pane" id="exchange-point-product-tab" role="tabpanel" aria-labelledby="#exchange-point-product-tab">
                                <div class="d-flex flex-column gap-2 mt-3 overflow-y-auto" style="max-height: 400px;" id="exchange-point-product-list">
                                    {{-- <div class="card border m-0 pe-auto">
                                        <div class="card-body" style="padding: .75rem;">
                                            <div class="d-flex justify-content-between mb-1">
                                                <h6 class="mb-0">Product Name</h6>
                                            </div>
                                            <div class="d-flex justify-content-between mb-1">
                                                <p class="m-0">CODE-0001</p>
                                            </div>
                                            <div class="d-flex justify-content-between mb-1">
                                                <p class="m-0">variant, variant 2</p>
                                            </div>
                                        </div>
                                    </div> --}}
                                </div>
                            </div>
                        </div>
                        {{-- <div class="flex-fill row">
                            <div class="col-12">
                                <div class="row mb-3 overflow-auto" id="point-toggle-container" style="--bs-gutter-x: 8px; --bs-gutter-y: 8px; max-height: 150px">
                                </div>
                            </div>
                        </div> --}}
                    </div>
                    {{-- <div class=" p-0">
                        <div class="w-100 p-4 h-100">
                            <h5 class="mb-3">Tukar Jadi Diskon</h5>
                            <div class="h-40 overflow-x-hidden overflow-y-auto" id="reward-point-product-item-wrapper">
                                <div class="row h-100" style="--bs-gutter-x: 16px; --bs-gutter-y: 16px" id="reward-point-product-item-container">
                                    <div class="col-6">
                                        <div class="reward-point-product-item">
                                            <h6 class="name-placeholder">Product 1</h6>
                                            <h6 class="total-point-placeholder">100 Poin</h6>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div> --}}
            </div>
            <div class="modal-footer">
                <div class="d-flex gap-3 w-100 justify-content-end">
                    <button type="button" class="btn btn-danger btn-shortcut" style="justify-content: center" data-bs-dismiss="modal">Batal <span class="shortcut-text-info" style="padding: 0.25rem 0.5rem !important">Esc</span></button>
                    <button type="button" class="btn btn-success btn-shortcut" style="justify-content: center" id="submit-redeem-toggle">Pilih <span class="shortcut-text-info" style="padding: 0.25rem 0.5rem !important">Enter</span></button> 
                </div>
            </div>
        </div>
    </div>
</div>