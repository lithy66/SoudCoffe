@php
    // أخطاء البنود: items.3.quantity => [3 => ['quantity' => 'الرسالة']]
    $rowErrors = [];
    foreach ($errors->getMessages() as $errKey => $errMsgs) {
        if (preg_match('/^items\.(\d+)\.(\w+)$/', $errKey, $m)) {
            $rowErrors[$m[1]][$m[2]] = $errMsgs[0];
        }
    }
@endphp
<script>
    $(function () {
        var rows      = @json($rows);
        var batches   = @json($batches);
        var rowErrors = @json((object) $rowErrors);
        var counter   = rows.reduce(function (max, r) {
            return r.key !== undefined ? Math.max(max, parseInt(r.key, 10) + 1) : max;
        }, 0);
        var $body    = $('#items-body');
        var template = document.getElementById('row-template').innerHTML;

        // التالف والمنتهي نقص بس (السيرفر هو اللي بيفرض، ده للعرض)
        function decreaseOnly() {
            return ['damage', 'expiry'].indexOf($('#adj_type').val()) !== -1;
        }

        // بيملا الدفعات حسب المخزن والخامة المختارين
        function fillBatches($row, selected) {
            var wh  = parseInt($('#warehouse_id').val(), 10);
            var mat = parseInt($row.find('.item-material').val(), 10);
            var $b  = $row.find('.item-batch').empty().append('<option value="">--{{__('admin/body.chose')}}--</option>');

            batches.forEach(function (b) {
                if (b.warehouse_id === wh && b.material_id === mat) {
                    $b.append($('<option>').val(b.id).text(b.label));
                }
            });
            if (selected) { $b.val(String(selected)); }
        }

        function refreshRow($row) {
            var $dir = $row.find('.item-direction');
            if (decreaseOnly()) {
                $dir.val('decrease').css({'pointer-events': 'none', 'background': '#eee'});
            } else {
                $dir.css({'pointer-events': '', 'background': ''});
            }
            var increase = $dir.val() === 'increase';
            $row.find('.item-batch').toggle(!increase);
            $row.find('.item-batch-hint').toggle(increase);
            $row.find('.item-unit').text($row.find('.item-material option:selected').data('unit') || '');
        }

        function addRow(data) {
            data = data || {};
            var idx  = data.key !== undefined ? data.key : counter++;
            var $row = $(template.replace(/__IDX__/g, idx));
            var errs = rowErrors[idx] || {};

            $row.find('.item-error').each(function () {
                $(this).text(errs[$(this).data('field')] || '');
            });
            if (data.material_id) { $row.find('.item-material').val(data.material_id); }
            if (data.direction)   { $row.find('.item-direction').val(data.direction); }
            if (data.quantity !== undefined) { $row.find('input[name$="[quantity]"]').val(data.quantity); }

            $body.append($row);
            fillBatches($row, data.batch_id);
            refreshRow($row);
        }

        $('#add-item').on('click', function () { addRow(); });

        $body.on('click', '.remove-item', function () {
            if ($body.find('tr').length > 1) { $(this).closest('tr').remove(); }
        });

        $body.on('change', '.item-material', function () {
            var $row = $(this).closest('tr');
            fillBatches($row);
            refreshRow($row);
        });
        $body.on('change', '.item-direction', function () { refreshRow($(this).closest('tr')); });

        // تغيير المخزن بيغيّر الدفعات، وتغيير النوع بيغيّر الاتجاه المسموح
        $('#warehouse_id').on('change', function () {
            $body.find('tr').each(function () { fillBatches($(this)); });
        });
        $('#adj_type').on('change', function () {
            $body.find('tr').each(function () { refreshRow($(this)); });
        });

        rows.forEach(addRow);
    });
</script>
