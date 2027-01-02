<?php
declare(strict_types=1);
use App\Controllers\GumroadWebhookController;
use App\Models\{AgencyProject,Billing,BusinessReport,ClientHistory,Delivery,Proposal,TeamMember};
use App\Payments\Orders;

require __DIR__.'/bootstrap.php';
require 'app/Models/BusinessReport.php';

// 1. Core operational periods (preserved compatibility across year boundary).
db()->query("CREATE TEMPORARY TABLE inquiries (created_at DATETIME,archived_at DATETIME)");
db()->query("CREATE TEMPORARY TABLE crm_clients (created_at DATETIME,inquiry_id INT)");
db()->query("CREATE TEMPORARY TABLE agency_projects (created_at DATETIME,delivered_at DATETIME,status VARCHAR(20))");
db()->query("CREATE TEMPORARY TABLE chat_messages (id INT,session_id INT,sender_type VARCHAR(20),created_at DATETIME)");
db()->query("INSERT INTO inquiries VALUES ('2025-12-29',NULL),('2026-01-01',NULL),('2026-01-01',NOW()),('2026-01-03',NULL)");
db()->query("INSERT INTO crm_clients VALUES ('2026-01-01',1),('2026-01-01',NULL)");
db()->query("INSERT INTO agency_projects VALUES ('2025-12-14','2026-01-01','delivered'),('2026-01-02',NULL,'planning')");
db()->query("INSERT INTO chat_messages VALUES (1,1,'admin','2025-12-22'),(2,1,'admin','2026-01-01'),
    (3,2,'bot','2026-01-01'),(4,2,'admin','2026-01-02')");
$now=new DateTimeImmutable('2026-01-02');
$weeks=BusinessReport::periods('week',$now);
$months=BusinessReport::periods('month',$now);
check($weeks[0]===['from'=>'2025-12-29','to'=>'2026-01-02','leads'=>2,'transfers'=>1,'started'=>1,
    'delivered'=>1,'replies'=>1],'ISO week crosses year and excludes future, archived and duplicate replies');
check(count($months)===6 && $months[0]['leads']===1 && $months[1]['leads']===1 && $months[2]['leads']===0,
    'Month boundaries preserve periods without events');
check($months[0]['delivered']===1 && $months[1]['started']===1 && $months[1]['delivered']===0,
    'Delivery and creation use different dates');

// 2. P1.5 Ledger-backed revenue intelligence, win/loss ratios, margins and role scopes.
foreach (['inquiries','crm_clients','agency_projects','chat_messages'] as $drop) {
    db()->query("DROP TEMPORARY TABLE $drop");
}
function auth_id(): int { return 11; }
function auth(): array { return ['id'=>11,'role'=>$GLOBALS['role']]; }

TeamMember::ensureTableExists();
AgencyProject::ensureSchema();
Proposal::ensure();
Billing::ensure();
Orders::ensure();
GumroadWebhookController::ensure();
ClientHistory::ensure();
Delivery::ensure();

foreach (['inquiries','crm_clients','team_members','agency_projects','agency_project_members','chat_messages',
    'proposal_versions','proposal_reviews','billing_invoices','billing_entries','payment_cycles',
    'payment_renewals','gumroad_sales','client_purchases','projects','delivery_time'] as $t) {
    db()->query("CREATE TEMPORARY TABLE test_$t LIKE $t");
    db()->query("ALTER TABLE test_$t RENAME TO $t");
}
db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40),permissions TEXT)');
db()->insert('roles',['slug'=>'assigned_mgr','permissions'=>json_encode([
    'permissions'=>['overview.view','proposals.view','billing.view','billing.export','delivery-finance.view','agency-projects.view'],
    'scopes'=>['proposals'=>'assigned','billing'=>'assigned','delivery-finance'=>'assigned','agency-projects'=>'assigned'],
])]);
db()->insert('roles',['slug'=>'billing_only','permissions'=>json_encode([
    'permissions'=>['overview.view','billing.view','analytics.export'],
    'scopes'=>['billing'=>'all','analytics'=>'all'],
])]);
db()->insert('roles',['slug'=>'overview_only','permissions'=>json_encode([
    'permissions'=>['overview.view'],
    'scopes'=>[],
])]);

