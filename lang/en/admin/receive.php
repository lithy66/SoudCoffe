<?php

return [
    'title'            => 'Receive Purchase Order',
    'receive'          => 'Receive',
    'confirm'          => 'Confirm Receipt',
    'done'             => 'Receipt recorded and stock updated',
    'ordered'          => 'Ordered',
    'received_before'  => 'Received Before',
    'remaining'        => 'Remaining',
    'receive_quantity' => 'Receive Quantity',
    'batch_auto'       => 'Auto if left empty',
    'perishable'       => 'Perishable material',
    'fully_received'   => 'Fully received',

    // Validation messages
    'not_receivable'        => 'This order cannot be received in its current status.',
    'nothing_to_receive'    => 'Enter a receive quantity for at least one item.',
    'qty_exceeds'           => 'The quantity is more than the remaining (:max)',
    'expiry_required'       => 'An expiry date is required for this material',
    'expiry_before_received' => 'The expiry date cannot be before the received date',
    'batch_exists'          => 'This batch number is already used for this material in this warehouse',
    'received_future'       => 'The received date cannot be in the future',
];
