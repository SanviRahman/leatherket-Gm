@extends('layouts.app')
@section('content')
<div class="row"><div class="col-12"><div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h4 class="page-title mb-1">Manage Product Stock & Variations</h4>
            <span class="text-muted">{{ $product->productName }} ({{ $product->productCode }})</span>
        </div>
        <a href="{{ route('admin.stock.index') }}" class="btn btn-info btn-sm">Back to Stock</a>
    </div>
    <div class="card-body">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('admin.stock.update', $stock->id) }}">
            @csrf
            @method('PUT')

            <div class="card border mb-4">
                <div class="card-header"><strong>Shared Product Stock</strong></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>In a Stock (Total Purchased)</label>
                            <input class="form-control" type="number" min="0" max="100000000" name="purchase_total" value="{{ old('purchase_total', $stock->purchase) }}" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Available Stock Adjustment</label>
                            <select class="form-control" name="operation" id="stock-operation" required>
                                <option value="keep" {{ old('operation', 'keep') === 'keep' ? 'selected' : '' }}>Keep current stock ({{ $stock->stock }})</option>
                                <option value="add" {{ old('operation') === 'add' ? 'selected' : '' }}>Add quantity (+)</option>
                                <option value="subtract" {{ old('operation') === 'subtract' ? 'selected' : '' }}>Subtract quantity (-)</option>
                                <option value="set" {{ old('operation') === 'set' ? 'selected' : '' }}>Set available quantity (=)</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Quantity</label>
                            <input class="form-control" type="number" min="0" max="100000000" name="quantity" value="{{ old('quantity', 0) }}">
                        </div>
                    </div>
                    <small class="text-muted">Shared stock is used by products or sizes whose size stock is left blank.</small>
                </div>
            </div>

            <div class="card border mb-4">
                <div class="card-header"><strong>Size-wise Stock</strong></div>
                <div class="card-body">
                    @if($product->sizes->isEmpty())
                        <p class="text-muted mb-0">No sizes are assigned to this product. Assign sizes from Product Management first.</p>
                    @else
                        <div class="row">
                            @foreach($product->sizes as $size)
                                <div class="col-md-3 col-sm-6 form-group">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="mb-0" for="size-stock-{{ $size->id }}">{{ $size->sizeName }}</label>
                                        <button type="button"
                                                class="btn btn-xs lk-size-status {{ $size->status === 'Active' ? 'btn-success' : 'btn-secondary' }}"
                                                data-url="{{ route('admin.size.status') }}"
                                                data-id="{{ $size->id }}"
                                                data-status="{{ $size->status === 'Active' ? 'Inactive' : 'Active' }}">
                                            {{ $size->status }}
                                        </button>
                                    </div>
                                    <input id="size-stock-{{ $size->id }}" class="form-control" type="number" min="0" max="100000000" name="size_stock[{{ $size->id }}]" value="{{ old('size_stock.'.$size->id, $size->pivot->stock) }}" placeholder="Use shared stock">
                                </div>
                            @endforeach
                        </div>
                        <small class="text-muted">Enter 0 to mark a size as sold out. Leave blank to use shared product stock. Inactive sizes keep their stock but are hidden from every product on the storefront. Size status is global.</small>
                    @endif
                </div>
            </div>

            <div class="card border mb-4">
                <div class="card-header"><strong>Option-wise Price Variation</strong></div>
                <div class="card-body">
                    @if($options->isEmpty())
                        <p class="text-muted mb-0">No product options are available.</p>
                    @else
                        @php
                            $selectedOptionIds = old('proOption', $product->options->pluck('id')->all());
                            $oldOptionPrices = old('optionPrices', []);
                        @endphp
                        <div class="form-group mb-3">
                            <label for="proOption" class="form-label">Options</label>
                            <select class="form-control select2" name="proOption[]" id="proOption" multiple="multiple">
                                @foreach($options as $option)
                                    <option value="{{ $option->id }}" {{ in_array($option->id, $selectedOptionIds) ? 'selected' : '' }}>{{ $option->optionName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div id="optionPrices">
                            @foreach($options as $option)
                                @if(in_array($option->id, $selectedOptionIds))
                                    @php
                                        $selectedOption = $product->options->firstWhere('id', $option->id);
                                        $optionPrice = array_key_exists($option->id, $oldOptionPrices)
                                            ? $oldOptionPrices[$option->id]
                                            : ($selectedOption ? $selectedOption->pivot->price : '');
                                    @endphp
                                    <div class="form-group mb-3" id="option_{{ $option->id }}" data-option-id="{{ $option->id }}">
                                        <label for="price_{{ $option->id }}" class="form-label">{{ $option->optionName }} Price *</label>
                                        <input type="number" class="form-control" name="optionPrices[{{ $option->id }}]" id="price_{{ $option->id }}" step="any" min="0" required placeholder="Enter price for {{ $option->optionName }}" value="{{ $optionPrice }}">
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Save Stock & Variations</button>
            <a href="{{ route('admin.stock.index') }}" class="btn btn-light">Cancel</a>
        </form>
    </div>
</div></div></div>
@endsection
@push('js')
<script>
$(function () {
    var $optionSelect = $('#proOption');
    var $priceContainer = $('#optionPrices');
    var optionPriceCache = {};

    if ($optionSelect.length) {
        $optionSelect.select2({
            placeholder: 'Select Options',
            allowClear: true,
            width: '100%'
        });

        $priceContainer.children('[data-option-id]').each(function () {
            var optionId = String($(this).data('option-id'));
            optionPriceCache[optionId] = $(this).find('input').val();
        });

        function addOptionPriceField(optionId) {
            var fieldId = 'option_' + optionId;
            if (document.getElementById(fieldId)) {
                return;
            }

            var $option = $optionSelect.find('option').filter(function () {
                return this.value === String(optionId);
            }).first();
            var optionName = $option.text().trim();
            var $field = $('<div>', {
                id: fieldId,
                class: 'form-group mb-3',
                'data-option-id': optionId
            });
            var $label = $('<label>', {
                for: 'price_' + optionId,
                class: 'form-label'
            }).text(optionName + ' Price *');
            var $input = $('<input>', {
                type: 'number',
                class: 'form-control',
                name: 'optionPrices[' + optionId + ']',
                id: 'price_' + optionId,
                step: 'any',
                min: '0',
                required: true,
                placeholder: 'Enter price for ' + optionName,
                value: optionPriceCache[optionId] || ''
            });

            $field.append($label, $input);
            $priceContainer.append($field);
        }

        function syncOptionPriceFields() {
            var selectedIds = ($optionSelect.val() || []).map(String);

            $priceContainer.children('[data-option-id]').each(function () {
                var optionId = String($(this).data('option-id'));
                if (selectedIds.indexOf(optionId) === -1) {
                    optionPriceCache[optionId] = $(this).find('input').val();
                    $(this).remove();
                }
            });

            selectedIds.forEach(addOptionPriceField);
        }

        $optionSelect.on('change', syncOptionPriceFields);
    }

    $(document).on('click', '.lk-size-status', function () {
        var button = $(this);
        button.prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: button.data('url'),
            data: {
                id: button.data('id'),
                status: button.data('status')
            },
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (response) {
                if (response.status === 'success') {
                    window.location.reload();
                }
                button.prop('disabled', false);
            }
        });
    });
});
</script>
@endpush
