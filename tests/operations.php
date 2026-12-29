<?php
declare(strict_types=1);

use App\Controllers\Api\OperationsController;
use Core\Request;

require __DIR__.'/bootstrap.php';
foreach (['core/Request','core/Response','app/Models/Role','app/Helpers/DeskAccess',
    'app/Helpers/DeskRows','app/Controllers/Api/OperationsController'] as $file) {
    require "$file.php";
}
function auth_id(): int { return 77; }
function auth(): array { return ['id'=>77,'role'=>$GLOBALS['role']]; }

db()->query('CREATE TEMPORARY TABLE roles (slug VARCHAR(40), permissions TEXT)');
db()->query('CREATE TEMPORARY TABLE crm_clients (id INT PRIMARY KEY, assigned_to INT)');
db()->query('INSERT INTO crm_clients VALUES (1,77),(2,78)');
foreach (['assigned','all'] as $role) {
    db()->query('INSERT INTO roles VALUES (?,?)',[$role,json_encode([
        'permissions'=>['clients.view','clients.edit','notes.view','notes.create'],
        'scopes'=>['clients'=>$role,'notes'=>'assigned'],
    ])]);
}
$api=new OperationsController();
$_POST=['client_id'=>2];
check($api->write(new Request(),'notes','new')->getStatusCode()===403,
    'Assigned notes require client ownership even with unrestricted client visibility');
$role='assigned';
$_POST=['id'=>2,'assigned_to'=>78];
check($api->write(new Request(),'clients','save')->getStatusCode()===403,
    'Deny editing records outside the assigned scope');
$_POST=['id'=>1,'assigned_to'=>78];
check($api->write(new Request(),'clients','save')->getStatusCode()===403,
    'Editing a client cannot override the assignment permission');
check($api->write(new Request(),'clients','delete')->getStatusCode()===403,
    'Editing a client cannot override the deletion permission');
check($api->workload(new Request())->getStatusCode()===403,
    'Project task calendar requires delivery access');
