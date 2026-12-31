<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\StaffDrafts;
use Core\{Request,Response};

final class StaffAssistantController
{
    public function handle(Request $request): Response
    {
        $type=(string)$request->input('type','');
        $headers=['Cache-Control'=>'private, no-store'];
        try {
            if ($request->getMethod()==='POST') {
                $data=['draft'=>StaffDrafts::draft($type,(int)$request->input('id'))];
            } else {
                $data=$type===''?['options'=>StaffDrafts::options()]:['rows'=>StaffDrafts::matches($type,(string)$request->get('q'))];
            }
            return Response::json($data,200,$headers);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],403,$headers);
        }
    }
}
