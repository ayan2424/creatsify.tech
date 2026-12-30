<?php
declare(strict_types=1);
namespace App\Helpers;

final class ProposalPdf
{
    public static function render(int $id,array $draft): string
    {
        require_once dirname(__DIR__,2).'/tools/exports/vendor/autoload.php';
        $pdf=new \Mpdf\Mpdf(['tempDir'=>dirname(__DIR__,2).'/storage/desk-exports/cache','format'=>'A4',
            'default_font'=>'dejavusans','default_font_size'=>10,'margin_top'=>23,'margin_bottom'=>20]);
        $pdf->SetTitle("Creatsify draft #$id");
        $pdf->SetHTMLHeader('<strong style="color:#17304e">Creatsify &nbsp; / &nbsp; Proposal draft #'.$id.' &nbsp; · &nbsp; Revision '.$draft['revision'].'</strong>');
        $pdf->SetHTMLFooter('Internal draft &nbsp; · &nbsp; '.$draft['created'].' &nbsp; · &nbsp; {PAGENO} / {nbpg}');
        $escape=static fn($text)=>nl2br(htmlspecialchars((string)$text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'));
        $decimal=static fn(int $amount)=>intdiv($amount,100).'.'.str_pad((string)($amount%100),2,'0',STR_PAD_LEFT);
        $client=$draft['client'];
        $pdf->WriteHTML('<h1 style="color:#143d69">'.$escape($draft['title']).'</h1><p>'.$escape(implode(' · ',array_filter([$client['company'],$client['name'],$client['email']]))).'</p>');
        $rows='<table width="100%" cellpadding="7" style="border-collapse:collapse"><thead><tr bgcolor="#17304e" style="color:white"><th>Service</th><th>Qty</th><th>Unit price</th><th>Amount</th></tr></thead>';
        foreach ($draft['lines'] as $i=>$line) {
            $bg=$i%2?'#ffffff':'#edf5fd';
            $rows.='<tr bgcolor="'.$bg.'"><td width="52%">'.$escape($line['description']).'</td><td>'.$line['qty'].'</td><td align="right">'.$decimal($line['price']).'</td><td align="right">'.$decimal($line['amount']).'</td></tr>';
        }
        foreach (['subtotal'=>'Subtotal','discount'=>'Discount','tax'=>'Tax ('.$decimal($draft['rate']).'%)','total'=>'Total '.$draft['currency']] as $k=>$label) {
            $rows.='<tr><td colspan="3" align="right"><strong>'.$label.'</strong></td><td align="right">'.$decimal($draft[$k]).'</td></tr>';
        }
        $pdf->WriteHTML($rows.'</table>');
        foreach (['scope','exclusions','revisions','milestones','timeline'] as $key) {
            if ($draft[$key]!=='') $pdf->WriteHTML('<h3 style="color:#143d69">'.ucfirst($key).'</h3><p>'.$escape($draft[$key]).'</p>');
        }
        return $pdf->Output('','S');
    }
}