// Clients & team member for staff #11
db()->insert('crm_clients',['id'=>1,'assigned_to'=>11,'name'=>'Acme Corp','email'=>'acme@example.invalid','source'=>'Referral','deal_value'=>99999.00,'currency'=>'USD','created_at'=>'2026-01-01 09:00:00']);
db()->insert('crm_clients',['id'=>2,'assigned_to'=>22,'name'=>'Beta Studio','email'=>'beta@example.invalid','source'=>'Google Ads','deal_value'=>50000.00,'currency'=>'PKR','created_at'=>'2026-01-01 09:00:00']);
db()->insert('team_members',['id'=>1,'user_id'=>11,'name'=>'Lead Dev','slug'=>'lead-dev','role_title'=>'Lead','is_active'=>1]);

// Projects (deal_value must never be counted as cash received)
db()->insert('agency_projects',['id'=>1,'project_code'=>'PR-1','client_id'=>1,'title'=>'Acme Web Portal','project_type'=>'Web Development','status'=>'active','currency'=>'USD','deal_value'=>5000.00,'created_at'=>'2025-12-20 10:00:00']);
db()->insert('agency_projects',['id'=>2,'project_code'=>'PR-2','client_id'=>2,'title'=>'Beta Mobile App','project_type'=>'Mobile App','status'=>'active','currency'=>'PKR','deal_value'=>200000.00,'created_at'=>'2025-12-20 10:00:00']);
db()->insert('agency_project_members',['agency_project_id'=>1,'team_member_id'=>1,'delivery_role'=>'Lead','allocation_percent'=>100]);

// Public software product
db()->insert('projects',['id'=>10,'title'=>'Cheetah Courier','slug'=>'cheetah','category'=>'SaaS','description'=>'Script','status'=>'published']);

// Invoices:
// #1 Acme USD recurring original invoice: 1000.00 total, 800.00 paid, 50.00 credit -> 150.00 overdue (due 2025-12-20)
//    Entries in window: +1000.00 payment, -200.00 refund (= 800.00 net), +50.00 credit (not cash), +100.00 expense
db()->insert('billing_invoices',['id'=>1,'client_id'=>1,'project_id'=>1,'nonce'=>str_repeat('1',32),'title'=>'Retainer Jan','currency'=>'USD','total_minor'=>100000,'paid_minor'=>80000,'credit_minor'=>5000,'cancelled'=>0,'due_date'=>'2025-12-20','snapshot'=>'{}','created_by'=>11,'created_at'=>'2025-12-15 10:00:00']);
db()->insert('payment_cycles',['invoice_id'=>1,'kind'=>'maintenance','next_due'=>'2026-02-01','anchor_day'=>1,'months'=>1,'enabled'=>1,'revision'=>1]);
db()->insert('billing_entries',['invoice_id'=>1,'kind'=>'payment','amount_minor'=>100000,'reference'=>'PAY-1','provider'=>0,'dedupe'=>hash('sha256','e1'),'created_by'=>11,'created_at'=>'2025-12-30 12:00:00']);
db()->insert('billing_entries',['invoice_id'=>1,'kind'=>'refund','amount_minor'=>20000,'reference'=>'REF-1','provider'=>0,'dedupe'=>hash('sha256','e2'),'created_by'=>11,'created_at'=>'2026-01-01 12:00:00']);
db()->insert('billing_entries',['invoice_id'=>1,'kind'=>'credit','amount_minor'=>5000,'reference'=>'CRD-1','provider'=>0,'dedupe'=>hash('sha256','e3'),'created_by'=>11,'created_at'=>'2026-01-01 12:30:00']);
db()->insert('billing_entries',['invoice_id'=>1,'kind'=>'expense','amount_minor'=>10000,'reference'=>'EXP-1','provider'=>0,'dedupe'=>hash('sha256','e4'),'created_by'=>11,'created_at'=>'2026-01-01 13:00:00']);

// #2 Acme USD fully refunded invoice (must NOT skew paid order count!)
db()->insert('billing_invoices',['id'=>2,'client_id'=>1,'project_id'=>1,'nonce'=>str_repeat('2',32),'title'=>'Refunded Addon','currency'=>'USD','total_minor'=>20000,'paid_minor'=>0,'credit_minor'=>0,'cancelled'=>0,'due_date'=>'2026-02-01','snapshot'=>'{}','created_by'=>11,'created_at'=>'2025-12-28 10:00:00']);
db()->insert('billing_entries',['invoice_id'=>2,'kind'=>'payment','amount_minor'=>20000,'reference'=>'PAY-2','provider'=>0,'dedupe'=>hash('sha256','e5'),'created_by'=>11,'created_at'=>'2025-12-29 10:00:00']);
db()->insert('billing_entries',['invoice_id'=>2,'kind'=>'refund','amount_minor'=>20000,'reference'=>'REF-2','provider'=>0,'dedupe'=>hash('sha256','e6'),'created_by'=>11,'created_at'=>'2025-12-29 11:00:00']);

