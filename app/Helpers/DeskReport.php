<?php
declare(strict_types=1);
namespace App\Helpers;

use Core\CsvResponse;
use OpenSpout\Common\Entity\{Row,Cell};
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Writer;

final class DeskReport
{
    public const MIME = [
        'csv'=>'text/csv; charset=UTF-8',
        'xlsx'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pdf'=>'application/pdf',
    ];

    public static function write(string $path,string $format,string $title,array $fields,iterable $records): void
    {
        if (!isset(self::MIME[$format]) || !$fields) throw new \InvalidArgumentException('Invalid report.');
        $headers = array_map(fn($k)=>ucwords(str_replace('_',' ',$k)), $fields);
        $rows = (function () use ($records,$fields) {
            foreach ($records as $row) {
                yield array_map(static function ($key) use ($row) {
                    $v = $row[$key] ?? '';
                    if ($key==='deal_value' && is_numeric($v)) return (float)$v;
                    return $v;
                },$fields);
            }
        })();
        if ($format==='csv') {
            $file = fopen($path,'wb');
            try {
                fputcsv($file,$headers,',','"','');
                foreach ($rows as $row) {
                    if (fputcsv($file,array_map([CsvResponse::class,'safe'],$row),',','"','')===false) throw new \RuntimeException();
                }
            } finally { fclose($file); }
            return;
        }
        require_once dirname(__DIR__,2).'/tools/exports/vendor/autoload.php';
        if ($format==='xlsx') {
            $writer = new Writer();
            $writer->openToFile($path);
            try {
                $sheet = $writer->getCurrentSheet()->setName($title);
                $sheet->setColumnWidthForRange(24,1,count($headers));
                $style = (new Style())->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('17304E');
                $writer->addRow(Row::fromValues($headers,$style));
                $count = 1;
                foreach ($rows as $row) {
                    // Explicit strings prevent untrusted values being treated as formulas.
                    $writer->addRow(new Row(array_map(fn($v)=>is_string($v)
                        ? new Cell\StringCell($v,null) : Cell::fromValue($v),$row)));
                    ++$count;
                }
                $sheet->setAutoFilter(new AutoFilter(0,1,count($headers)-1,$count));
                $writer->addNewSheetAndMakeItCurrent()->setName('Summary');
                foreach (['Report'=>$title,'Rows'=>$count-1,'Generated (UTC)'=>gmdate('c')] as $k=>$v) {
                    $writer->addRow(Row::fromValues([$k,$v]));
                }
            } finally { $writer->close(); }
            return;
        }
        $pdf = new \Mpdf\Mpdf(['tempDir'=>ReportCache::directory(),'format'=>count($headers)>8?'A3-L':'A4-L',
            'default_font'=>'dejavusans','default_font_size'=>9,'margin_top'=>21,'margin_bottom'=>18]);
        $pdf->SetTitle('Creatsify · '.$title);
        $pdf->SetHTMLHeader('<strong style="color:#17304e">Creatsify  /  '.$title.'</strong>');
        $pdf->SetHTMLFooter(gmdate('Y-m-d').' UTC  ·  Confidential  ·  Page {PAGENO} / {nbpg}');
        $table = '<table width="100%" cellpadding="5" style="border-collapse:collapse"><thead><tr bgcolor="#17304e" style="color:white"><th>'.
            implode('</th><th>',$headers).'</th></tr></thead>';
        $body = '';
        $index = 0;
        foreach ($rows as $row) {
            $bg = ++$index%2 ? '#F0F5FC' : '#FFFFFF';
            $body .= '<tr bgcolor="'.$bg.'">';
            foreach ($row as $value) $body .= '<td style="word-wrap:break-word">'.htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</td>';
            $body .= '</tr>';
            if (strlen($body)>60000 || $index%100===0) {
                $pdf->WriteHTML($table.$body.'</table>');
                $body = '';
            }
        }
        if ($body || !$index) $pdf->WriteHTML($table.$body.'</table>');
        $pdf->Output($path,'F');
    }
}
