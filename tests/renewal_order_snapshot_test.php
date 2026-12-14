<?php
require __DIR__ . '/direct_payment_merge_test.php';
$kind = 'extend_user';
foreach (['saved','none','owner'] as $case) {
    $rows['user']['Processing_value_four'] = $case === 'none' ? 'dis_unrelated' : '0';
    $rows['invoice']['id_user'] = $case === 'owner' ? 2 : 1;
    $rows['service_other']['status'] = 'unpaid';
    $rows['service_other']['type'] = $kind;
    $rows['service_other']['value'] = json_encode(['code_product'=>'p', 'renewal_invoice'=>'inv',
        'renewal_coupon'=>$case === 'none' ? null : 'saved']);
    $rows['Payment_report']['price'] = 100;
    $couponAllowed = false;
    $consumed = 0;
    $ManagePanel = new PaymentMergePanel();
    $ManagePanel->succeed = true;
    $ok = DirectPayment('pay');
    checkPayment($ok === ($case === 'none') && $consumed === ($case === 'saved' ? 1 : 0), "$case failed");
    checkPayment($ManagePanel->calls === ($case === 'none' ? 1 : 0), "$case panel calls");
}
echo "Renewal order OK: saved coupon, unrelated user state, ownership transfer\n";