// #3 Cancelled invoice (must be excluded from outstanding and revenue)
db()->insert('billing_invoices',['id'=>3,'client_id'=>1,'project_id'=>1,'nonce'=>str_repeat('3',32),'title'=>'Cancelled','currency'=>'USD','total_minor'=>90000,'paid_minor'=>0,'credit_minor'=>0,'cancelled'=>1,'due_date'=>'2025-12-01','snapshot'=>'{}','created_by'=>11,'created_at'=>'2025-12-01 10:00:00']);

// #4 Beta PKR invoice: 50000.00 PKR total, 30000.00 PKR paid, 20000.00 PKR open (not overdue, due 2026-02-15)
db()->insert('billing_invoices',['id'=>4,'client_id'=>2,'project_id'=>2,'nonce'=>str_repeat('4',32),'title'=>'Beta Milestone','currency'=>'PKR','total_minor'=>5000000,'paid_minor'=>3000000,'credit_minor'=>0,'cancelled'=>0,'due_date'=>'2026-02-15','snapshot'=>'{}','created_by'=>11,'created_at'=>'2025-12-28 10:00:00']);
db()->insert('billing_entries',['invoice_id'=>4,'kind'=>'payment','amount_minor'=>3000000,'reference'=>'PAY-4','provider'=>0,'dedupe'=>hash('sha256','e7'),'created_by'=>11,'created_at'=>'2026-01-01 10:00:00']);

// Verified & revoked Gumroad sales
db()->insert('gumroad_sales',['sale_id'=>'g1','product_id'=>'prod1','project_id'=>10,'amount_minor'=>10000,'currency'=>'USD','revoked'=>0,'created_at'=>'2026-01-01 15:00:00']);
db()->insert('gumroad_sales',['sale_id'=>'g2','product_id'=>'prod1','project_id'=>10,'amount_minor'=>9900,'currency'=>'USD','revoked'=>1,'created_at'=>'2026-01-01 16:00:00']);
db()->insert('gumroad_sales',['sale_id'=>'g3','product_id'=>'prod1','project_id'=>10,'amount_minor'=>20000,'currency'=>'USD','revoked'=>0,'created_at'=>'2026-01-01 17:00:00']);
db()->insert('client_purchases',['client_id'=>1,'sale_id'=>'g1','staff_id'=>11]);

// Delivery labor time: Project 1 priced (200.00 USD), Project 2 has one unpriced entry (hides PKR margin!)
db()->insert('delivery_time',['project_id'=>1,'user_id'=>11,'task_id'=>1,'work_date'=>'2025-12-31','minutes'=>120,'description'=>'API build','cost_minor'=>20000,'bill_minor'=>40000]);
db()->insert('delivery_time',['project_id'=>2,'user_id'=>11,'task_id'=>2,'work_date'=>'2025-12-31','minutes'=>60,'description'=>'Unpriced task','cost_minor'=>null,'bill_minor'=>null]);

