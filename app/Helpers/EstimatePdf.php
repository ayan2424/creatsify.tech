<?php
declare(strict_types=1);
namespace App\Helpers;

final class EstimatePdf
{
    public static function render(array $estimate): string
    {
        $autoload = dirname(__DIR__,2).'/tools/exports/vendor/autoload.php';
        if (!is_file($autoload)) throw new \DomainException('PDF unavailable. You can still send your brief.', 503);
        require_once $autoload;
        $pdf = new \Mpdf\Mpdf(['tempDir'=>dirname(__DIR__,2).'/storage/desk-exports/cache',
            'format'=>'A4','default_font'=>'dejavusans','default_font_size'=>10,'margin_top'=>26,'margin_bottom'=>22]);
        $pdf->SetTitle('Creatsify · Project estimate');
        $pdf->SetHTMLHeader('<strong style="font-size:16pt;color:#0369a1">Creatsify</strong> &nbsp; / &nbsp; Project planning');
        $pdf->SetHTMLFooter('creatsify.tech &nbsp; · &nbsp; Estimate only &nbsp; · &nbsp; {PAGENO} / {nbpg}');
        $escape = static fn(string $s) => nl2br(htmlspecialchars($s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'));
        $html = '<h1 style="color:#10294d">Project estimate</h1><p>Issued '.$estimate['issued']
            .' &nbsp; / &nbsp; Expires '.$estimate['expires'].' at 00:00 UTC</p>'
            .'<table width="100%" cellpadding="9" style="border-collapse:collapse">';
        foreach ($estimate['lines'] as $i=>$line) {
            $html .= '<tr bgcolor="'.($i%2 ? '#ffffff' : '#eef6fc').'"><td>'.$escape($line['label'])
                .'</td><td align="right">'.$escape($line['amount']).'</td></tr>';
        }
        $html .= '<tr bgcolor="#10294d"><td style="color:#ffffff">Estimated cost (USD)</td><td style="color:#ffffff" align="right"><b>'
            .$escape($estimate['total']).'</b></td></tr></table>';
        foreach (['Delivery window'=>$estimate['delivery'], 'Preferred timing'=>$estimate['timing'],
            'Package scope'=>implode("\n", $estimate['features']), 'Requested scope (subject to review)'=>$estimate['scope'],
            'Exclusions'=>$estimate['exclusions']] as $title=>$copy) {
            if ($copy !== '') $html .= '<h3 style="color:#0369a1">'.$title.'</h3><p>'.$escape($copy).'</p>';
        }
        $pdf->WriteHTML($html.'<p><b>For planning only.</b> The team must approve the final quote and delivery dates.</p>');
        return $pdf->Output('', 'S');
    }
}
