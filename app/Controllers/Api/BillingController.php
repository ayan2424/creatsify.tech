<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\{BillingPdf,DeskAccess,Mailer};
use App\Models\{Billing,BillingBook};
use Core\{Request,Response};

final class BillingController
{
    public function handle(Request $req): Response
    {
        $headers=['Cache-Control'=>'private, no-store'];
        try {
            if (!DeskAccess::can('billing.view')) throw new \DomainException('Billing access required.',403);
            $client=(int)$req->input('client');
            $id=(int)$req->input('invoice');
            Billing::ensure();
            if ($req->getMethod()==='POST') {
                if ($req->input('kind')==='issue') {
                    $id=Billing::issue($client,$req->all());
                    audit_log('invoice_issue','billing_invoice',$id,'Issued invoice');
                } else {
                    $entry=Billing::post($client,$id,$req->all(),static fn($email,$number,$date,$balance)=>
                        (new Mailer())->send($email,"Invoice reminder · $number",
                            "<p>Invoice $number has a balance of <strong>$balance</strong> due $date.</p><p>If you have already paid, please disregard this reminder.</p>"));
                    audit_log('invoice_entry','billing_invoice',$id,'Recorded '.$req->input('kind').' #'.$entry);
                }
                return Response::json(['id'=>$id],201,$headers);
            }
            if ($req->get('sources')==='1') return Response::json(BillingBook::sources($client),200,$headers);
            $pdf=$req->get('format')==='pdf';
            $data=$id?BillingBook::invoice($client,$id,$pdf):BillingBook::browse($client,(int)$req->get('page',1),$pdf);
            if (!$pdf) return Response::json($data,200,$headers);
            $receipt=(int)$req->get('receipt');
            $file=BillingPdf::render($data,$receipt);
            $name=$id?($receipt?"Receipt-$receipt":Billing::number($id)):"Statement-$client";
            audit_log('billing_pdf',$id?'billing_invoice':'crm_client',$id?:$client,'Exported '.$name);
            return new Response($file,200,$headers+['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="Creatsify-'.$name.'.pdf"']);
        } catch (\DomainException $e) {
            return Response::json(['error'=>$e->getMessage()],$e->getCode()?:422,$headers);
        }
    }
}
