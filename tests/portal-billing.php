<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Portal\Accounts;
use App\Models\{Billing,BillingBook};
function auth_id(): int { return 11; }
function auth(): array { return ['id'=>11,'role'=>'super_admin']; }
Accounts::ensure();
$id=(int)db()->insert('crm_clients',['name'=>'Test client','email'=>bin2hex(random_bytes(6)).'@example.invalid']);
try {
    $bill=Billing::issue($id,['nonce'=>bin2hex(random_bytes(16)),'due_date'=>'2099-05-01','currency'=>'USD','amount'=>'2500','title'=>'Store design','tax'=>'8']);
    $payment=null;
    foreach (['payment'=>'1000.25','refund'=>'40','expense'=>'500','credit'=>'100'] as $kind=>$amount) {
        $entry=Billing::post($id,$bill,['kind'=>$kind,'amount'=>$amount,'nonce'=>bin2hex(random_bytes(16)),
            'reference'=>'Internal '.$kind,'currency'=>'USD','payment_id'=>$kind==='refund'?$payment:null]);
        if ($kind==='payment') $payment=$entry;
    }
    $item=Accounts::read($id)['items'][0];
    check($item['balance_minor']===163975 && BillingBook::invoice($id,$bill)['balance_minor']===$item['balance_minor'],'Portal reconciles tax, payment, refund and credit with staff ledger');
    check(count($item['entries'])===3 && !str_contains(json_encode($item),'Internal'),'No internal expenses or references');
    check(!Accounts::read($id+1)['items'],'Other clients cannot list invoices');
    try { Accounts::invoice($id+1,$bill);throw new RuntimeException('Cross-account invoice'); }
    catch (DomainException $e) { check($e->getCode()===404,'Other clients cannot download invoices'); }
} finally {
    if (isset($bill)) {
        db()->query('DELETE FROM billing_entries WHERE invoice_id=?',[$bill]);
        db()->query('DELETE FROM billing_invoices WHERE id=?',[$bill]);
    }
    db()->query('DELETE FROM crm_clients WHERE id=?',[$id]);
}
