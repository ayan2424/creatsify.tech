<?php
declare(strict_types=1);
namespace App\Models;

use App\Helpers\DeskAccess;

/** Offers visible on the public site, with fixed prices only. Never guess currency or a minimum price. */
final class ProposalCatalogue
{
    private static function authorize(): void
    {
        if (!DeskAccess::can('proposals.view') || !(DeskAccess::can('proposals.create') || DeskAccess::can('proposals.edit')
            || DeskAccess::can('proposal-templates.create') || DeskAccess::can('proposal-templates.edit'))) {
            throw new \DomainException('Proposal editing access required.',403);
        }
    }

    private static function parse(string $label): ?array
    {
        if (!preg_match('/^(\$|£|€|[A-Z]{3})\s*([0-9]{1,10}|[0-9]{1,3}(?:,[0-9]{3}){1,3})(?:\.([0-9]{1,2}))?$/Du',trim($label),$match)) return null;
        $currency=['$'=>'USD','£'=>'GBP','€'=>'EUR'][$match[1]]??$match[1];
        $digits=str_replace(',','',$match[2]);
        if (!in_array($currency,Proposal::CURRENCIES,true) || strlen($digits)>10) return null;
        $price=(int)$digits*100+(int)str_pad($match[3]??'',2,'0');
        return compact('currency','price');
    }

    private static function offers(string $kind,string $query='',?array $ids=null): \Generator
    {
        $package=$kind==='package';
        $sql=$package ? 'SELECT id,title,price,billing_unit FROM service_packages WHERE is_active=1'
            : "SELECT id,slug,title,price,status,is_software,promo_price,promo_until_utc,sale_mode FROM projects
                WHERE " . Project::SOFTWARE . " AND " . Project::visible();
        $args=[];
        if ($ids!==null) {
            if (!$ids) return;
            $args=array_values($ids);
            $sql.=' AND id IN ('.implode(',',array_fill(0,count($args),'?')).')';
        } elseif ($package && $query!=='') {
            $sql.=" AND title LIKE ? ESCAPE '!'";
            $args[]='%'.strtr(mb_substr(trim($query),0,100),['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        }
        $stmt=db()->query($sql.' ORDER BY id'.($ids===null?'':' LOCK IN SHARE MODE'),$args);
        while ($row=$stmt->fetch()) {
            if (!$package) {
                $row=Project::offer($row);
                if ($ids===null && !str_contains(mb_strtolower($row['title']),mb_strtolower(trim($query)))) continue;
            }
            $price=self::parse((string)($row['price']??''));
            if (!$price) continue;
            $unit=$package?ltrim(trim((string)$row['billing_unit']),'/'):'license';
            if ($unit==='+') continue;
            $description=trim($row['title']);
            if ($description==='') continue;
            if ($unit!=='') $description.=' / '.$unit;
            if (mb_strlen($description)>180) continue;
            yield $price+['description'=>$description,'catalogue'=>$kind.':'.$row['id']];
        }
    }

    public static function browse(string $query,string $currency,int $page): array
    {
        self::authorize();
        if (!in_array($currency,Proposal::CURRENCIES,true)) throw new \DomainException('Choose a supported currency.');
        $page=max(1,min(1000000,$page));
        $rows=[];
        $skip=($page-1)*8;
        foreach (['package','software'] as $kind) {
            foreach (self::offers($kind,$query) as $offer) {
                if ($offer['currency']!==$currency) continue;
                if ($skip>0) {
                    --$skip;
                    continue;
                }
                if (count($rows)===8) return ['rows'=>$rows,'more'=>true];
                $rows[]=$offer;
            }
        }
        return ['rows'=>$rows,'more'=>false];
    }

    /** Re-read linked rows inside the write transaction, once per source. */
    public static function validate(array $lines,string $currency): void
    {
        self::authorize();
        $selected=['package'=>[],'software'=>[]];
        foreach ($lines as $line) {
            if (!isset($line['catalogue'])) continue;
            if (!is_string($line['catalogue']) || !preg_match('/^(package|software):([1-9][0-9]{0,9})$/D',$line['catalogue'],$m)) {
                throw new \DomainException('Invalid catalogue selection.');
            }
            $selected[$m[1]][$m[2]]=(int)$m[2];
        }
        $current=[];
        foreach ($selected as $kind=>$ids) {
            foreach (self::offers($kind,'',$ids) as $offer) $current[$offer['catalogue']]=$offer;
        }
        foreach ($lines as $index=>$line) {
            if (!isset($line['catalogue'])) continue;
            $offer=$current[$line['catalogue']]??null;
            if (!$offer || $offer['price']!==$line['price'] || $offer['currency']!==$currency || $offer['description']!==$line['description']) {
                throw new \DomainException('Item '.($index+1).' no longer matches the catalogue. Choose it again or enter a manual price.',409);
            }
        }
    }
}
