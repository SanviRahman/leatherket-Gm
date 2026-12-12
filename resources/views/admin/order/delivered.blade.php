@extends('layouts.app')

@push('css')
    <link href="{{asset('libs/flatpickr/flatpickr.min.css')}}" rel="stylesheet" type="text/css"/>
    <link href="{{asset('libs/select2/select2.min.css')}}" rel="stylesheet" type="text/css"/>
@endpush

@section('content')

    <div class="row">
        <div class="col-md-6 col-xl-2">
            <a href="{{ url('admin/order/status/Delivered')}}">
                <div class="widget-rounded-circle card-box order pt-1 pb-1">
                    <div class="row">
                        <div class="col-12">
                            <div class="float-left">
                                <h3 class="text-dark mt-1 mb-0">
                                    <span id="delivered" data-plugin="counterup">0</span>
                                </h3>
                                <p class="text-muted mb-1 text-truncate">Delivered</p>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        
        <div class="col-md-6 col-xl-2">
            <a href="{{ url('admin/order/status/Customer On Hold')}}">
                <div class="widget-rounded-circle card-box order pt-1 pb-1">
                    <div class="row">
                        <div class="col-12">
                            <div class="float-left">
                                <h3 class="text-dark mt-1 mb-0">
                                    <span id="customerOnHold" data-plugin="counterup">0</span>
                                </h3>
                                <p class="text-muted mb-1 text-truncate">Customer On Hold</p>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-6 col-xl-2">
            <a href="{{ url('admin/order/status/Customer Confirm')}}">
                <div class="widget-rounded-circle card-box order pt-1 pb-1">
                    <div class="row">
                        <div class="col-12">
                            <div class="float-left">
                                <h3 class="text-dark mt-1 mb-0">
                                    <span id="customerConfirm" data-plugin="counterup">0</span>
                                </h3>
                                <p class="text-muted mb-1 text-truncate">Customer Confirm</p>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-6 col-xl-2">
            <a href="{{ url('admin/order/status/Request to Return')}}">
                <div class="widget-rounded-circle card-box order pt-1 pb-1">
                    <div class="row">
                        <div class="col-12">
                            <div class="float-left">
                                <h3 class="text-dark mt-1 mb-0">
                                    <span id="requestToReturn" data-plugin="counterup">0</span>
                                </h3>
                                <p class="text-muted mb-1 text-truncate">Request to Return</p>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-6 col-xl-2">
            <a href="{{ url('admin/order/status/Paid')}}">
                <div class="widget-rounded-circle card-box order pt-1 pb-1">
                    <div class="row">
                        <div class="col-12">
                            <div class="float-left">
                                <h3 class="text-dark mt-1 mb-0">
                                    <span id="paid" data-plugin="counterup">0</span>
                                </h3>
                                <p class="text-muted mb-1 text-truncate">Paid</p>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-6 col-xl-1">
            <a href="{{ url('admin/order/status/Return')}}">
                <div class="widget-rounded-circle card-box order pt-1 pb-1">
                    <div class="row">
                        <div class="col-12">
                            <div class="float-left">
                                <h3 class="text-dark mt-1 mb-0">
                                    <span id="return" data-plugin="counterup">0</span>
                                </h3>
                                <p class="text-muted mb-1 text-truncate">Return</p>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-6 col-xl-1">
            <a href="{{ url('admin/order/status/Lost')}}">
                <div class="widget-rounded-circle card-box order pt-1 pb-1">
                    <div class="row">
                        <div class="col-12">
                            <div class="float-left">
                                <h3 class="text-dark mt-1 mb-0">
                                    <span id="lost" data-plugin="counterup">0</span>
                                </h3>
                                <p class="text-muted mb-1 text-truncate">Lost</p>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-md-4">
                            <h4 class="page-title mt-0 d-inline">Total <span class="total">0</span> Orders </h4>
                            <a href="{{route('admin.orderTrashList')}}" class="btn btn-danger btn-xs">Trash</a>
                            <button type="button"
                                    class="btn btn-danger btn-all-delete btn-xs waves-effect waves-light ml-2"><i
                                    class="fas fa-trash mr-1"></i> Delete All
                            </button>
                            <button class="btn btn-danger btn-xs waves-effect waves-light ml-2" id="deleteButton">Delete Selected</button>
                        </div>
                        <div class="col-md-8">
                            <div class="text-md-right">
                                <button type="button"
                                        class="btn btn-warning btn-sync btn-xs waves-effect waves-light ml-2 float-right">
                                    <i class="fas fa-sync fa-spin mr-1"></i> Sync Order
                                </button>
                                <div class="btn-group dropdown ml-2 float-right">
                                    <a href="javascript: void(0);"
                                       class="table-action-btn dropdown-toggle arrow-none btn bg-info btn-xs"
                                       data-toggle="dropdown" aria-expanded="false"><i
                                            class="fas fa-thumbtack mr-1"></i> Change Status</a>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item btn-change-status" data-status="Delivered" href="#">Delivered</a>
                                        <a class="dropdown-item btn-change-status" data-status="Customer Confirm"
                                           href="#">Customer Confirm</a>
                                        <a class="dropdown-item btn-change-status" data-status="Paid" href="#">Paid</a>
                                        <a class="dropdown-item btn-change-status" data-status="Return"
                                           href="#">Return</a>
                                        <a class="dropdown-item btn-change-status" data-status="Lost" href="#">Lost</a>
                                    </div>
                                </div>

                                <div class="btn-group dropdown ml-2 float-right">
                                    <a href="javascript: void(0);"
                                       class="table-action-btn dropdown-toggle arrow-none btn bg-success btn-xs"
                                       data-toggle="dropdown" aria-expanded="false"><i
                                            class="fas fa-user-check mr-1"></i> Assign User</a>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <?php
                                        use App\User;
                                        $users = DB::table('users')->where([
                                            ['status', 'like', 'Active'],
                                            ['role_id', '=', '2']
                                        ])->inRandomOrder()->get();
                                        ?>
                                        @foreach($users as $user)
                                            <a class="dropdown-item btn-assign-user" data-id="{{$user->id}}"
                                               href="#">{{$user->name}}</a>
                                        @endforeach
                                    </div>
                                </div>
                               
                                <a href="{{url('admin/order/create')}}"
                                   class="btn btn-primary btn-add btn-xs waves-effect waves-light float-right"><i
                                        class="fas fa-plus mr-1"></i> Add New Order
                                </a>
                                <select class="btn btn-info btn-xs waves-effect waves-light mr-2 float-right" id="exportSelect">
                                    <option value="">Select Export Type</option>
                                    <option value="steadfast">Steadfast Export</option>
                                    <option value="pathao">Pathao Export</option>
                                    <option value="redex">Redex Export</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="">
                        <table class="table table-centered table-striped" id="orderTable"
                               style="width: 100%;" data-status="<?php echo isset($status) == '' ? "all" : $status; ?>">
                            <thead>
                            <tr>
                                <th></th>
                                <th>Invoice ID</th>
                                <th>Name</th>
                                <th>Products</th>
                                <th>Total</th>
                                <th>Courier</th>
                                <th>Order Date</th>
                                <th>Status</th>
                                <th>Memo</th>
                                <th>User</th>
                                <th class="hidden-sm">Action</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot>
                            <tr>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div> <!-- end card-body-->
            </div> <!-- end card-->
        </div> <!-- end col -->
    </div>
    <div class="modal fade bs-example-modal-lg" id="edit-order" aria-hidden="true">
        <div class="modal-dialog modal-full">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="myLargeModalLabel">Edit Order</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
                </div>
                <div class="modal-body">

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" id="submit" class="btn btn-primary">Save</button>
                    @csrf
                </div>
            </div>
        </div>
    </div>

