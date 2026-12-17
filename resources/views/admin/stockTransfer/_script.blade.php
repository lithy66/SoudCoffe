@php
    // أخطاء البنود: items.3.requested_quantity => [3 => ['requested_quantity' => 'الرسالة']]
    $rowErrors = [];
    foreach ($errors->getMessages() as $errKey => $errMsgs) {
        if (preg_match('/^items\.(\d+)\.(\w+)$/', $errKey, $m)) {
            $rowErrors[$m[1]][$m[2]] = $errMsgs[0];
        }
    }
@endphp
<script>
    $(function () {
        var rows = @json($rows);
        var rowErrors = @json((object) $rowErrors);
        var counter = rows.reduce(function (max, r) {
            return r.key !== undefined ? Math.max(max, parseInt(r.key, 10) + 1) : max;
        }, 0);
        var $body = $('#items-body');
        var template = document.getElementById('row-template').innerHTML;

        function addRow(data) {
            data = data || {};
            var idx = data.key !== undefined ? data.key : counter++;
            var $row = $(template.replace(/__IDX__/g, idx));
            var errs = rowErrors[idx] || {};
            $row.find('.item-error').each(function () {
                $(this).text(errs[$(this).data('field')] || '');
            });
            if (data.material_id) {
                $row.find('.item-material').val(data.material_id);
                $row.find('.item-unit').text($row.find('.item-material option:selected').data('unit') || '');
            }
            if (data.requested_quantity !== undefined) {
                $row.find('input[name$="[requested_quantity]"]').val(data.requested_quantity);
            }
            $body.append($row);
        }

        $('#add-item').on('click', function () { addRow(); });

        $body.on('click', '.remove-item', function () {
            if ($body.find('tr').length > 1) {
                $(this).closest('tr').remove();
            }
        });

        $body.on('change', '.item-material', function () {
            $(this).closest('tr').find('.item-unit').text($(this).find('option:selected').data('unit') || '');
        });

        rows.forEach(addRow);
    });
</script>
