<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\EstimatePdf;
use App\Models\{ScopeEstimate,ServicePackage};
use Core\{Request,Response};

final class EstimateController
{
    public function preview(Request $request): Response
    {
        $headers = ['Cache-Control'=>'private, no-store', 'X-Content-Type-Options'=>'nosniff'];
        try {
            if ($request->input('_hp_check','') !== '') throw new \DomainException('Invalid request.', 422);
            ServicePackage::ensureTableExists();
            $input = $request->input('estimate');
            if ($request->input('pdf') !== true) {
                $estimate = ScopeEstimate::calculate(ScopeEstimate::selection($input));
                return Response::json(['estimate'=>$estimate], 200, $headers);
            }
            $estimate = ScopeEstimate::confirmed($input, $request->input('message',''), $request->input('timeline',''));
            $recent = array_filter(session()->get('estimate_downloads', []), static fn($t)=>$t>time()-60);
            if (count($recent)>=6) throw new \DomainException('Please wait a minute before downloading again.', 429);
            session()->set('estimate_downloads', [...$recent, time()]);
            $pdf=EstimatePdf::render($estimate);
            \App\Models\Traffic::record('estimate_complete');
            return new Response($pdf, 200, $headers + ['Content-Type'=>'application/pdf',
                'Content-Disposition'=>'attachment; filename="Creatsify-estimate-'.$estimate['issued'].'.pdf"']);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()], $e->getCode(), $headers);
        } catch (\Throwable $error) {
            error_log(sprintf("Estimate failed %s %s %d", get_class($error), basename($error->getFile()), $error->getLine()));
            return Response::json(['error'=>'Estimate unavailable. Please retry in a moment.'], 503, $headers);
        }
    }
}
