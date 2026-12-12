<?php $__env->startSection('content'); ?>
<div class="row"><div class="col-12"><div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h4 class="page-title mb-1">Manage Product Stock & Variations</h4>
            <span class="text-muted"><?php echo e($product->productName); ?> (<?php echo e($product->productCode); ?>)</span>
        </div>
        <a href="<?php echo e(route('admin.stock.index')); ?>" class="btn btn-info btn-sm">Back to Stock</a>
    </div>
    <div class="card-body">
        <?php if(session('success')): ?><div class="alert alert-success"><?php echo e(session('success')); ?></div><?php endif; ?>
        <?php if(session('error')): ?><div class="alert alert-danger"><?php echo e(session('error')); ?></div><?php endif; ?>
        <?php if($errors->any()): ?><div class="alert alert-danger"><?php echo e($errors->first()); ?></div><?php endif; ?>

        <form method="POST" action="<?php echo e(route('admin.stock.update', $stock->id)); ?>">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>

            <div class="card border mb-4">
                <div class="card-header"><strong>Stock Summary & Shared Stock</strong></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>In a Stock (Total Purchased)</label>
                            <input id="purchase-total" class="form-control" type="number" min="0" max="100000000" name="purchase_total" value="<?php echo e(old('purchase_total', $stock->purchase)); ?>" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Available Quantity</label>
                            <div class="form-control bg-light" id="available-stock-total"><?php echo e($product->availableStockTotal()); ?></div>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Shared Stock Adjustment</label>
                            <select class="form-control" name="operation" id="stock-operation" required>
                                <option value="keep" <?php echo e(old('operation', 'keep') === 'keep' ? 'selected' : ''); ?>>Keep current stock (<?php echo e(max(0, (int) $stock->stock)); ?>)</option>
                                <option value="add" <?php echo e(old('operation') === 'add' ? 'selected' : ''); ?>>Add quantity (+)</option>
                                <option value="subtract" <?php echo e(old('operation') === 'subtract' ? 'selected' : ''); ?>>Subtract quantity (-)</option>
                                <option value="set" <?php echo e(old('operation') === 'set' ? 'selected' : ''); ?>>Set available quantity (=)</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="shared-stock-quantity">Additional Stock</label>
                            <input id="shared-stock-quantity" class="form-control" type="number" min="0" max="100000000" name="quantity" value="<?php echo e(old('quantity', 0)); ?>">
                        </div>
                    </div>
                    <small class="text-muted d-block">Shared stock is used only by products, sizes or color combinations whose own stock is left blank.</small>
                    <small id="shared-stock-inactive-note" class="text-warning d-none">All active variations have specific quantities set, so Shared Stock Adjustment will not change Available Quantity unless a variation field is left blank.</small>
                    <span id="shared-stock-current" data-current="<?php echo e(max(0, (int) $stock->stock)); ?>" class="d-none"></span>
                </div>
            </div>

            <?php if($product->sizes->isNotEmpty()): ?>
                <div class="card border mb-4">
                    <div class="card-header"><strong><?php echo e($product->colors->isNotEmpty() ? 'Size-wise Fallback Stock' : 'Size-wise Stock'); ?></strong></div>
                    <div class="card-body">
                        <div class="row">
                            <?php $__currentLoopData = $product->sizes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $size): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="col-md-3 col-sm-6 form-group">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="mb-0" for="size-stock-<?php echo e($size->id); ?>"><?php echo e($size->sizeName); ?></label>
                                        <?php if($product->colors->isEmpty()): ?>
                                            <button type="button"
                                                    class="btn btn-xs lk-size-status <?php echo e($size->status === 'Active' ? 'btn-success' : 'btn-secondary'); ?>"
                                                    data-url="<?php echo e(route('admin.size.status')); ?>"
                                                    data-id="<?php echo e($size->id); ?>"
                                                    data-status="<?php echo e($size->status === 'Active' ? 'Inactive' : 'Active'); ?>">
                                                <?php echo e($size->status); ?>

                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <input id="size-stock-<?php echo e($size->id); ?>" class="form-control size-stock-input" type="number" min="0" max="100000000" name="size_stock[<?php echo e($size->id); ?>]" value="<?php echo e(old('size_stock.'.$size->id, $size->pivot->stock)); ?>" data-active="<?php echo e($size->status === 'Active' ? 1 : 0); ?>" placeholder="Use shared stock">
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                        <small class="text-muted">Enter 0 to mark a size as sold out. Leave blank to use shared stock. For products with colors, this stock is used only when the selected Color + Size stock is blank.</small>
                    </div>
                </div>
            <?php endif; ?>

            <?php if($product->colors->isNotEmpty()): ?>
                <div class="card border mb-4">
                    <div class="card-header"><strong><?php echo e($product->sizes->isNotEmpty() ? 'Color & Size Stock' : 'Color-wise Stock'); ?></strong></div>
                    <div class="card-body">
                        <?php if($product->sizes->isNotEmpty()): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead class="thead-light">
                                    <tr>
                                        <th>Color</th>
                                        <?php $__currentLoopData = $product->sizes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $size): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <th>
                                                <div class="d-flex flex-column align-items-center">
                                                    <span><?php echo e($size->sizeName); ?></span>
                                                    <button type="button"
                                                            class="btn btn-xs lk-size-status mt-1 <?php echo e($size->status === 'Active' ? 'btn-success' : 'btn-secondary'); ?>"
                                                            data-url="<?php echo e(route('admin.size.status')); ?>"
                                                            data-id="<?php echo e($size->id); ?>"
                                                            data-status="<?php echo e($size->status === 'Active' ? 'Inactive' : 'Active'); ?>">
                                                        <?php echo e($size->status); ?>

                                                    </button>
                                                </div>
                                            </th>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php $__currentLoopData = $colors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $color): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <tr>
                                            <th>
                                                <div class="d-flex flex-column align-items-start">
                                                    <span><?php echo e($color->colorName); ?></span>
                                                    <button type="button"
                                                            class="btn btn-xs lk-color-status mt-1 <?php echo e($color->status === 'Active' ? 'btn-success' : 'btn-secondary'); ?>"
                                                            data-url="<?php echo e(route('admin.color.status')); ?>"
                                                            data-id="<?php echo e($color->id); ?>"
                                                            data-status="<?php echo e($color->status === 'Active' ? 'Inactive' : 'Active'); ?>">
                                                        <?php echo e($color->status); ?>

                                                    </button>
                                                </div>
                                            </th>
                                            <?php $__currentLoopData = $product->sizes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $size): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <?php $variant = $variantLookup->get('color:'.$color->id.':size:'.$size->id); ?>
                                                <?php if($variant): ?>
                                                    <td>
                                                        <input class="form-control variant-stock-input" type="number" min="0" max="100000000" name="variant_stock[<?php echo e($variant->id); ?>]" value="<?php echo e(old('variant_stock.'.$variant->id, $variant->stock)); ?>" data-size-id="<?php echo e($size->id); ?>" data-size-active="<?php echo e($size->status === 'Active' ? 1 : 0); ?>" data-color-active="<?php echo e($color->status === 'Active' ? 1 : 0); ?>" placeholder="Use fallback stock">
                                                    </td>
                                                <?php else: ?>
                                                    <td class="text-muted">-</td>
                                                <?php endif; ?>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php $__currentLoopData = $colors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $color): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php $variant = $variantLookup->get('color:'.$color->id.':size:none'); ?>
                                    <?php if($variant): ?>
                                        <div class="col-md-3 col-sm-6 form-group">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <label class="mb-0" for="variant-stock-<?php echo e($variant->id); ?>"><?php echo e($color->colorName); ?></label>
                                                <button type="button"
                                                        class="btn btn-xs lk-color-status <?php echo e($color->status === 'Active' ? 'btn-success' : 'btn-secondary'); ?>"
                                                        data-url="<?php echo e(route('admin.color.status')); ?>"
                                                        data-id="<?php echo e($color->id); ?>"
                                                        data-status="<?php echo e($color->status === 'Active' ? 'Inactive' : 'Active'); ?>">
                                                    <?php echo e($color->status); ?>

                                                </button>
                                            </div>
                                            <input id="variant-stock-<?php echo e($variant->id); ?>" class="form-control variant-stock-input" type="number" min="0" max="100000000" name="variant_stock[<?php echo e($variant->id); ?>]" value="<?php echo e(old('variant_stock.'.$variant->id, $variant->stock)); ?>" data-size-id="0" data-size-active="1" data-color-active="<?php echo e($color->status === 'Active' ? 1 : 0); ?>" placeholder="Use shared stock">
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php endif; ?>
                        <small class="text-muted">Enter 0 to mark a combination as sold out. Leave blank to use size-wise fallback stock, or shared stock when no size stock is set.</small>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card border mb-4">
                <div class="card-header"><strong>Option-wise Price Variation</strong></div>
                <div class="card-body">
                    <?php if($options->isEmpty()): ?>
                        <p class="text-muted mb-0">No product options are available.</p>
                    <?php else: ?>
                        <?php
                            $selectedOptionIds = old('proOption', $product->options->pluck('id')->all());
                            $oldOptionPrices = old('optionPrices', []);
                        ?>
                        <div class="form-group mb-3">
                            <label for="proOption" class="form-label">Options</label>
                            <select class="form-control select2" name="proOption[]" id="proOption" multiple="multiple">
                                <?php $__currentLoopData = $options; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($option->id); ?>" <?php echo e(in_array($option->id, $selectedOptionIds) ? 'selected' : ''); ?>><?php echo e($option->optionName); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div id="optionPrices">
                            <?php $__currentLoopData = $options; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php if(in_array($option->id, $selectedOptionIds)): ?>
                                    <?php
                                        $selectedOption = $product->options->firstWhere('id', $option->id);
                                        $optionPrice = array_key_exists($option->id, $oldOptionPrices)
                                            ? $oldOptionPrices[$option->id]
                                            : ($selectedOption ? $selectedOption->pivot->price : '');
                                    ?>
                                    <div class="form-group mb-3" id="option_<?php echo e($option->id); ?>" data-option-id="<?php echo e($option->id); ?>">
                                        <label for="price_<?php echo e($option->id); ?>" class="form-label"><?php echo e($option->optionName); ?> Price *</label>
                                        <input type="number" class="form-control" name="optionPrices[<?php echo e($option->id); ?>]" id="price_<?php echo e($option->id); ?>" step="any" min="0" required placeholder="Enter price for <?php echo e($option->optionName); ?>" value="<?php echo e($optionPrice); ?>">
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Save Stock & Variations</button>
            <a href="<?php echo e(route('admin.stock.index')); ?>" class="btn btn-light">Cancel</a>
        </form>
    </div>
</div></div></div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('js'); ?>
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
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\leatherket-Gm\resources\views/admin/stock/edit.blade.php ENDPATH**/ ?>