@endsection

@push('js')
    <script src="{{asset('libs/flatpickr/flatpickr.min.js')}}"></script>
    <script src="{{asset('libs/select2/select2.min.js')}}"></script>

    <script>

        $(document).ready(function () {

            highlightRows();
            function highlightRows() {
                
                // Get all rows in the table
                var rows = document.querySelectorAll('tr');
                
                // Loop through each row
                rows.forEach(function (row) {
                    // Check if the row contains a div with the 'highlight' class
                    if (row.querySelector('div.highlight')) {
                        row.style.backgroundColor = '#F9F3D7';
                    }
                    if (row.querySelector('div.custom')) {
                        row.style.backgroundColor = '#DFF0D8';
                    }
                });
                setTimeout(highlightRows, 100);
            }
            var table = $("#orderTable").DataTable({
                ajax: {
                    url: "{{url('admin/order/show')}}?status=" + $('#orderTable').attr('data-status'),
                },
                ordering: false,
                processing: true,
                serverSide: true,
                pageLength: 50,
                rowId: 'id',
                select: true,
                columnDefs: [
                    {
                        targets: 0,
                        checkboxes: {
                            selectRow: true
                        }
                    },
                ],
                columns: [
                    {data: 'id',searchable:false},
                    {data: 'invoice',width: "10%",searchable:false},
                    {data: 'customerInfo',width: "5%",searchable:false},
                    {data: "products",width: "15%",searchable:false},
                    {data: "subTotal",width: "5%",searchable:false},
                    {data: "courierName",width: "10%",searchable:false},
                    {
                        data: null,
                        width: "10%",
                        searchable:false,
                        render: function (data) {
                            if(data.status === 'Delivered' || data.status === 'Customer Confirm'  ){
                                return data.deliveryDate;
                            }else if (data.status === 'Paid' || data.status === 'Return' || data.status === 'Lost'){
                                return data.completeDate;
                            }else{
                                return  data.orderDate;
                            }
                        }
                        
                    },
                    {
                        data: null,
                        width: "15%",
                        searchable:false,
                        render: function (data) {
                                return  data.statusButton+'<br>'+data.notification;
                        }
                    },
                    {data: 'memo',className:'memo',width: "10%",searchable:false},
                    {data: "name",searchable:false},
                    {data: "action",searchable:false}
                ],
                language: {
                    paginate: {
                        previous: "<i class='fas fa-chevron-left'>",
                        next: "<i class='fas fa-chevron-right'>"
                    },
                    processing: '<i class="fa fa-spinner fa-spin fa-3x fa-fw"></i><span class="sr-only">Loading...</span> '
                },
                initComplete: function (settings, json) {
                    loadcountOrders();
                   
                    $(".dataTables_paginate > .pagination").addClass("pagination-sm")
                },
                footerCallback: function () {
                    var api = this.api();
                    var numRows = api.rows().count();
                    $('.total').empty().append(numRows);

                    var intVal = function (i) {
                        return typeof i === "string" ? i.replace(/[\$,]/g, "") * 1 : typeof i === "number" ? i : 0;
                    };
                    pageTotal = api.column(4, {page: "current"}).data().reduce(function (a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);
                    $(api.column(4).footer()).html(pageTotal + " Tk");
                }
            });

                        

        $('#orderTable thead th').each(function () {
            var title = $(this).text();
            if(title != 'Status'
            && title != ''
            && title != 'Action'
            && title != 'Products'
            && title != 'Total'
            && title != 'Notes'){
                // console.log(title);
                if(title == 'Order Date'){
                    $(this).html(' <input type="text" class="form-control datepicker" placeholder="Date" />');
                }
                if(title == 'Courier'){
                    $(this).html(' <select type="text" class="form-control courierID"  placeholder="Courier" ></select>');
                }
                if(title == 'User'){
                    $(this).html(' <select type="text" class="form-control" id="userID" placeholder="User" ></select>');
                }
                if(title == 'Invoice ID'){
                    $(this).html(' <input type="text" class="form-control" placeholder="User ID" />');
                }
                if(title == 'Name'){
                    $(this).html(' <input type="text" class="form-control" placeholder="Customer Phone" />');
                }
                if(title == 'Memo'){
                    $(this).html(' <input type="text" class="form-control" placeholder="Memo" />');
                }
                
            }
        });

$(".datepicker").flatpickr({
    enableTime: true,          // Enable time picker
    dateFormat: "d-m-y h:i K", // Format for the output value (12-hour format with AM/PM)
    time_24hr: false,          // Use 12-hour format (AM/PM)
    minuteIncrement: 1,        // Allow minute increment
    defaultDate: new Date(),   // Optional: set default date to now
});

        $("#userID").select2({
                placeholder: "Select a User",
                allowClear:true,
                ajax: {
                    url:'{{url('admin/order/users')}}',
                    processResults: function (data) {
                        var data = $.parseJSON(data);
                        return {
                            results: data
                        };
                    }
                }
        });

        $(".courierID").select2({
                placeholder: "Select a Courier",
                allowClear:true,
                ajax: {
                    url: '{{url('admin/order/courier')}}',
                    processResults: function (data) {
                        var data = $.parseJSON(data);
                        return {
                            results: data
                        };
                    }
                }
        });


            table.columns().every(function () {
                var table = this;
                $('input', this.header()).on('keyup change', function () {
                    if (table.search() !== this.value) {
                        table.search(this.value).draw();
                    }
                });

                $('select', this.header()).on('change', function () {
                if (table.search() !== this.value) {
                	   table.search(this.value).draw();
                    }
                });

            });
            $(document).on("click", "table td.memo", function(event) {
                if (+$(this).html() >= 0 || $(this).html() === "") {
                    var memo = $(this).html();
                    var html = '<input type="text" value="' + memo + '" id="memo">';
                    $(this).html(html);
                }
            });
            $(document).on("focusout", "input#memo", function(e) {
                const orderID = $(this).parent("td").parent("tr");
                const memo = $(this).val();
                const id = orderID[0].id;
                    jQuery.ajax({
                        type: "get",
                        url: "{{url('admin/order/memoUpdate')}}",
                        contentType: "application/json",
                        data: {
                            memo: memo,
                            id: id
                        },
                        success: function(response) {
                            var data = JSON.parse(response);
                            if (data["status"] === "success") {
                                table.ajax.reload();
                                toastr.success(data["message"]);
                            } else {
                                table.ajax.reload();
                                toastr.error(data["message"]);
                            }
                        }
                    });
            });
            function loadcountOrders() {
                $.ajax({
                    type: "get",
                    url: "{{url('admin/order/countOrders')}}",
                    contentType: "application/json",
                    success: function (response) {
                        var data = JSON.parse(response);
                        if (data["status"] == "success") {
                            $('#delivered').text(data["delivered"]);
                            $('#customerConfirm').text(data["customerConfirm"]);
                            $('#paid').text(data["paid"]);
                            $('#return').text(data["return"]);
                            $('#lost').text(data["lost"]);
                            $('#pendingInvoiced').text(data["pendingInvoiced"]);
                            $('#invoiced').text(data["invoiced"]);
                            $('#stockOut').text(data["stockOut"]);
                            $('#all').text(data["all"]);
                            $('#processing').text(data["processing"]);
                            $('#pendingPayment').text(data["pendingPayment"]);
                            $('#onHold').text(data["onHold"]);
                            $('#canceled').text(data["canceled"]);
                            $('#completed').text(data["completed"]);
                            $('#customerOnHold').text(data["customerOnHold"]);

                            // console.log(data)
                        } else {
                            if (data["status"] == "failed") {
                                Swal.fire(data["message"]);
                            } else {
                                Swal.fire("Something wrong ! Please try again.");
                            }
                        }
                    }
                });
            }

            // loadcountOrders();
            var token = $("input[name='_token']").val();

            $(document).on('click', '.btn-all-delete', function (e) {
                e.preventDefault();

                var rows_selected = table.column(0).checkboxes.selected();
                var ids = [];
                $.each(rows_selected, function (index, rowId) {
                    ids[index] = rowId;
                });
                Swal.fire({
                    title: "Are you sure?",
                    text: "You won't be able to revert this!",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#3085d6",
                    cancelButtonColor: "#d33",
                    confirmButtonText: "Yes, delete it!"
                }).then(result => {
                    if (result.value) {
                        jQuery.ajax({
                            type: "get",
                            url: "{{url('admin/order/deleteAll')}}",
                            contentType: "application/json",
                            data: {
                                action: "deleteOrder",
                                ids: ids
                            },
                            success: function (response) {
                                var data = JSON.parse(response);
                                if (data["status"] == "success") {
                                    Swal.fire(data["message"]);
                                    table.ajax.reload();
                                } else {
                                    if (data["status"] == "failed") {
                                        Swal.fire(data["message"]);
                                    } else {
                                        Swal.fire("Something wrong ! Please try again.");
                                    }
                                }
                            }
                        });
                    }
                });

            });

            $(document).on('click', '.btn-assign-user', function (e) {
                e.preventDefault();

                var rows_selected = table.column(0).checkboxes.selected();
                var ids = [];
                $.each(rows_selected, function (index, rowId) {
                    ids[index] = rowId;
                });
                var user_id = $(this).attr('data-id');

                jQuery.ajax({
                    type: "get",
                    url: "{{url('admin/order/assign')}}",
                    contentType: "application/json",
                    data: {
                        action: "assign",
                        ids: ids,
                        user_id: user_id
                    },
                    success: function (response) {
                        var data = JSON.parse(response);
                        if (data["status"] == "success") {
                            Swal.fire(data["message"]);
                            table.ajax.reload();
                        } else {
                            if (data["status"] == "failed") {
                                Swal.fire(data["message"]);
                            } else {
                                Swal.fire("Something wrong ! Please try again.");
                            }
                        }
                    }
                });

            });

            $(document).on('click', '.btn-sync', function (e) {
                e.preventDefault();

                Swal.fire({
                    title: 'Auto sync start!',
                    html: 'It will close after all order sync.',
                    onBeforeOpen: () => {
                        Swal.showLoading()
                    }
                });
                jQuery.ajax({
                    type: "get",
                    url: "{{url('admin/order/orderSync')}}",
                    contentType: 'application/json',
                    success: function (response) {
                        var data = JSON.parse(response);
                        if (data['status'] == 'success') {
                            Swal.fire({
                                title: data['message'],
                                html: data['orders'] +
                                    ' Orders Sync.'

                            }).then(function () {
                                table.ajax.reload();
                            });
                        } else {
                            Swal.fire({
                                title: data['message'],
                                html: data['orders'] +
                                    ' Orders Sync.'

                            });
                        }
                    }
                });


            });

            $(document).on('click', '.btn-change-status', function (e) {
                e.preventDefault();
                var rows_selected = table.column(0).checkboxes.selected();
                var ids = [];
                $.each(rows_selected, function (index, rowId) {
                    ids[index] = rowId;
                });
                var status = $(this).attr('data-status');
                $.ajax({
                    type: "get",
                    url: "{{url('admin/order/changeStatusByCheckbox')}}",
                    data: {
                        'status': status,
                        'ids': ids,
                        '_token': token
                    },
                    success: function (response) {
                        var data = JSON.parse(response);
                        if (data['status'] == 'success') {
                            toastr.success(data["message"]);
                            table.ajax.reload();
                        } else {
                            if (data['status'] == 'failed') {
                                toastr.error(data["message"]);
                            } else {
                                toastr.error('Something wrong ! Please try again.');
                            }
                        }
                    }
                });
            });

            $(document).on('click', '.btn-status', function (e) {
                e.preventDefault();
                var status = $(this).attr('data-status');
                var id = $(this).attr('data-id');
                $.ajax({
                    type: "get",
                    url: "{{url('admin/order/status')}}",
                    data: {
                        'status': status,
                        'id': id,
                        '_token': token
                    },
                    success: function (response) {
                        var data = JSON.parse(response);
                        if (data['status'] == 'success') {
                            toastr.success(data["message"]);
                            table.ajax.reload();
                        } else {
                            if (data['status'] == 'failed') {
                                toastr.error(data["message"]);
                            } else {
                                toastr.error('Something wrong ! Please try again.');
                            }
                        }
                    }
                });
            });

            $(document).on('click', '.btn-edit', function (e) {
                e.preventDefault();
                var id = $(this).attr('data-id');
                $.ajax({
                    type: "get",
                    url: "{{url('admin/order')}}/" + id + "/edit",
                    data: {
                        '_token': token
                    },
                    success: function (response) {

                        $('#edit-order .modal-body').empty().append(response);
                        $('#edit-order').modal('toggle');
                        $('.modal-footer').hide();

                        $(".datepicker").flatpickr({
    enableTime: true,          // Enable time picker
    dateFormat: "d-m-y h:i K", // Format for the output value (12-hour format with AM/PM)
    time_24hr: false,          // Use 12-hour format (AM/PM)
    minuteIncrement: 1,        // Allow minute increment
    defaultDate: new Date(),   // Optional: set default date to now
});


                        $("#productID").select2({
                            placeholder: "Select a Product",
                            templateResult: function (state) {
                                if (!state.id) {
                                    return state.text;
                                }
                                var $state = $(
                                    '<span><img width="60px" src="' +
                                    state.image +
                                    '" class="img-flag" /> ' +
                                    state.text +
                                    "</span>"
                                );
                                return $state;
                            },
                            ajax: {
                                url: '{{url('admin/order/product')}}',
                                processResults: function (data) {
                                    var data = $.parseJSON(data);
                                    return {
                                        results: data.data
                                    };
                                }
                            }
                        }).trigger("change").on("select2:select", function (e) {
                                            var $row = $('<tr>');
                $('<td>').hide().append($('<input>', {type: 'hidden', class: 'productID', value: e.params.data.id})).appendTo($row);
                $('<td>').append($('<span>', {class: 'productCode'}).text(e.params.data.productCode)).appendTo($row);
                var $nameCell = $('<td>').append($('<span>', {class: 'productName d-block'}).text(e.params.data.text));
                if (e.params.data.colors && e.params.data.colors.length) {
                    var $color = $('<select>', {class: 'form-control form-control-sm mt-2 productColor'});
                    e.params.data.colors.forEach(function (color, index) {
                        $color.append(new Option(color.name, color.name, index === 0, index === 0));
                    });
                    $nameCell.append($color);
                }
                if (e.params.data.sizes && e.params.data.sizes.length) {
                    var $size = $('<select>', {class: 'form-control form-control-sm mt-2 productSize'});
                    e.params.data.sizes.forEach(function (size, index) {
                        $size.append(new Option(size.name, size.name, index === 0, index === 0));
                    });
                    $nameCell.append($size);
                }
                $row.append($nameCell);
                $row.append($('<td>').append($('<input>', {type: 'number', class: 'productQuantity form-control', style: 'width:80px;', value: 1})));
                $row.append($('<td>').append($('<span>', {class: 'productPrice'}).text(e.params.data.productPrice)));
                $row.append($('<td>').append($('<button>', {class: 'btn btn-xs btn-danger delete-btn', html: '<i class="fa fa-trash"></i>'})));
                $('#productTable tbody').append($row);
                            calculation();
                        });

                        $("#storeID").select2({
                            placeholder: "Select a Store",
                            ajax: {
                                url: '{{url('admin/order/stores')}}',
                                processResults: function (data) {
                                    var data = $.parseJSON(data);
                                    return {
                                        results: data
                                    };
                                }
                            }
                        });


                        $("#courierID").select2({
                            placeholder: "Select a Courier",
                            ajax: {
                                url: '{{url('admin/order/courier')}}',
                                processResults: function (data) {
                                    var data = $.parseJSON(data);
                                    return {
                                        results: data
                                    };
                                }
                            }
                        }).trigger("change").on("select2:select", function (e) {
                            $("#zoneID").empty();
                            for (var i = 0; i < couriers.length; i++) {
                                if (couriers[i]['courierName'] == e.params.data.text) {
                                    if (couriers[i]['hasCity'] == 'on') {
                                        jQuery(".hasCity").show();
                                    } else {
                                        jQuery(".hasCity").hide();
                                    }
                                    if (couriers[i]["hasZone"] == 'on') {
                                        jQuery(".hasZone").show();
                                    } else {
                                        jQuery(".hasZone").hide();
                                        $("#zoneID").empty();
                                    }
                                }

                                if (e.params.data.text == 'Pathao') {
                                    $("#cityID").empty().append('<option value="8">Dhaka</option>');
                                } else {
                                    $("#cityID").empty();
                                }
                            }

                        });

                        if ($("#courierID").text()) {
                            var courier = $("#courierID").text().trim();
                            for (var i = 0; i < couriers.length; i++) {
                                if (couriers[i]['courierName'] == courier) {
                                    if (couriers[i]['hasCity'] == 'on') {
                                        jQuery(".hasCity").show();
                                    } else {
                                        jQuery(".hasCity").hide();
                                    }

                                    if (couriers[i]["hasZone"] == 'on') {
                                        jQuery(".hasZone").show();
                                    } else {
                                        jQuery(".hasZone").hide();
                                        $("#zoneID").empty();
                                    }
                                }
                            }
                        }

                        $("#cityID").select2({
                            placeholder: "Select a City",
                            ajax: {
                                data: function (params) {
                                    var query = {
                                        q: params.term,
                                        courierID: $("#courierID").val()
                                    };
                                    return query;
                                },
                                url: '{{url('admin/order/city')}}',
                                processResults: function (data) {
                                    var data = $.parseJSON(data);
                                    return {
                                        results: data
                                    };
                                }
                            }
                        });

                        $("#zoneID").select2({
                            placeholder: "Select a Zone",
                            ajax: {
                                data: function (params) {
                                    var query = {
                                        q: params.term,
                                        courierID: $("#courierID").val(),
                                        cityID: $("#cityID").val()
                                    };
                                    return query;
                                },
                                url: '{{url('admin/order/zone')}}',
                                processResults: function (data) {
                                    var data = $.parseJSON(data);
                                    return {
                                        results: data
                                    };
                                }
                            }
                        });


                        var orderNoteTable = $("#orderNoteTable").DataTable({
                            ajax: "{{url('admin/order/getNotes')}}?id=" + $('#orderNoteTable').attr('data-id'),
                            ordering: false,
                            lengthChange: false,
                            bFilter: false,
                            search: false,
                            info: false,
                            columns: [
                                {data: "date"},
                                {data: "notificaton"},
                                {data: "name"}
                            ],
                        });

                        var oldOrderTable = $("#oldOrderTable").DataTable({
                            ajax: "{{url('admin/order/oldOrders')}}?id=" + $('#oldOrderTable').attr('data-id'),
                            ordering: false,
                            lengthChange: false,
                            bFilter: false,
                            search: false,
                            info: false,
                            columns: [
                                {data: "invoiceID"},
                                {
                                    data: null,
                                    width: "15%",
                                    render: function (data) {
                                        return '<i class="fas fa-user mr-2 text-grey-dark"></i>' + data.customerName + '<br> <i class="fas fa-phone  mr-2 text-grey-dark"></i>' + data.customerPhone + '<br><i class="fas fa-map-marker mr-2 text-grey-dark"></i>' + data.customerAddress;
                                    }
                                },
                                {data: "products"},
                                {data: "subTotal"},
                                {data: "status"}
                            ]
                        });

                        $(document).on("click", "#updateNote", function () {
                            let note = $('#note');
                            let id = $('#btn-update').val()
                            if (note.val() == '') {
                                note.css('border', '1px solid red');
                                return;
                            } else if (id == '') {
                                toastr.success('Something Wrong , Try again ! ');
                                return;
                            } else {
                                $.ajax({
                                    type: "get",
                                    url: "{{url('admin/order/updateNotes')}}",
                                    data: {
                                        'note': note.val(),
                                        'id': id,
                                        '_token': token
                                    },
                                    success: function (response) {
                                        var data = JSON.parse(response);
                                        if (data['status'] == 'success') {
                                            toastr.success(data["message"]);
                                            orderNoteTable.ajax.reload();
                                        } else {
                                            if (data['status'] == 'failed') {
                                                toastr.error(data["message"]);
                                            } else {
                                                toastr.error('Something wrong ! Please try again.');
                                            }
                                        }
                                    }
                                });
                            }


                        });


                        if ($("#paymentTypeID").text()) {
                            var paymentType = $("#paymentTypeID").val();
                            if (paymentType == "") {
                                $(".paymentID").hide();
                                $(".paymentAgentNumber").hide();
                                $(".paymentAmount").hide();
                            } else {
                                $(".paymentID").show();
                                $(".paymentAgentNumber").show();
                                $(".paymentAmount").show();
                            }
                        }

                        $("#paymentTypeID").select2({
                            placeholder: "Select a payment Type",
                            allowClear: true,
                            ajax: {
                                data: function (params) {
                                    return {
                                        q: params.term
                                    };
                                },
                                url: '{{url('admin/order/paymenttype')}}',
                                processResults: function (data) {
                                    var data = $.parseJSON(data);
                                    return {
                                        results: data
                                    };
                                }
                            }
                        }).trigger("change").on("select2:select", function (e) {
                            if (e.params.data.text == "") {
                                $(".paymentID").hide();
                                $(".paymentAgentNumber").hide();
                                $(".paymentAmount").hide();
                            } else {
                                $(".paymentID").show();
                                $(".paymentAgentNumber").show();
                                $(".paymentAmount").show();
                            }
                        }).on("select2:unselect", function (e) {
                            $(".paymentID").hide();
                            $(".paymentAgentNumber").hide();
                            $(".paymentAmount").hide();
                            calculation();
                        });

                        $("#paymentID").select2({
                            placeholder: "Select a payment Number",
                            allowClear: true,
                            ajax: {
                                data: function (params) {
                                    return {
                                        q: params.term,
                                        paymentTypeID: $("#paymentTypeID").val(),
                                    };
                                },
                                url: '{{url('admin/order/paymentnumber')}}',
                                processResults: function (data) {
                                    var data = $.parseJSON(data);
                                    return {
                                        results: data
                                    };
                                }
                            }
                        });

                        $(document).on("change", ".productQuantity", function () {
                            calculation();
                        });
                        $(document).on("input", "#paymentAmount", function () {
                            calculation();
                        });
                        $(document).on("input", "#deliveryCharge", function () {
                            calculation();
                        });
                        $(document).on("input", "#discountCharge", function () {
                            calculation();
                        });

                        calculation();

                        function calculation() {
                            var subtotal = 0;
                            var deliveryCharge = +$("#deliveryCharge").val();
                            var discountCharge = +$("#discountCharge").val();
                            var paymentAmount = +$("#paymentAmount").val();
                            $("#productTable tbody tr").each(function (index) {
                                subtotal = subtotal + +$(this).find(".productPrice").text() * +$(this).find(".productQuantity").val();
                            });
                            $("#subtotal").text(subtotal);
                            $("#total").text(subtotal + deliveryCharge - paymentAmount - discountCharge);
                        }

                        $(document).on("click", ".delete-btn", function () {
                            $(this).closest("tr").remove();
                            calculation();
                        });


                    }
                });
            });


            $(document).on("click", "#btn-update", function () {
                var id = $(this).val();
                var invoiceID = $("#invoiceID");
                var customerName = $("#customerName");
                var customerPhone = $("#customerPhone");
                var customerAddress = $("#customerAddress");
                var orderNote = $('#orderNote');
                var storeID = $("#storeID");
                var total = +$("#total").text();
                var deliveryCharge = +$("#deliveryCharge").val();
                var discountCharge = +$("#discountCharge").val();
                var paymentTypeID = $("#paymentTypeID").val();
                var paymentID = $("#paymentID").val();
                var paymentAmount = +$("#paymentAmount").val();
                var paymentAgentNumber = $("#paymentAgentNumber").val();
                var orderDate = $("#orderDate");
                var deliveryDate = $("#deliveryDate");
                var completeDate = $("#completeDate");
                var courierID = $("#courierID");
                var cityID = +$("#cityID").val();
                var zoneID = +$("#zoneID").val();
                var memo = +$("#memo").val();
                var product = [];
                var productCount = 0;
                $("#productTable tbody tr").each(function (index, value) {
                    var currentRow = $(this);
                    var obj = {};
                    obj.productID = currentRow.find(".productID").val();
                    obj.productCode = currentRow.find(".productCode").text();
                    obj.productName = currentRow.find(".productName").text();
                    obj.productQuantity = currentRow.find(".productQuantity").val();
                    obj.productPrice = currentRow.find(".productPrice").text();
                    if (currentRow.find(".productColor").length > 0) {
                        obj.productColor = currentRow.find(".productColor").val();
                    }else{
                        obj.productColor = null;
                    }
                    if (currentRow.find(".productSize").length > 0) {
                        obj.productSize = currentRow.find(".productSize").val();
                    }else{
                        obj.productSize = null;
                    }
                    product.push(obj);
                    productCount++;
                });

                if (storeID.val() == '') {
                    toastr.error('Store Should Not Be Empty');
                    storeID.closest('.form-group').find('.select2-selection').css('border', '1px solid red');
                    return;
                }
                storeID.closest('.form-group').find('.select2-selection').css('border', '1px solid #ced4da');

                if (invoiceID.val() == '') {
                    toastr.error('Invoice ID Should Not Be Empty');
                    invoiceID.css('border', '1px solid red');
                    return;
                }
                invoiceID.css('border', '1px solid #ced4da');

                if (customerName.val() == '') {
                    toastr.error('Customer Name Should Not Be Empty');
                    customerName.css('border', '1px solid red');
                    return;
                }
                customerName.css('border', '1px solid #ced4da');

                if (customerPhone.val() == '') {
                    toastr.error('Customer Phone Should Not Be Empty');
                    customerPhone.css('border', '1px solid red');
                    return;
                }
                customerPhone.css('border', '1px solid #ced4da');

                if (customerAddress.val() == '') {
                    toastr.error('Customer Address Should Not Be Empty');
                    customerAddress.css('border', '1px solid red');
                    return;
                }
                customerAddress.css('border', '1px solid #ced4da');

                if (orderDate.val() == '') {
                    toastr.error('Order Date Should Not Be Empty');
                    orderDate.css('border', '1px solid red');
                    return;
                }
                orderDate.css('border', '1px solid #ced4da');

                if (courierID.val() == '') {
                    toastr.error('Courier Should Not Be Empty');
                    courierID.closest('.form-group').find('.select2-selection').css('border', '1px solid red');
                    return;
                }
                courierID.css('border', '1px solid #ced4da');

                if (productCount == 0) {
                    toastr.error('Product Should Not Be Empty');
                    return;
                }

                var data = {};
                data["invoiceID"] = invoiceID.val();
                data["storeID"] = storeID.val();
                data["customerName"] = customerName.val();
                data["customerPhone"] = customerPhone.val();
                data["customerAddress"] = customerAddress.val();
                data["orderNote"] = orderNote.val();
                data["total"] = total;
                data["deliveryCharge"] = deliveryCharge;
                data["discountCharge"] = discountCharge;
                data["paymentTypeID"] = paymentTypeID;
                data["paymentID"] = paymentID;
                data["paymentAmount"] = paymentAmount;
                data["paymentAgentNumber"] = paymentAgentNumber;
                data["orderDate"] = orderDate.val();
                data["deliveryDate"] = deliveryDate.val();
                data["completeDate"] = completeDate.val();
                data["courierID"] = +courierID.val();
                data["cityID"] = cityID;
                data["zoneID"] = zoneID;
                data["userID"] = $('#user_id').val();
                data["products"] = product;
                data["memo"] = memo;
                $.ajax({
                    type: "PUT",
                    url: "{{url('admin/order')}}/" + id,
                    data: {
                        'data': data,
                        '_token': token
                    },
                    success: function (response) {
                        var data = JSON.parse(response);
                        if (data["status"] === "success") {
                            toastr.success(data["message"]);
                            $('#edit-order').modal('toggle');
                        } else {
                            toastr.error(data["message"])
                        }
                        table.ajax.reload();
                        $('#edit-order').modal('toggle');

                    }
                });


            });
            $(document).on('change', '#exportSelect', function (e) {
                var exportType = $(this).val(); // Get the selected export type
                
                var rows_selected = table.column(0).checkboxes.selected();
                var ids = [];
                $.each(rows_selected, function (index, rowId) {
                    ids[index] = rowId;
                });
            
                if (ids.length === 0) {
                    Swal.fire("Please select at least one row to export.");
                    $(this).val(""); 
                    return;
                }
            
                // Send the request to the server to export data
                window.location.href = "{{url('admin/order/export')}}?type=" + exportType + "&ids=" + ids.join(',');
            });
            // Delete functionality
            $(document).on('click', '#deleteButton', function (e) {
                    e.preventDefault();
                    
                    var rows_selected = table.column(0).checkboxes.selected(); // Get selected rows
                    var ids = [];
                    $.each(rows_selected, function (index, rowId) {
                        ids[index] = rowId;
                    });
                
                    if (ids.length === 0) {
                        Swal.fire("Please select at least one row to delete.");
                        return;
                    }
                
                    Swal.fire({
                        title: "Are you sure?",
                        text: "You won't be able to revert this!",
                        icon: "warning",
                        showCancelButton: true,
                        confirmButtonText: "Yes, delete it!"
                    }).then((result) => {
                        if (result.value) {
                            // Send delete request to the server
                            $.ajax({
                                url: "{{url('admin/order/delete-selected')}}", // Update this URL to match your route
                                method: "GET", // Use GET since you're passing ids in the query string
                                data: { ids: ids.join(',') }, // Pass the selected IDs as a comma-separated string
                                contentType: "application/json",
                                success: function (response) {
                                    if (response.status === 'success') {
                                        toastr.success(response.message);
                                        table.ajax.reload();
                                    } else {
                                        if (response.status === 'failed') {
                                            toastr.error(response.message);
                                        } else {
                                            toastr.error('Something wrong ! Please try again.');
                                        }
                                    }
                                },
                                error: function () {
                                    Swal.fire("Error!", "Something went wrong. Please try again.", "error");
                                }
                            });
                           ;
                        }
                    });
                });
            $(document).on("click", ".btn-delete", function (e) {
                e.preventDefault();
                var id = $(this).attr('data-id');
                Swal.fire({
                    title: "Are you sure?",
                    text: "You won't be able to revert this!",
                    type: "warning",
                    showCancelButton: !0,
                    confirmButtonColor: "#3085d6"
                    , cancelButtonColor: "#d33"
                    , confirmButtonText: "Yes, delete it!"
                }).then(function (t) {
                    if (t.value) {
                        $.ajax({
                            headers: {
                                'X-CSRF-TOKEN': token
                            },
                            type: "DELETE",
                            url: "{{url('admin/order/')}}/" + id,
                            data: {
                                '_token': token
                            },
                            contentType: "application/json",
                            success: function (response) {
                                var data = JSON.parse(response);
                                if (data['status'] === 'success') {
                                    toastr.success(data["message"]);
                                    table.ajax.reload();
                                } else {
                                    if (data['status'] === 'failed') {
                                        toastr.error(data["message"]);
                                    } else {
                                        toastr.error('Something wrong ! Please try again.');
                                    }
                                }
                            }
                        });
                    }
                })

            });


        });
    </script>
@endpush
