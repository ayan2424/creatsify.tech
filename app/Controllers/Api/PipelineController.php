<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\DeskAccess;
use App\Models\LeadPipeline;
use Core\{Request,Response};

final class PipelineController
{
    public function handle(Request $request, string $action='board'): Response
    {
        try {
            if (!DeskAccess::can('inquiries.view')) throw new \DomainException('Inquiries permission required.',403);
            LeadPipeline::ensure();
            $input=$request->all();
            if ($request->getMethod()==='GET') {
                $rows=isset($input['review'])
                    ? ['review'=>LeadPipeline::review((int)$input['review'])]
                    : LeadPipeline::board((string)($input['q']??''),(string)($input['lane']??''),(int)($input['page']??1),!empty($input['due']));
                return Response::json($rows,200,['Cache-Control'=>'private, no-store']);
            }
            match ($action) {
                'settings'=>LeadPipeline::configure($input),
                'save'=>LeadPipeline::save($input),
                'merge'=>LeadPipeline::merge($input),
                default=>throw new \DomainException('Unknown pipeline action.'),
            };
            audit_log('pipeline_'.$action,'inquiries',(int)($input['id']??0),'Lead pipeline updated');
            return Response::json(['success'=>true]);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422);
        }
    }
}
