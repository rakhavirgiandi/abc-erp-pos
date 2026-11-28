<div class="card">
    <div class="card-body px-5">
        <div class="d-flex flex-column gap-1 menu">
            <a href="{{ url('/admin/settings/general') }}"
                class="btn btn-text-light menu-item text-start {{ request()->is('admin/settings/general') ? 'active' : '' }}">
                <i class="ti ti-world-cog fs-5"></i> General
            </a>
            <a href="{{ url('/admin/settings/printer') }}"
                class="btn btn-text-light menu-item text-start {{ request()->is('admin/settings/printer') ? 'active' : '' }}">
                <i class="ti ti-printer fs-5"></i> Printer
            </a>
            <a href="{{ url('/admin/settings/receipt') }}"
                class="btn btn-text-light menu-item text-start {{ request()->is('admin/settings/receipt') ? 'active' : '' }}">
                <i class="ti ti-receipt fs-5"></i> Kwitansi
            </a>
        </div>
    </div>
</div>