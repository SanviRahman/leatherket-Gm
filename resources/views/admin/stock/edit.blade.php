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
                <div class="card-header"><strong>Stock Summary & Shared Stock</strong></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>In a Stock (Total Purchased)</label>
                            <input id="purchase-total" class="form-control" type="number" min="0" max="100000000" name="purchase_total" value="{{ old('purchase_total', $stock->purchase) }}" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Available Quantity</label>
                            <div class="form-control bg-light" id="available-stock-total">{{ $product->availableStockTotal() }}</div>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Shared Stock Adjustment</label>
                            <select class="form-control" name="operation" id="stock-operation" required>
                                <option value="keep" {{ old('operation', 'keep') === 'keep' ? 'selected' : '' }}>Keep current stock ({{ max(0, (int) $stock->stock) }})</option>
                                <option value="add" {{ old('operation') === 'add' ? 'selected' : '' }}>Add quantity (+)</option>
                                <option value="subtract" {{ old('operation') === 'subtract' ? 'selected' : '' }}>Subtract quantity (-)</option>
                                <option value="set" {{ old('operation') === 'set' ? 'selected' : '' }}>Set available quantity (=)</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="shared-stock-quantity">Additional Stock</label>
                            <input id="shared-stock-quantity" class="form-control" type="number" min="0" max="100000000" name="quantity" value="{{ old('quantity', 0) }}">
                        </div>
                    </div>
                    <small class="text-muted d-block">Shared stock is used only by products, sizes or color combinations whose own stock is left blank.</small>
                    <small id="shared-stock-inactive-note" class="text-warning d-none">All active variations have specific quantities set, so Shared Stock Adjustment will not change Available Quantity unless a variation field is left blank.</small>
                    <span id="shared-stock-current" data-current="{{ max(0, (int) $stock->stock) }}" class="d-none"></span>
                </div>
            </div>

            @if($product->sizes->isNotEmpty())
                <div class="card border mb-4">
                    <div class="card-header"><strong>{{ $product->colors->isNotEmpty() ? 'Size-wise Fallback Stock' : 'Size-wise Stock' }}</strong></div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($product->sizes as $size)
                                <div class="col-md-3 col-sm-6 form-group">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="mb-0" for="size-stock-{{ $size->id }}">{{ $size->sizeName }}</label>
                                        @if($product->colors->isEmpty())
                                            <button type="button"
                                                    class="btn btn-xs lk-size-status {{ $size->status === 'Active' ? 'btn-success' : 'btn-secondary' }}"
                                                    data-url="{{ route('admin.size.status') }}"
                                                    data-id="{{ $size->id }}"
                                                    data-status="{{ $size->status === 'Active' ? 'Inactive' : 'Active' }}">
                                                {{ $size->status }}
                                            </button>
                                        @endif
                                    </div>
                                    <input id="size-stock-{{ $size->id }}" class="form-control size-stock-input" type="number" min="0" max="100000000" name="size_stock[{{ $size->id }}]" value="{{ old('size_stock.'.$size->id, $size->pivot->stock) }}" data-active="{{ $size->status === 'Active' ? 1 : 0 }}" placeholder="Use shared stock">
                                </div>
                            @endforeach
                        </div>
                        <small class="text-muted">Enter 0 to mark a size as sold out. Leave blank to use shared stock. For products with colors, this stock is used only when the selected Color + Size stock is blank.</small>
                    </div>
                </div>
            @endif

            @if($product->colors->isNotEmpty())
                <div class="card border mb-4">
                    <div class="card-header"><strong>{{ $product->sizes->isNotEmpty() ? 'Color & Size Stock' : 'Color-wise Stock' }}</strong></div>
                    <div class="card-body">
                        @if($product->sizes->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead class="thead-light">
                                    <tr>
                                        <th>Color</th>
                                        @foreach($product->sizes as $size)
                                            <th>
                                                <div class="d-flex flex-column align-items-center">
                                                    <span>{{ $size->sizeName }}</span>
                                                    <button type="button"
                                                            class="btn btn-xs lk-size-status mt-1 {{ $size->status === 'Active' ? 'btn-success' : 'btn-secondary' }}"
                                                            data-url="{{ route('admin.size.status') }}"
                                                            data-id="{{ $size->id }}"
                                                            data-status="{{ $size->status === 'Active' ? 'Inactive' : 'Active' }}">
                                                        {{ $size->status }}
                                                    </button>
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($colors as $color)
                                        <tr>
                                            <th>
                                                <div class="d-flex flex-column align-items-start">
                                                    <span>{{ $color->colorName }}</span>
                                                    <button type="button"
                                                            class="btn btn-xs lk-color-status mt-1 {{ $color->status === 'Active' ? 'btn-success' : 'btn-secondary' }}"
                                                            data-url="{{ route('admin.color.status') }}"
                                                            data-id="{{ $color->id }}"
                                                            data-status="{{ $color->status === 'Active' ? 'Inactive' : 'Active' }}">
                                                        {{ $color->status }}
                                                    </button>
                                                </div>
                                            </th>
                                            @foreach($product->sizes as $size)
                                                @php $variant = $variantLookup->get('color:'.$color->id.':size:'.$size->id); @endphp
                                                @if($variant)
                                                    <td>
                                                        <input class="form-control variant-stock-input" type="number" min="0" max="100000000" name="variant_stock[{{ $variant->id }}]" value="{{ old('variant_stock.'.$variant->id, $variant->stock) }}" data-size-id="{{ $size->id }}" data-size-active="{{ $size->status === 'Active' ? 1 : 0 }}" data-color-active="{{ $color->status === 'Active' ? 1 : 0 }}" placeholder="Use fallback stock">
                                                    </td>
                                                @else
                                                    <td class="text-muted">-</td>
                                                @endif
                                            @endforeach
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="row">
                                @foreach($colors as $color)
                                    @php $variant = $variantLookup->get('color:'.$color->id.':size:none'); @endphp
                                    @if($variant)
                                        <div class="col-md-3 col-sm-6 form-group">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <label class="mb-0" for="variant-stock-{{ $variant->id }}">{{ $color->colorName }}</label>
                                                <button type="button"
                                                        class="btn btn-xs lk-color-status {{ $color->status === 'Active' ? 'btn-success' : 'btn-secondary' }}"
                                                        data-url="{{ route('admin.color.status') }}"
                                                        data-id="{{ $color->id }}"
                                                        data-status="{{ $color->status === 'Active' ? 'Inactive' : 'Active' }}">
                                                    {{ $color->status }}
                                                </button>
                                            </div>
                                            <input id="variant-stock-{{ $variant->id }}" class="form-control variant-stock-input" type="number" min="0" max="100000000" name="variant_stock[{{ $variant->id }}]" value="{{ old('variant_stock.'.$variant->id, $variant->stock) }}" data-size-id="0" data-size-active="1" data-color-active="{{ $color->status === 'Active' ? 1 : 0 }}" placeholder="Use shared stock">
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                        <small class="text-muted">Enter 0 to mark a combination as sold out. Leave blank to use size-wise fallback stock, or shared stock when no size stock is set.</small>
                    </div>
                </div>
            @endif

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

    function sharedStock() {
        var current = Math.max(0, Number($('#shared-stock-current').data('current')) || 0);
        var amount = Math.max(0, Number($('#shared-stock-quantity').val()) || 0);
        var operation = $('#stock-operation').val();
        if (operation === 'add') return current + amount;
        if (operation === 'subtract') return Math.max(0, current - amount);
        if (operation === 'set') return amount;
        return current;
    }

    function calculateAvailableStock() {
        var total = 0;
        var needsShared = false;
        var fallbackSizes = {};
        var hasActiveVariant = false;
        var $variants = $('.variant-stock-input');

        if ($variants.length) {
            $variants.each(function () {
                var $input = $(this);
                if (Number($input.data('size-active')) === 0 || Number($input.data('color-active')) === 0) return;
                hasActiveVariant = true;
                var value = $input.val();
                if (value !== '') {
                    total += Math.max(0, Number(value) || 0);
                    return;
                }

                var sizeId = Number($input.data('size-id')) || 0;
                if (sizeId) {
                    var $sizeInput = $('#size-stock-' + sizeId);
                    var sizeValue = $sizeInput.val();
                    if (sizeValue !== '') {
                        fallbackSizes[sizeId] = Math.max(0, Number(sizeValue) || 0);
                    } else {
                        needsShared = true;
                    }
                } else {
                    needsShared = true;
                }
            });

            if (!hasActiveVariant) return {total: 0, usesShared: false};
            $.each(fallbackSizes, function (sizeId, quantity) { total += quantity; });
            return {total: total + (needsShared ? sharedStock() : 0), usesShared: needsShared};
        }

        var $sizes = $('.size-stock-input');
        if ($sizes.length) {
            var hasActiveSize = false;
            $sizes.each(function () {
                var $input = $(this);
                if (Number($input.data('active')) === 0) return;
                hasActiveSize = true;
                if ($input.val() === '') {
                    needsShared = true;
                } else {
                    total += Math.max(0, Number($input.val()) || 0);
                }
            });
            if (!hasActiveSize) return {total: 0, usesShared: false};
            return {total: total + (needsShared ? sharedStock() : 0), usesShared: needsShared};
        }

        return {total: sharedStock(), usesShared: true};
    }

    function updateSummary() {
        var summary = calculateAvailableStock();
        $('#available-stock-total').text(summary.total);
        $('#shared-stock-inactive-note').toggleClass('d-none', summary.usesShared);
    }

    $('#purchase-total, #shared-stock-quantity, #stock-operation, .size-stock-input, .variant-stock-input').on('input change', updateSummary);
    updateSummary();

    if ($optionSelect.length) {
        $optionSelect.select2({placeholder: 'Select Options', allowClear: true, width: '100%'});
        $priceContainer.children('[data-option-id]').each(function () {
            optionPriceCache[String($(this).data('option-id'))] = $(this).find('input').val();
        });

        function addOptionPriceField(optionId) {
            var fieldId = 'option_' + optionId;
            if (document.getElementById(fieldId)) return;
            var $option = $optionSelect.find('option').filter(function () { return this.value === String(optionId); }).first();
            var optionName = $option.text().trim();
            var $field = $('<div>', {id: fieldId, class: 'form-group mb-3', 'data-option-id': optionId});
            var $label = $('<label>', {for: 'price_' + optionId, class: 'form-label'}).text(optionName + ' Price *');
            var $input = $('<input>', {
                type: 'number', class: 'form-control', name: 'optionPrices[' + optionId + ']',
                id: 'price_' + optionId, step: 'any', min: '0', required: true,
                placeholder: 'Enter price for ' + optionName, value: optionPriceCache[optionId] || ''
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

    $(document).on('click', '.lk-size-status, .lk-color-status', function () {
        var button = $(this);
        button.prop('disabled', true);
        $.ajax({
            type: 'POST', url: button.data('url'), data: {id: button.data('id'), status: button.data('status')},
            headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
            success: function (response) {
                if (response.status === 'success') window.location.reload();
                button.prop('disabled', false);
            }
        });
    });
});
</script>
@endpush
