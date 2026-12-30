<?php
declare(strict_types=1);
namespace App\Portal;

final class PackageDownload extends \Core\Response
{
    public function __construct(private $stream,string $name)
    {
        parent::__construct('',200,[
            'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff',
            'Content-Type'=>'application/zip','Content-Disposition'=>'attachment; filename="'.$name.'"',
        ]);
    }

    public function send(): void
    {
        session_write_close();
        parent::send();
        fpassthru($this->stream);
        fclose($this->stream);
    }
}
