<?php
declare(strict_types=1);
namespace App\Helpers;

use Core\Response;

/** Convert redirect-based MVC actions into JSON without following user-supplied URLs. */
final class DeskResult
{
    public static function action(callable $run): Response
    {
        $result=$run();
        if (!$result instanceof Response) throw new \LogicException('Expected a controller response');
        if (!$result->getHeader('Location')) return $result;
        $flash=session()->get('_creatsify_flash',[]);
        $messages=$flash['new']??[];
        unset($flash['new']);
        session()->set('_creatsify_flash',$flash);
        if (isset($messages['error'])) return Response::json(['error'=>$messages['error']],422);
        $path=parse_url($result->getHeader('Location'),PHP_URL_PATH);
        return Response::json(['success'=>true,'message'=>$messages['success']??'Saved.',
            'path'=>is_string($path)&&str_starts_with($path,'/admin/')?$path:null]);
    }
}
