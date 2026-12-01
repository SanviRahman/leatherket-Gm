@extends('layouts.app')
@section('content')
<div class="row"><div class="col-12"><div class="card"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h4 class="page-title mb-2">Total <span class="total">0</span> Product Stock</h4>
        <a href="{{ route('admin.purchase.index') }}" class="btn btn-blue btn-sm mb-2"><i class="mdi mdi-plus-circle mr-1"></i>Add New Purchase</a>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="table-responsive"><table id="stockTable" class="table table-centered table-hover" width="100%">
        <thead class="thead-light"><tr><th>Product Code</th><th>Product Name</th><th>In a Stock</th><th>Available Stock</th><th>Actions</th></tr></thead>
    </table></div>
</div></div></div></div>
@endsection
@push('js')
<script>
$(function () {
    var token = @json(csrf_token());
    var editUrl = @json(route('admin.stock.edit', ['stock' => '__STOCK_ID__']));
    var deleteUrl = @json(route('admin.stock.destroy', ['stock' => '__STOCK_ID__']));
    var table = $('#stockTable').DataTable({
        ajax: @json(route('admin.stock.show', ['stock' => 'show'])),
        pageLength: 50,
        ordering: false,
        columns: [
            {data: 'productCode', render: $.fn.dataTable.render.text()},
            {data: 'productName', render: $.fn.dataTable.render.text()},
            {data: 'purchase'},
            {data: 'stock'},
            {data: null, searchable: false, render: function (data, type, row) {
                return '<a href="' + editUrl.replace('__STOCK_ID__', encodeURIComponent(row.id)) + '" class="btn btn-primary btn-sm mr-1">Manage</a>' +
                    '<button type="button" class="btn btn-danger btn-sm lk-stock-delete">Delete</button>';
            }}
        ],
        initComplete: function () { $('.total').text(this.api().rows().count()); }
    });
    $('#stockTable').on('click', '.lk-stock-delete', function () {
        var row = table.row($(this).closest('tr')).data();
        if (!row || !window.confirm('Delete unused stock record for ' + row.productName + '? This is allowed only without history or quantity.')) return;
        $.ajax({
            url: deleteUrl.replace('__STOCK_ID__', encodeURIComponent(row.id)), type: 'POST',
            data: {_token: token, _method: 'DELETE'},
            success: function (response) { alert(response.message); table.ajax.reload(null, false); },
            error: function (xhr) { alert((xhr.responseJSON && xhr.responseJSON.message) || 'Unable to delete stock.'); }
        });
    });
});
</script>
@endpush
