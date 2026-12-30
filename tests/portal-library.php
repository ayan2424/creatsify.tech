<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Portal\Library;
Library::ensure();
function unavailable(callable $fn,string $test): void {
    try { $fn(); } catch (DomainException) { check(true,$test);return; }
    throw new RuntimeException($test);
}
$id=(int)db()->insert('crm_clients',['name'=>'Library test','email'=>bin2hex(random_bytes(6)).'@example.invalid']);
$sale=bin2hex(random_bytes(14));
$project=(int)db()->insert('projects',['title'=>'Studio tools','slug'=>$sale,'gumroad_product_id'=>$sale]);
$dir="storage/software/$project";
try {
    if (file_exists($dir) || !mkdir($dir,0700,true)) throw new RuntimeException('Test directory unavailable');
    db()->insert('gumroad_sales',['sale_id'=>$sale,'project_id'=>$project,'product_id'=>$sale,'revoked'=>0,'amount_minor'=>5000,'currency'=>'USD']);
    check(!Library::read($id),'Unlinked purchase stays private');
    $order=(int)db()->insert('client_purchases',['client_id'=>$id,'sale_id'=>$sale,'staff_id'=>1]);
    $zip="PK\x05\x06".str_repeat("\0",18);
    file_put_contents("$dir/1.0.zip",$zip);
    file_put_contents("$dir/2.0.zip",$zip);
    $release=['sha256'=>hash('sha256',$zip),'notes'=>'New workspace tools'];
    file_put_contents("$dir/catalogue.json",json_encode(['product'=>$sale,'installation'=>'Extract the archive and follow the setup guide.',
        'purchases'=>[$order=>['sale'=>$sale,'versions'=>['1.0'],'license'=>'Example license']],
        'releases'=>['1.0'=>$release,'2.0'=>$release]]));
    check(count(Library::read($id)[0]['versions'])===1,'Only assigned versions appear');
    unavailable(fn()=>Library::authorize($id,$order,'2.0'),'Reject upgrade outside license');
    unavailable(fn()=>Library::authorize($id+1,$order,'1.0'),'Reject other clients');
    $grant=Library::authorize($id,$order,'1.0');
    unavailable(fn()=>Library::open($id,['expires'=>1]+$grant),'Reject expired download');
    [$stream]=Library::open($id,$grant);
    check(stream_get_contents($stream)===$zip,'Authorized file matches manifest');
    fclose($stream);
    file_put_contents("$dir/1.0.zip",'changed');
    unavailable(fn()=>Library::open($id,$grant),'Reject changed bytes');
    file_put_contents("$dir/1.0.zip",$zip);
    db()->query('UPDATE gumroad_sales SET revoked=1 WHERE sale_id=?',[$sale]);
    unavailable(fn()=>Library::open($id,$grant),'Refund invalidates prepared ticket');
    check(!Library::read($id),'Refund removes product');
} finally {
    if (isset($order)) {
        foreach (['1.0.zip','2.0.zip','catalogue.json'] as $name) if(is_file("$dir/$name")) unlink("$dir/$name");
        rmdir($dir);
        db()->query('DELETE FROM client_purchases WHERE id=?',[$order]);
    }
    db()->query('DELETE FROM gumroad_sales WHERE sale_id=?',[$sale]);
    db()->query('DELETE FROM projects WHERE id=?',[$project]);
    db()->query('DELETE FROM crm_clients WHERE id=?',[$id]);
}
