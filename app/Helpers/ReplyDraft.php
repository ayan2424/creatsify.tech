<?php
declare(strict_types=1);
namespace App\Helpers;

/** Optional paraphrase of public service copy. Never pass a transcript or a client identifier. */
final class ReplyDraft
{
    public static function enabled(): bool
    {
        return env('CHAT_DRAFT_PROVIDER','')==='openai' && trim((string)env('CHAT_DRAFT_KEY',''))!==''
            && function_exists('curl_init');
    }

    public static function suggest(string $question, bool $rewrite): array
    {
        $source = ChatGuide::answer($question);
        $topic = ChatGuide::topic($question);
        $local = ['text'=>$source,'label'=>'Studio guide'];
        if (!$rewrite || $topic==='pricing' || $topic==='brief') return $local;
        if (!self::enabled()) return $local;
        try {
            $handle = curl_init('https://api.openai.com/v1/chat/completions');
            curl_setopt_array($handle,[
                CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>9, CURLOPT_CONNECTTIMEOUT=>3,
                CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.env('CHAT_DRAFT_KEY')],
                CURLOPT_POSTFIELDS=>json_encode([
                    'model'=>env('CHAT_DRAFT_MODEL','gpt-4.1-mini'),'store'=>false,'max_completion_tokens'=>200,
                    'messages'=>[
                        ['role'=>'system','content'=>'Turn the public studio description into a short support reply. Keep the /services link. Do not add facts, URLs, prices or deadlines. Ask one scoping question.'],
                        ['role'=>'user','content'=>$source],
                    ],
                ], JSON_THROW_ON_ERROR),
            ]);
            $body = curl_exec($handle);
            if (curl_getinfo($handle,CURLINFO_RESPONSE_CODE)===200 && is_string($body)) {
                $text = trim(json_decode($body,true)['choices'][0]['message']['content'] ?? '');
                if ($text!=='' && mb_strlen($text)<=1000 && !preg_match('~https?://|www\.|\$~i',$text)) {
                    return ['text'=>$text,'label'=>'AI draft · check before sending'];
                }
            }
        } catch (\Throwable) {
            // No provider responses or keys in logs.
        }
        return ['text'=>$source,'label'=>'AI unavailable · studio guide'];
    }
}
