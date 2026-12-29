<?php
use App\Helpers\DeskAccess;
use App\Models\SearchSettings;
use Core\Request;
use Core\Response;

if (!isset($router)) return;
$router->get('/api/v1/seo',static function(Request $request) {
    SearchSettings::ensure();
    $path = (string)$request->get('path','site');
    if ($path!=='site' && !in_array($path,SearchSettings::STATIC_PAGES,true) && !in_array($path,SearchSettings::paths(),true)) {
        return Response::json(['error'=>'Unknown route.'],404);
    }
    return Response::json(SearchSettings::read($path));
});

$router->get('/api/v1/admin/seo',static function(Request $request) {
    if (!DeskAccess::can('seo.view')) return Response::json(['error'=>'Access denied.'],403);
    SearchSettings::ensure();
    $paths = SearchSettings::paths();
    $path = (string)$request->get('path','site');
    if (!in_array($path,['site',...$paths],true)) return Response::json(['error'=>'Unknown route.'],404);
    return Response::json(['paths'=>$paths,'values'=>SearchSettings::read($path),'excluded'=>SearchSettings::excluded()],
        200,['Cache-Control'=>'private, no-store']);
},['auth','csrf','demo']);

$router->post('/api/v1/admin/seo',static function(Request $request) {
    if (!DeskAccess::can('seo.edit') || env('DEMO_MODE',false)) return Response::json(['error'=>'Access denied.'],403);
    SearchSettings::ensure();
    $path = (string)$request->input('path','');
    $values = (array)$request->input('values',[]);
    if ($path==='site' && !has_role('super_admin')) {
        $existing = SearchSettings::read('site');
        foreach (['verification','adminInstall'] as $locked) $values[$locked] = $existing[$locked];
    }
    try {
        SearchSettings::save($path,$values,(int)($values['revision']??-1),SearchSettings::paths());
    } catch (DomainException $e) {
        return Response::json(['error'=>$e->getMessage()],422);
    }
    audit_log('search_settings','seo',null,$path);
    return Response::json(['success'=>true]);
},['auth','csrf','demo']);
