<?php
declare(strict_types=1);
namespace App\Helpers;

use App\Models\Billing;

final class BillingPdf
{
    private static function row(array $cells,bool $head=false): string
    {
        $html='<tr'.($head?' style="background-color:#112846;color:white"':'').'>';
        foreach ($cells as $cell) $html.='<td style="border-bottom:1px solid #cddbea">'.htmlspecialchars((string)$cell,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</td>';
        return $html.'</tr>';
    }

    private static function table(array $cells): string
    {
        return '<table cellpadding="8" width="100%" style="border-collapse:collapse"><thead>'.self::row($cells,true).'</thead><tbody>';
    }

    public static function render(array $data,int $receipt=0): string
    {
        $amount=Billing::decimal(...);
        if (isset($data['rows'])) {
            $title='Account statement';
            $client=$data['account'];
            $body=self::table(['Invoice','Due date','Status','Currency','Total','Credits','Net paid','Due']);
            foreach ($data['rows'] as $r) {
                $body.=self::row([$r['number'],$r['due_date'],$r['status'],$r['currency'],$amount($r['total_minor']),
                    $amount($r['credit_minor']),$amount($r['paid_minor']),$amount($r['balance_minor'])]);
            }
            $body.='</tbody></table><br>'.self::table(['Currency','Net received','Balance due']);
            foreach ($data['totals'] as $t) $body.=self::row([$t['currency'],$t['received'],$t['due']]);
        } else {
            $doc=$data['document'];
            $client=$doc['client'];
            $currency=$data['currency'];
            if ($receipt) {
                $entry=array_column($data['entries'],null,'id')[$receipt]??null;
                if (!$entry || !in_array($entry['kind'],['payment','refund'],true)) throw new \DomainException('Receipt unavailable.',404);
                $title=ucfirst($entry['kind']).' receipt · RCT-'.sprintf('%06d',$receipt);
                $body=self::table(['Invoice','Date','Description','Amount'])
                    .self::row([$data['number'],$entry['created_at'],$data['title'],$currency.' '.$amount($entry['amount_minor'])]);
            } else {
                $title='Invoice · '.$data['number'];
                $body=self::table(['Issued','Due','Status','Description'])
                    .self::row([substr($data['created_at'],0,10),$data['due_date'],$data['status'],$data['title']])
                    .'</tbody></table><br>'.self::table(['Item','Qty','Unit',$currency]);
                foreach ($doc['lines'] as $line) $body.=self::row([$line['description'],$line['qty'],$amount($line['price']),$amount($line['amount'])]);
                $body.='</tbody></table><br>'.self::table(['Summary',$currency]);
                foreach (['Subtotal'=>$doc['subtotal'],'Discount'=>$doc['discount'],'Tax ('.$amount($doc['rate']).'%)'=>$doc['tax'],
                    'Total'=>$doc['total'],'Credits'=>$data['credit_minor'],'Net paid'=>$data['paid_minor'],'Balance due'=>$data['balance_minor']] as $label=>$value) {
                    $body.=self::row([$label,$amount($value)]);
                }
                if (isset($doc['pilot'])) {
                    $pack=$doc['pilot'];
                    $body.='</tbody></table><br>'.self::table(['Agreed service','Terms'])
                        .self::row(['Pack total',$currency.' '.$amount($pack['total'])])
                        .self::row(['Balance after deposit',$currency.' '.$amount($pack['total']-$pack['deposit'])])
                        .self::row(['Base scope',implode(' · ',$pack['features'])])
                        .self::row(['Base delivery',$pack['delivery']])
                        .self::row(['Cancellation',$pack['terms']]);
                }
            }
        }
        $autoload=dirname(__DIR__,2).'/tools/exports/vendor/autoload.php';
        if (!is_file($autoload)) throw new \DomainException('Install the PDF export dependencies first.',503);
        require_once $autoload;
        $pdf=new \Mpdf\Mpdf(['tempDir'=>ReportCache::directory(),'format'=>'A4',
            'default_font'=>'dejavusans','default_font_size'=>10,'margin_top'=>24,'margin_bottom'=>20]);
        $pdf->SetTitle('Creatsify · '.$title);
        $pdf->SetHTMLHeader('<strong style="color:#005dd6;font-size:16pt">Creatsify</strong> &nbsp; / &nbsp; Studio billing');
        $pdf->SetHTMLFooter('creatsify.tech &nbsp; · &nbsp; '.date('Y-m-d').' &nbsp; · &nbsp; {PAGENO} / {nbpg}');
        $pdf->WriteHTML('<h1 style="color:#112846">'.$title.'</h1><p>'.htmlspecialchars(implode(' · ',array_filter([$client['name'],$client['company'],$client['email']])),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</p>'.$body.'</tbody></table>');
        return $pdf->Output('','S');
    }
}
