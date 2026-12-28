<?php
declare(strict_types=1);
namespace Core;

final class CsvResponse extends Response
{
    public function __construct(string $filename,private array $columns,private iterable $rows)
    {
        parent::__construct('',200,[
            'Content-Type'=>'text/csv; charset=utf-8',
            'Content-Disposition'=>'attachment; filename="'.basename($filename).'"',
            'Cache-Control'=>'private, no-store',
        ]);
    }

    public static function safe(mixed $value): string
    {
        $text = (string)$value;
        return preg_match('/^[\s\x00-\x1F]*[=+@-]/',$text) ? "'".$text : $text;
    }

    public function send(): void
    {
        parent::send();
        $out = fopen('php://output','w');
        fputcsv($out,$this->columns,',','"','');
        foreach ($this->rows as $row) {
            fputcsv($out,array_map(fn($key)=>self::safe($row[$key] ?? ''),$this->columns),',','"','');
        }
        fclose($out);
    }
}