// Proposals: 2 accepted (1 Acme USD 3000, 1 Beta PKR 100000), 1 declined (Acme), 1 unverified (ignored)
db()->insert('proposal_versions',['id'=>1,'client_id'=>1,'series'=>str_repeat('a',32),'revision'=>1,'author_id'=>11,'title'=>'Acme Scope','total_minor'=>300000,'currency'=>'USD','snapshot'=>'{}']);
db()->insert('proposal_versions',['id'=>2,'client_id'=>2,'series'=>str_repeat('b',32),'revision'=>1,'author_id'=>11,'title'=>'Beta Scope','total_minor'=>10000000,'currency'=>'PKR','snapshot'=>'{}']);
db()->insert('proposal_versions',['id'=>3,'client_id'=>1,'series'=>str_repeat('c',32),'revision'=>1,'author_id'=>11,'title'=>'Acme Lost','total_minor'=>50000,'currency'=>'USD','snapshot'=>'{}']);
$ts=(new DateTimeImmutable('2026-01-01 14:00:00'))->getTimestamp();
db()->insert('proposal_reviews',['version_id'=>1,'staff_id'=>11,'token_digest'=>hash('sha256','p1'),'snapshot_digest'=>hash('sha256','{}'),'email'=>'acme@example.invalid','issued'=>$ts-60,'expires'=>$ts+3600,'state'=>'accepted','closed'=>$ts,'verified'=>$ts,'signer'=>'Acme']);
db()->insert('proposal_reviews',['version_id'=>2,'staff_id'=>11,'token_digest'=>hash('sha256','p2'),'snapshot_digest'=>hash('sha256','{}'),'email'=>'beta@example.invalid','issued'=>$ts-60,'expires'=>$ts+3600,'state'=>'accepted','closed'=>$ts,'verified'=>$ts,'signer'=>'Beta']);
db()->insert('proposal_reviews',['version_id'=>3,'staff_id'=>11,'token_digest'=>hash('sha256','p3'),'snapshot_digest'=>hash('sha256','{}'),'email'=>'acme@example.invalid','issued'=>$ts-60,'expires'=>$ts+3600,'state'=>'declined','closed'=>$ts,'verified'=>$ts,'signer'=>'Acme']);
db()->insert('proposal_reviews',['version_id'=>1,'staff_id'=>11,'token_digest'=>hash('sha256','p4'),'snapshot_digest'=>hash('sha256','{}'),'email'=>'acme@example.invalid','issued'=>$ts-60,'expires'=>$ts+3600,'state'=>'accepted','closed'=>$ts,'verified'=>null,'signer'=>'Fake']);

// Super Admin check: full per-currency reconciliation
$GLOBALS['role']='super_admin';
$full=BusinessReport::performance('week',$now);
check($full['proposals']['won']===2 && $full['proposals']['lost']===1 && $full['proposals']['win_rate']===66.7,
    'Proposal win/loss counts verified decisions only and calculates win rate');
check(count($full['proposals']['averages'])===2 && $full['proposals']['averages'][0]['currency']==='PKR'
    && $full['proposals']['averages'][1]['currency']==='USD' && $full['proposals']['averages'][1]['average']==='3000.00',
    'Proposal averages stay separated by currency');
$byCur=array_column($full['finance']['summary'],null,'currency');
check(array_keys($byCur)===['PKR','USD'],'Ledger summary separates PKR and USD without mixing currencies');
// USD: invoice_net = 800.00, software_net = 100.00 (g1) + 200.00 (g3) = 300.00 (g2 revoked excluded), received = 1100.00
// paid_orders = 1 net-positive invoice (#1; #2 fully refunded excluded) + 2 Gumroad sales = 3 -> avg = 366.66
// recurring = 800.00 (1 schedule), outstanding = 150.00 (#1) + 200.00 (#2) = 350.00, overdue = 150.00 (#1)
// expenses = 100.00, labor = 200.00, gross_margin = 1100 - 100 - 200 = 800.00 (72.7%)
$usd=$byCur['USD'];
check($usd['invoice_net']==='800.00' && $usd['software_net']==='300.00' && $usd['received']==='1100.00',
    'USD receipts reconcile invoice payments minus refunds plus non-revoked Gumroad sales');
check($usd['paid_orders']===3 && $usd['average_order']==='366.66',
    'Average order excludes fully refunded invoices and revoked sales');
check($usd['recurring']==='800.00' && $usd['recurring_schedules']===1,
    'Recurring revenue and active schedule counts match payment cycles');
check($usd['outstanding']==='350.00' && $usd['overdue']==='150.00',
    'Outstanding and overdue balances deduct credits and exclude cancelled invoices');
check($usd['expenses']==='100.00' && $usd['labor_cost']==='200.00' && $usd['gross_margin']==='800.00' && $usd['margin_rate']===72.7,
    'USD gross margin subtracts recorded expenses and priced labor when all time is priced');
// PKR: received = 30000.00, outstanding = 20000.00, overdue = 0.00, unpriced_entries = 1 -> gross_margin hidden (null)!
$pkr=$byCur['PKR'];
check($pkr['received']==='30000.00' && $pkr['outstanding']==='20000.00' && $pkr['overdue']==='0.00'
    && $pkr['unpriced_entries']===1 && $pkr['gross_margin']===null && $pkr['margin_rate']===null,
    'Unpriced labor hides gross margin instead of overstating profitability');
