<?php
declare(strict_types=1);

use App\Helpers\DeskRows;
use App\Helpers\DeskReport;
use App\Models\DeskExports;
use App\Controllers\Api\DeskListsController;
use Core\Request;

require __DIR__.'/bootstrap.php';
foreach (['core/Request','core/Response','core/CsvResponse','app/Models/Role','app/Helpers/DeskAccess',
    'app/Helpers/DeskRows','app/Models/DeskPage','app/Helpers/DeskReport','app/Models/DeskExports','app/Controllers/Api/DeskListsController'] as $file) {
    require "$file.php";
}
function auth_id(): int {return 77;}
function auth(): array {return ['id'=>77,'role'=>$GLOBALS['testRole']];}
$testRole='agent';
db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40), permissions TEXT)');
db()->query("INSERT INTO roles VALUES ('agent',?)",[json_encode(['permissions'=>['clients.view','clients.export'],'scopes'=>['clients'=>'assigned']])]);
$ddl=db()->fetchOne('SHOW CREATE TABLE crm_clients')['Create Table'];
$ddl=preg_replace('/ AUTO_INCREMENT=[0-9]+/', '', $ddl);
db()->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE',$ddl));
db()->query('CREATE TEMPORARY TABLE desk_table_settings (user_id INT, section VARCHAR(48), prefs TEXT, PRIMARY KEY(user_id,section))');
foreach(range(1,24) as $i) db()->query("INSERT INTO crm_clients(name,email,assigned_to) VALUES (?,?,?)",["Client $i","a$i@example.invalid",$i%2?77:78]);
$list = new DeskRows('clients',[]);
check($list->count()===12 && $list->rows(1)[0]['name']==='Client 23','Display only records assigned to the current account');
check((new DeskRows('clients',['ids'=>[2,3]]))->count()===1,'Selected rows obey assigned scope');
check((new DeskRows('clients',['q'=>'Client 1']))->count()===6,'Combine search and assignment scope');
$controller = new DeskListsController();
check($controller->index(new Request(),'users')->getStatusCode()===403,'Deny unauthorized resources');
$_POST = ['prefs'=>['size'=>10]];
$controller->settings(new Request(),'clients');
$_POST = [];
$_GET = ['page'=>999];
$page = json_decode($controller->index(new Request(),'clients')->getContent(),true);
check($page['page']===2 && count($page['rows'])===2 && $page['size']===10,'Apply saved page size and clamp last page');
$hash=hash_init('sha256');
foreach (DeskExports::records($list,['name'],$hash) as $_) {}
$job=['section'=>'clients','criteria'=>json_encode(['columns'=>['name']]),'fingerprint'=>hash_final($hash)];
check(DeskExports::fresh($job),'Download matching report');
db()->query('UPDATE crm_clients SET assigned_to=78 WHERE id=1');
check(!DeskExports::fresh($job),'Revoke outdated export after reassignment');
$file=tempnam(sys_get_temp_dir(),'creatsify-report-');
try {
    DeskReport::write($file,'csv','Clients',['name'],[['name'=>'=Example']]);
    check(str_contains(file_get_contents($file),"'=Example"),'Neutralize formulas in CSV');
} finally { unlink($file); }

require 'app/Models/DeskSearch.php';
function session(): object {
    static $store;
    return $store ??= new class {
        private array $data=[];
        public function get($key,$fallback) { return $this->data[$key]??$fallback; }
        public function set($key,$value) { $this->data[$key]=$value; }
    };
}
use App\Models\DeskSearch;
DeskSearch::remember('clients',3);
DeskSearch::remember('clients',1);
DeskSearch::remember('clients',5);
DeskSearch::remember('clients',3);
DeskSearch::remember('tickets',1);
check(array_column(DeskSearch::find(''),'label')===['Client 3','Client 5'],'Recent records respect current permissions, reassignment, order and duplicates');
check(!DeskSearch::find('Client 24') && !DeskSearch::find('%%') && count(DeskSearch::find('Client 23'))===1,'Scope search and escape wildcards');
db()->query('CREATE TEMPORARY TABLE desk_exports (section VARCHAR(30),user_id INT,token VARCHAR(32),expires DATETIME)');
db()->query("INSERT INTO desk_exports VALUES ('clients',77,'expired',NOW()-INTERVAL 1 HOUR)");
check($controller->download(new Request(),'clients','expired')->getStatusCode()===404,'Expired downloads stay unavailable');
