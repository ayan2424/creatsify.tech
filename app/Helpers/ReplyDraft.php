<?php
declare(strict_types=1);
namespace App\Helpers;
use App\Models\AiPolicy;

/** Optional paraphrase of public service copy. Never pass a transcript or a client identifier. */
final class ReplyDraft
{
    public static function enabled(): bool
    {
        try {
            $p=AiPolicy::read();
            return $p['configured'] && $p['provider']==='openai' && $p['daily']>$p['used'];
        } catch (\Throwable) {return false;}
    }

    public static function redact(string $text): string
    {
        return mb_substr(preg_replace('~https?://\S+|\S+@\S+|(?:\+?\d[\s().-]*){7,}|(?:password|token|secret|api[_ -]?key)\s*[:=]\s*\S+|[a-zA-Z0-9_-]{28,}~iu','[private]',strip_tags($text))??'',0,1200);
    }

    public static function suggest(string $question, bool $rewrite): array
    {
        $source = ChatGuide::answer($question);
        $topic = ChatGuide::topic($question);
        $local = ['text'=>$source,'label'=>'Studio guide'];
        if (!$rewrite || $topic==='pricing' || $topic==='brief') return $local;
        if (!self::enabled()) return $local;
        try {
            $model=AiPolicy::read()['model'];
            $reply=AiPolicy::attempt($model,static function() use($model,$source){
            $handle = curl_init('https://api.openai.com/v1/chat/completions');
            curl_setopt_array($handle,[
                CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>9, CURLOPT_CONNECTTIMEOUT=>3,
                CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.env('CHAT_DRAFT_KEY')],
                CURLOPT_POSTFIELDS=>json_encode([
                    'model'=>$model,'store'=>false,'max_completion_tokens'=>200,
                    'messages'=>[
                        ['role'=>'system','content'=>'Turn the public studio description into a short support reply. Keep the /services link. Do not add facts, URLs, prices or deadlines. Ask one scoping question.'],
                        ['role'=>'user','content'=>self::redact($source)],
                    ],
                ], JSON_THROW_ON_ERROR),
            ]);
            $body = curl_exec($handle);
            return curl_getinfo($handle,CURLINFO_RESPONSE_CODE)===200 && is_string($body)?json_decode($body,true):null;
            });
            if ($reply) return ['text'=>$reply,'label'=>'AI draft · check before sending'];
        } catch (\Throwable) {
            // No provider responses or keys in logs.
        }
        return ['text'=>$source,'label'=>'AI unavailable · studio guide'];
    }
}
