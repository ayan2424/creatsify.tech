<?php
declare(strict_types=1);
namespace App\Portal;

use App\Controllers\GumroadWebhookController;
use App\Models\ClientHistory;
use DomainException;

final class Library
{
    private const UNAVAILABLE='Download unavailable. Check your license or ask the studio.';
    private const SOURCE=" FROM client_purchases p JOIN gumroad_sales g ON p.sale_id=g.sale_id
        JOIN projects s ON s.id=g.project_id AND BINARY s.gumroad_product_id=g.product_id
        WHERE p.client_id=? AND g.revoked=0";

    public static function ensure(): void
    {
        ClientHistory::ensure();
        GumroadWebhookController::ensure();
    }

    /** Only explicitly granted releases in the server-owned, non-public catalogue. */
    private static function grant(array $row): array
    {
        $root=dirname(__DIR__,2).'/storage/software/'.$row['project_id'];
        $path=$root.'/catalogue.json';
        $manifest=is_file($path)?json_decode((string)file_get_contents($path),true):null;
        if (!is_array($manifest) || ($manifest['product']??null)!==$row['product_id']) return [];
        $access=$manifest['purchases'][(string)$row['id']]??null;
        if (!is_array($access) || ($access['sale']??null)!==$row['sale_id'] || !is_array($access['versions']??null)) return [];
        $versions=[];
        foreach (($manifest['releases']??[]) as $version=>$data) {
            $version=(string)$version;
            if (!in_array($version,$access['versions'],true) || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,60}$/D',$version)
                || !preg_match('/^[a-f0-9]{64}$/D',$data['sha256']??'')) continue;
            $file=$root.'/'.$version.'.zip';
            if (!is_file($file) || is_link($file)) continue;
            $versions[$version]=['version'=>$version,'notes'=>$data['notes']??'','size'=>filesize($file),'file'=>$file,'digest'=>$data['sha256']];
        }
        return ['versions'=>$versions,'license'=>$access['license']??null,'installation'=>$manifest['installation']??'','docs'=>$manifest['docs']??''];
    }

    public static function read(int $client): array
    {
        $orders=db()->fetchAll('SELECT p.id,g.project_id,g.product_id,g.sale_id,s.title,s.license_terms'.self::SOURCE.' ORDER BY p.id DESC',[$client]);
        foreach ($orders as &$row) {
            $grant=self::grant($row);
            $row['versions']=[];
            foreach ($grant['versions']??[] as $v) {
                unset($v['file'],$v['digest']);
                $row['versions'][]=$v;
            }
            $row['license']=$grant['license']??('Order #'.$row['id']);
            $row['installation']=$grant['installation']??'';
            $docs=$grant['docs']??'';
            $row['docs']=filter_var($docs,FILTER_VALIDATE_URL) && str_starts_with($docs,'https://')?$docs:null;
            unset($row['project_id'],$row['sale_id'],$row['product_id']);
        }
        return $orders;
    }

    public static function authorize(int $client,int $purchase,string $version): array
    {
        $row=db()->fetchOne('SELECT p.id,g.project_id,g.product_id,g.sale_id'.self::SOURCE.' AND p.id=?',[$client,$purchase]);
        $release=$row?(self::grant($row)['versions'][$version]??null):null;
        if (!$release) throw new DomainException(self::UNAVAILABLE,404);
        return ['purchase'=>$purchase,'version'=>$version,'digest'=>$release['digest'],'expires'=>time()+300];
    }

    public static function open(int $client,array $grant): array
    {
        if (($grant['expires']??0)<=time()) throw new DomainException('Request a new download.',410);
        $row=db()->fetchOne('SELECT p.id,g.project_id,g.product_id,g.sale_id'.self::SOURCE.' AND p.id=?',[$client,$grant['purchase']]);
        $release=$row?(self::grant($row)['versions'][$grant['version']]??null):null;
        if (!$release || $release['digest']!==$grant['digest']) throw new DomainException(self::UNAVAILABLE,404);
        $stream=fopen($release['file'],'rb');
        if (!$stream) throw new DomainException(self::UNAVAILABLE,404);
        $hash=hash_init('sha256');
        hash_update_stream($hash,$stream);
        if (!hash_equals($release['digest'],hash_final($hash)) || !rewind($stream)) {
            fclose($stream);
            throw new DomainException(self::UNAVAILABLE,409);
        }
        return [$stream,'creatsify-'.$row['project_id'].'-'.$release['version'].'.zip'];
    }
}
