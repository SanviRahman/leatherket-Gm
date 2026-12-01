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
                <div class="card-header"><strong>Shared Product Stock</strong></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>In a Stock (Total Purchased)</label>
                            <input class="form-control" type="number" min="0" max="100000000" name="purchase_total" value="<?php echo e(old('purchase_total', $stock->purchase)); ?>" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Available Stock Adjustment</label>
                            <select class="form-control" name="operation" id="stock-operation" required>
                                <option value="keep" <?php echo e(old('operation', 'keep') === 'keep' ? 'selected' : ''); ?>>Keep current stock (<?php echo e($stock->stock); ?>)</option>
                                <option value="add" <?php echo e(old('operation') === 'add' ? 'selected' : ''); ?>>Add quantity (+)</option>
                                <option value="subtract" <?php echo e(old('operation') === 'subtract' ? 'selected' : ''); ?>>Subtract quantity (-)</option>
                                <option value="set" <?php echo e(old('operation') === 'set' ? 'selected' : ''); ?>>Set available quantity (=)</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Quantity</label>
                            <input class="form-control" type="number" min="0" max="100000000" name="quantity" value="<?php echo e(old('quantity', 0)); ?>">
                        </div>
                    </div>
                    <small class="text-muted">Shared stock is used by products or sizes whose size stock is left blank.</small>
                </div>
            </div>

            <div class="card border mb-4">
                <div class="card-header"><strong>Size-wise Stock</strong></div>
                <div class="card-body">
                    <?php if($product->sizes->isEmpty()): ?>
                        <p class="text-muted mb-0">No sizes are assigned to this product. Assign sizes from Product Management first.</p>
                    <?php else: ?>
                        <div class="row">
                            <?php $__currentLoopData = $product->sizes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $size): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="col-md-3 col-sm-6 form-group">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="mb-0" for="size-stock-<?php echo e($size->id); ?>"><?php echo e($size->sizeName); ?></label>
                                        <button type="button"
                                                class="btn btn-xs lk-size-status <?php echo e($size->status === 'Active' ? 'btn-success' : 'btn-secondary'); ?>"
                                                data-url="<?php echo e(route('admin.size.status')); ?>"
                                                data-id="<?php echo e($size->id); ?>"
                                                data-status="<?php echo e($size->status === 'Active' ? 'Inactive' : 'Active'); ?>">
                                            <?php echo e($size->status); ?>

                                        </button>
                                    </div>
                                    <input id="size-stock-<?php echo e($size->id); ?>" class="form-control" type="number" min="0" max="100000000" name="size_stock[<?php echo e($size->id); ?>]" value="<?php echo e(old('size_stock.'.$size->id, $size->pivot->stock)); ?>" placeholder="Use shared stock">
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                        <small class="text-muted">Enter 0 to mark a size as sold out. Leave blank to use shared product stock. Inactive sizes keep their stock but are hidden from every product on the storefront. Size status is global.</small>
                    <?php endif; ?>
                </div>
            </div>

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
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH D:\leatherket-Gm\resources\views/admin/stock/edit.blade.php ENDPATH**/ ?>