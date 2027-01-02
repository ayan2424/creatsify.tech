<?php
declare(strict_types=1);
use App\Models\{Project,GumroadCheckout};
use App\Controllers\GumroadWebhookController as Sales;
require __DIR__.'/bootstrap.php';
require 'app/Models/Project.php';
require 'app/Controllers/GumroadWebhookController.php';
$ddl = db()->fetchOne("SHOW CREATE TABLE projects")['Create Table'];
db()->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
Project::ensureColumnsExist();
$row = ['title'=>'Shop','slug'=>'cheetah-enterprise','status'=>'For sale','price'=>'$19','gumroad_product_id'=>'item'];
check(Project::offer($row)['checkout_mode']==='inquiry','Fall back to inquiry without a checkout link');
foreach (['https://gumroad.com.example.org/l/x','https://gumroad.com@invalid.org/l/x','/local','http://gumroad.com/l/x'] as $url) {
    check(!Project::checkoutUrl($url),'Reject unofficial checkout link');
}
$row['gumroad_url']='https://example.gumroad.com/l/test';
check(Project::offer($row)['checkout_mode']==='inquiry','An unverified product must not enable direct checkout');
$user=['id'=>'owner'];
$product=['id'=>'item','published'=>true,'short_url'=>$row['gumroad_url']];
$row['gumroad_verified']=GumroadCheckout::matchProduct($row,'owner',$user,$product);
check(GumroadCheckout::matchesSeller($row,'owner'),'Match exact seller and edition');
check(!GumroadCheckout::matchesSeller($row,'other'),'Changing seller invalidates approval');
foreach (['slug'=>'cheetah-lite','gumroad_product_id'=>'another','gumroad_url'=>'https://example.gumroad.com/l/other'] as $field=>$change) {
    check(!GumroadCheckout::matchesSeller([$field=>$change]+$row,'owner'),"Invalidate checkout after changing $field");
}
foreach (['id'=>'different','user_id'=>'another-seller','published'=>false,'short_url'=>'https://example.gumroad.com/l/other'] as $field=>$change) {
    try {
        GumroadCheckout::matchProduct($row,'owner',$user,[$field=>$change]+$product);
        throw new RuntimeException("Unexpected verification for $field");
    } catch (InvalidArgumentException) {
        check(true,"Reject incorrect $field");
    }
}
check(!isset(Project::offer($row)['gumroad_verified']),'Never publish verification data');
check(Project::offer(['sale_mode'=>'unavailable']+$row)['gumroad_url']===null,'Hide retired checkout');
Project::create($row);
db()->query('CREATE TEMPORARY TABLE gumroad_sales (sale_id VARBINARY(128) PRIMARY KEY, product_id VARBINARY(128), project_id INT, amount_minor INT, currency CHAR(3), revoked TINYINT)');
$sale = ['id'=>'abc','product_id'=>'item','price'=>1900,'currency'=>'usd','seller_id'=>'owner'];
check(!Sales::record(['test'=>true]+$sale,'abc','owner'),'Do not grant access to provider test purchases');
check(!Sales::record(['product_id'=>'unknown']+$sale,'abc','owner'),'Unknown mapping rejected');
check(!Sales::record($sale,'other','owner') && !Sales::record($sale,'abc','other'),'Reject wrong sale and seller');
check(Sales::record($sale,'abc','owner') && Sales::record($sale,'abc','owner'),'Handle duplicate sale');
check(!Sales::record(['product_id'=>'other-edition']+$sale,'abc','owner'),'Reject cross-edition replay');
Sales::record(['refunded'=>true]+$sale,'abc','owner');
Sales::record($sale,'abc','owner');
$rows = db()->fetchAll('SELECT * FROM gumroad_sales');
check(count($rows)===1 && (int)$rows[0]['revoked']===1,'Refund stays revoked after replay');
