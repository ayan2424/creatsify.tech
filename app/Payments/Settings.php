<?php
declare(strict_types=1);
namespace App\Payments;

use App\Helpers\DeskAccess;

final class Settings
{
    public static function providers(): array
    {
        return require dirname(__DIR__,2).'/config/payment-gateways.php';
    }

    public static function origin(): string
    {
        $url=rtrim((string)env('APP_URL',''),'/');
        if (!preg_match('~^https://[A-Za-z0-9.-]+(?::[0-9]+)?$~D',$url)) {
            throw new \DomainException('Set APP_URL to your HTTPS origin before enabling a gateway.',409);
        }
        return $url;
    }

    private static function credentials(string $name,string $mode): array
    {
        $values=[];
        $prefix='PAY_'.strtoupper($name.'_'.$mode).'_';
        foreach (self::providers()[$name]::KEYS as $field) {
            $values[$field]=trim((string)env($prefix.$field,''));
        }
        return $values;
    }

    public static function gateway(string $name,string $mode): array
    {
        $class=self::providers()[$name]??null;
        if (!$class || !is_subclass_of($class,Gateway::class) || !in_array($mode,['sandbox','live'],true)) {
            throw new \DomainException('Unsupported payment option.',404);
        }
        $keys=self::credentials($name,$mode);
        if (in_array('',$keys,true)) throw new \DomainException('Provider credentials are incomplete.',409);
        if (is_callable([$class,'validate'])) $class::validate($keys,$mode==='sandbox');
        return [$class,$keys];
    }

    public static function current(bool $lock=false): array
    {
        $row=db()->fetchOne('SELECT policy,instructions,channels,revision FROM payment_options WHERE id=1'.($lock?' FOR UPDATE':''));
        if (!$row) return ['policy'=>'inquiry','instructions'=>'','channels'=>[],'revision'=>0,'pilot'=>null];
        $row['channels']=json_decode($row['channels'],true,32,JSON_THROW_ON_ERROR);
        $row['pilot']=$row['channels']['_pilot']??null;
        unset($row['channels']['_pilot']);
        return $row;
    }

    public static function admin(?array $input): array
    {
        if (!DeskAccess::can('integrations.view') || ($input!==null && !DeskAccess::can('integrations.edit'))) {
            throw new \DomainException('Integration access required.',403);
        }
        Orders::ensure();
        if ($input!==null) {
            $policy=$input['policy']??'';
            $text=$input['instructions']??'';
            if (!in_array($policy,['inquiry','manual','online'],true) || !is_string($text) || mb_strlen($text)>600) {
                throw new \DomainException('Choose a valid payment policy and transfer instructions.');
            }
            $channels=[];
            foreach (self::providers() as $name=>$class) {
                $mode=$input['channels'][$name]??null;
                if ($mode!=='off') {
                    if (!is_string($mode)) throw new \DomainException('Choose each provider mode.');
                    self::origin();
                    self::gateway($name,$mode);
                    if ($mode==='live' && ($input['authorized']??false)!==true) {
                        throw new \DomainException('Confirm merchant eligibility and live activation.');
                    }
                }
                $channels[$name]=$mode;
            }
            if (isset($input['pilot'])) {
                if (!is_array($input['pilot'])) throw new \DomainException('Invalid service pilot settings.');
                $channels['_pilot']=IdentityPilot::configure($input['pilot'],compact('policy','channels')+['instructions'=>$text]);
            }
            $result=db()->query('UPDATE payment_options SET policy=?,instructions=?,channels=?,revision=revision+1 WHERE id=1 AND revision=?',
                [$policy,trim($text),json_encode($channels,JSON_THROW_ON_ERROR),(int)($input['revision']??-1)]);
            if (!$result->rowCount()) throw new \DomainException('Settings changed. Reload before saving.',409);
        }
        $providers=[];
        foreach (self::providers() as $name=>$class) {
            $status=[];
            foreach (['sandbox','live'] as $mode) {
                foreach (self::credentials($name,$mode) as $field=>$value) {
                    $status[$mode]['PAY_'.strtoupper($name.'_'.$mode).'_'.$field]=$value!==''?'••••••':'Missing';
                }
            }
            $providers[]=['name'=>$name,'label'=>$class::LABEL,'status'=>$status];
        }
        return self::current()+['providers'=>$providers];
    }

    public static function methods(array $settings,string $currency,?int $amount=null): array
    {
        $methods=[];
        if ($settings['policy']==='inquiry') return [];
        if ($settings['instructions']!=='') $methods['transfer']=['label'=>'Bank transfer','mode'=>'manual'];
        if ($settings['policy']!=='online') return $methods;
        foreach (self::providers() as $name=>$class) {
            $mode=$settings['channels'][$name]??'off';
            if ($mode==='off' || !in_array($currency,$class::CURRENCIES,true)) continue;
            if ($amount!==null && defined($class.'::MAX_MINOR') && $amount>$class::MAX_MINOR) continue;
            try {
                self::origin();
                self::gateway($name,$mode);
                $methods[$name]=['label'=>$class::LABEL,'mode'=>$mode];
            } catch (\DomainException) {
                // A removed secret disables checkout without exposing configuration details.
            }
        }
        return $methods;
    }
}
