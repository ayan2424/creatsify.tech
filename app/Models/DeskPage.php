<?php
declare(strict_types=1);
namespace App\Models;

use Core\Request;

final class DeskPage
{
    public int $page;
    public int $size;
    public int $total = 0;
    public int $pages = 1;

    public function __construct(Request $request)
    {
        $this->page = max(1,(int)$request->get('page', 1));
        $size = (int)$request->get('size', 20);
        $this->size = in_array($size,[10,20,50,100],true) ? $size : 20;
    }

    /** Native PDO requires a distinct placeholder for every comparison. */
    public static function matchColumns(array $columns, string $search, array &$params): string
    {
        $conditions = [];
        foreach ($columns as $i => $column) {
            $conditions[] = "$column LIKE :term$i";
            $params["term$i"] = '%' . strtr(trim($search), ['\\'=>'\\\\','%'=>'\\%','_'=>'\\_']) . '%';
        }
        return '(' . implode(' OR ', $conditions) . ')';
    }

    public function limit(string $from, array $params): string
    {
        $this->total = (int)db()->fetchValue("SELECT COUNT(*) $from", $params);
        $this->pages = max(1,(int)ceil($this->total / $this->size));
        $this->page = min($this->page,$this->pages);
        return sprintf(' LIMIT %d OFFSET %d', $this->size, ($this->page-1)*$this->size);
    }
}