check(count($full['finance']['by_client'])===2 && count($full['finance']['by_service'])>=3 && count($full['finance']['by_source'])>=3,
    'Revenue breakdowns populate by client, service/product and acquisition source');
$projById=array_column($full['finance']['projects'],null,'id');
check($projById[1]['margin']==='500.00' && $projById[2]['margin']===null,
    'Project profitability computes margin for priced projects and hides incomplete ones');

// Assigned manager scope: sees ONLY Acme (id=1), linked sale g1 (100.00), excludes Beta & unlinked g3!
$GLOBALS['role']='assigned_mgr';
$scoped=BusinessReport::performance('week',$now);
check($scoped['proposals']['won']===1 && $scoped['proposals']['lost']===1 && $scoped['proposals']['win_rate']===50.0,
    'Assigned proposal scope excludes other clients');
check($scoped['finance']['currencies']===['USD'] && $scoped['finance']['summary'][0]['received']==='900.00',
    'Assigned billing scope restricts invoices and Gumroad sales to assigned clients');
check(count($scoped['finance']['projects'])===1 && $scoped['finance']['projects'][0]['id']===1,
    'Assigned project profitability hides unassigned projects');

// Billing-only without delivery-finance or billing.export: hides labor, margin, project profitability, and finance CSV columns!
$GLOBALS['role']='billing_only';
$billOnly=BusinessReport::performance('week',$now);
check($billOnly['proposals']===null && $billOnly['finance']['can_cost']===false
    && $billOnly['finance']['summary'][0]['labor_cost']===null && $billOnly['finance']['summary'][0]['gross_margin']===null
    && $billOnly['finance']['projects']===[],
    'Billing-only role hides delivery labor costs, gross margins and project profitability');
$csvNoBillingExport=BusinessReport::exportRows('week',$now);
check(!in_array('received_USD',$csvNoBillingExport['columns'],true),
    'CSV export omits financial columns without billing.export permission');

$GLOBALS['role']='super_admin';
$csvFull=BusinessReport::exportRows('week',$now);
check(in_array('won',$csvFull['columns'],true) && in_array('received_USD',$csvFull['columns'],true)
    && $csvFull['rows'][0]['received_USD']==='1100.00' && $csvFull['rows'][0]['expenses_USD']==='100.00',
    'Authorized CSV export reconciles weekly period totals per currency');

// Overview-only role: zero proposal or financial data exposed!
$GLOBALS['role']='overview_only';
$min=BusinessReport::performance('week',$now);
check($min['proposals']===null && $min['finance']===null && $min['can_export']===false,
    'Overview-only role receives operational periods with financial and proposal sections hidden');

$GLOBALS['role']='super_admin';
foreach ([2=>12,3=>1,4=>3] as $id=>$months) {
    db()->insert('payment_cycles',['invoice_id'=>$id,'kind'=>'subscription','months'=>$months,
        'next_due'=>'2026-01-31','anchor_day'=>31,'enabled'=>1]);
}
db()->query('UPDATE billing_invoices SET total_minor=132000,snapshot=? WHERE id=2',[json_encode(['subtotal'=>120000])]);
$monthly=array_column(BusinessReport::performance('month',$now)['finance']['summary'],null,'currency');
check($monthly['USD']['mrr']==='1100.00' && $monthly['USD']['recurring_schedules']===2,
    'Monthly and annual overlap, USD 1200 per year adds 100 before tax and cancellation excluded');
check($monthly['USD']['recurring']==='800.00' && $monthly['USD']['renewal_forecast']==='1320.00',
    'Refunds affect cash separately from active agreements and next 30 days');
check($monthly['PKR']['mrr']==='16666.67','Quarterly agreement rounds once in own currency');
$csv=BusinessReport::exportRows('week',$now);
check($csv['rows'][0]['current_mrr_USD']==='1100.00' && $csv['rows'][1]['current_mrr_USD']==='','Point-in-time values exported once');
db()->query('UPDATE payment_cycles SET enabled=0 WHERE invoice_id=1');
$GLOBALS['role']='assigned_mgr';
$assigned=BusinessReport::performance('week',$now)['finance']['summary'];
check(count($assigned)===1 && $assigned[0]['mrr']==='100.00','Disabled cycles and unassigned agreements excluded');
$GLOBALS['role']='billing_only';
check(!in_array('current_mrr_USD',BusinessReport::exportRows('month',$now)['columns'],true),'Revenue export permission enforced');
