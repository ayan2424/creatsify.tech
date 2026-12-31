<?php
declare(strict_types=1);
namespace App\Models;

use App\Portal\Identity;
use DomainException;

final class AiPolicy
{
    private static function models(): array
    {
        $list=(string)env('CHAT_DRAFT_MODELS',env('CHAT_DRAFT_MODEL','gpt-4.1-mini'));
        return array_values(array_unique(array_filter(array_map('trim',explode(',',$list)),
            fn($model)=>preg_match('/^[a-z0-9][a-z0-9.-]{1,79}$/iD',$model))))?:['gpt-4.1-mini'];
    }

    private static function ensure(): void
    {
        try {db()->query('SELECT 1 FROM ai_policy,ai_daily LIMIT 0');}
        catch (\PDOException $e) {
            if ($e->getCode()!=='42S02') throw $e;
            db()->query("CREATE TABLE IF NOT EXISTS ai_policy (id INT PRIMARY KEY,provider VARCHAR(20),model VARCHAR(80),daily INT) ENGINE=InnoDB");
            db()->query("CREATE TABLE IF NOT EXISTS ai_daily (day_utc DATE PRIMARY KEY, used INT DEFAULT 0,
                tokens BIGINT DEFAULT 0,fallbacks INT DEFAULT 0) ENGINE=InnoDB");
        }
    }

    public static function read(): array
    {
        self::ensure();
        $models=self::models();
        $config=db()->fetchOne('SELECT provider,model,daily FROM ai_policy WHERE id=1')
            ??['provider'=>'local','model'=>$models[0],'daily'=>0];
        if (!in_array($config['model'],$models,true)) {
            $config['model']=$models[0];
            $config['provider']='local';
        }
        $usage=db()->fetchOne('SELECT used,tokens,fallbacks FROM ai_daily WHERE day_utc=UTC_DATE()');
        return $config+($usage?:['used'=>0,'tokens'=>0,'fallbacks'=>0])+[
            'models'=>$models,'configured'=>function_exists('curl_init') && trim((string)env('CHAT_DRAFT_KEY',''))!=='',
        ];
    }

    public static function save(array $data): void
    {
        $provider=$data['provider']??'';
        $model=$data['model']??'';
        $daily=$data['daily']??'';
        if (!in_array($provider,['local','openai'],true) || !in_array($model,self::models(),true)
            || !is_scalar($daily) || !preg_match('/^\d{1,5}$/D',(string)$daily)) throw new DomainException('Check provider, approved model and call limit.');
        self::ensure();
        db()->query('INSERT INTO ai_policy(id,provider,model,daily) VALUES(1,?,?,?)
            ON DUPLICATE KEY UPDATE provider=VALUES(provider),model=VALUES(model),daily=VALUES(daily)',[$provider,$model,$daily]);
        audit_log('ai_policy','integrations',null,compact('provider','model','daily'));
    }

    /** Reserve before network I/O. A timeout can still incur provider charges. */
    public static function attempt(string $model,callable $request): ?string
    {
        self::ensure();
        $day=Identity::transaction(function() use($model){
            $limit=db()->fetchValue("SELECT daily FROM ai_policy WHERE id=1 AND provider='openai' AND model=? FOR UPDATE",[$model]);
            if (!$limit || !in_array($model,self::models(),true)) return null;
            $day=db()->fetchValue('SELECT UTC_DATE()');
            db()->query('INSERT IGNORE INTO ai_daily(day_utc) VALUES(?)',[$day]);
            return db()->query('UPDATE ai_daily SET used=used+1 WHERE day_utc=? AND used<?',[$day,$limit])->rowCount()?$day:null;
        });
        if (!$day) return null;
        $tokens=0;$text=null;
        try {
            $result=$request();
            $tokens=max(0,(int)($result['usage']['total_tokens']??0));
            $candidate=trim((string)($result['choices'][0]['message']['content']??''));
            if (mb_strlen($candidate)<=1000 && str_contains($candidate,'/services') &&
                !preg_match('~[0-9@$<>]|https?:|www\.|guarantee|promise|deadline|\b(days?|weeks?|months?|hours?)\b~i',$candidate)) $text=$candidate;
        } catch (\Throwable) {
            // Do not record provider error bodies.
        }
        db()->query('UPDATE ai_daily SET tokens=tokens+?,fallbacks=fallbacks+? WHERE day_utc=?',[$tokens,(int)($text===null),$day]);
        return $text;
    }
}
