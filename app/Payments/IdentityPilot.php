<?php
declare(strict_types=1);
namespace App\Payments;

use App\Models\{Billing,ProposalCatalogue,ServicePackage};

/** One CMS pack, two optional deliverables. Only the server prices the four combinations. */
final class IdentityPilot
{
    public static function configure(array $input,array $settings): array
    {
        $terms=$input['terms']??null;
        $rate=filter_var($input['rate']??null,FILTER_VALIDATE_INT);
        if (($input['approved']??null)!==true || !$rate || $rate<1 || $rate>99 ||
            !is_string($terms) || mb_strlen(trim($terms))<20 || mb_strlen($terms)>500) {
            throw new \DomainException('Confirm merchant verification, enter a 1–99% deposit and supply cancellation terms.');
        }
        $config=['rate'=>$rate,'terms'=>trim($terms)];
        foreach (['card','banner'] as $key) {
            $value=$input[$key]??null;
            if (!is_string($value) || !preg_match('/^\d{1,6}(?:\.\d{1,2})?$/D',$value) || !ProposalCatalogue::parse('$'.$value)['price']) {
                throw new \DomainException('Enter positive add-on prices in USD with up to two decimal places.');
            }
            $config[$key]=$value;
        }
        if (!self::offer(['pilot'=>$config]+$settings)) {
            throw new \DomainException('Enable verified online Stripe payments and an active, fixed USD logo-identity-starter pack with scope and delivery time.',409);
        }
        return $config;
    }

    public static function current(bool $lock=false): ?array
    {
        try {
            return self::offer(Settings::current($lock),$lock);
        } catch (\JsonException) {
            return null;
        } catch (\PDOException $e) {
            // A fresh installation may not have opened Payment settings yet.
            if ($e->getCode()==='42S02') return null;
            throw $e;
        }
    }

    private static function offer(array $settings,bool $lock=false): ?array
    {
        $config=$settings['pilot']??null;
        if (!$config || $settings['policy']!=='online' || ($settings['channels']['stripe']??'')!=='live') return null;
        $rows=db()->fetchAll("SELECT title,price,features,delivery_time FROM service_packages
            WHERE slug='logo-identity-starter' AND is_active=1 AND category_track='design'
            AND billing_unit IN ('pack','/pack') LIMIT 2".($lock?' LOCK IN SHARE MODE':''));
        if (count($rows)!==1) return null;
        $row=$rows[0];
        $base=ProposalCatalogue::parse($row['price']);
        $features=ServicePackage::parseFeatures((string)$row['features']);
        if (!$base || $base['currency']!=='USD' || !$features || !trim($row['delivery_time']) ||
            !trim($row['title']) || mb_strlen($row['title'])>75) return null;
        $extras=[];
        foreach (['card'=>'One business card design','banner'=>'One social banner design'] as $key=>$label) {
            $extras[$key]=['label'=>$label,'price'=>ProposalCatalogue::parse('$'.$config[$key])['price']];
        }
        $options=[];
        foreach ([[],['card'],['banner'],['card','banner']] as $selected) {
            $total=$base['price'];
            foreach ($selected as $key) $total+=$extras[$key]['price'];
            $deposit=intdiv($total*$config['rate']+50,100);
            if ($deposit<50 || $deposit>Stripe::MAX_MINOR || $deposit>=$total) return null;
            $options[]=compact('selected','total','deposit');
        }
        if ((Settings::methods($settings,'USD')['stripe']['mode']??null)!=='live') return null;
        $offer=compact('features','extras','options')+['title'=>$row['title'],'delivery'=>$row['delivery_time'],
            'price'=>$base['price'],'rate'=>$config['rate'],'terms'=>$config['terms']];
        $offer['revision']=hash('sha256',json_encode($offer,JSON_THROW_ON_ERROR));
        return $offer;
    }

    /** Called inside the existing invoice transaction after the client and billing access checks. */
    public static function approve(array $input): array
    {
        $offer=self::current(true);
        $index=$input['variant']??null;
        if (!$offer || $offer['revision']!==$input['pilot'] || ($input['approved']??'')!=='yes' ||
            !is_string($index) || !isset($offer['options'][$index])) {
            throw new \DomainException('Reload the current service offer and confirm the agreed terms.',409);
        }
        $option=$offer['options'][$index];
        $labels=array_map(fn($key)=>$offer['extras'][$key]['label'],$option['selected']);
        $title=$offer['title'].' · '.$offer['rate'].'% deposit'.($labels?' · '.implode(' + ',$labels):'');
        unset($offer['options']);
        return ['title'=>$title,'amount'=>Billing::decimal($option['deposit']),'currency'=>'USD','tax'=>'0',
            'pilot'=>$option+$offer];
    }

    public static function isDeposit(array $invoice): bool
    {
        return isset(json_decode($invoice['snapshot'],true,512,JSON_THROW_ON_ERROR)['pilot']);
    }
}
