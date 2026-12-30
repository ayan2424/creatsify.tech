<?php
declare(strict_types=1);
namespace App\Models;

/** The database backup covers these immutable, non-public revision bytes. */
final class DeliveryFiles
{
    private const TYPES=[
        'pdf'=>'application/pdf', 'jpg'=>'image/jpeg', 'jpeg'=>'image/jpeg',
        'png'=>'image/png', 'webp'=>'image/webp', 'txt'=>'text/plain',
    ];

    public static function upload(?array $upload): array
    {
        $path=$upload['tmp_name']??'';
        if (($upload['error']??null)!==UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)
            || filesize($path)>2097152) {
            throw new \DomainException('Choose a file up to 2 MB.');
        }
        return self::validate($upload['name'],(string)file_get_contents($path));
    }

    public static function validate(string $name,string $content): array
    {
        $name=trim($name);
        $extension=strtolower(pathinfo($name,PATHINFO_EXTENSION));
        if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} _().-]{0,179}$/uD',$name) ||
            !isset(self::TYPES[$extension]) || !$content || strlen($content)>2097152 ||
            (new \finfo(FILEINFO_MIME_TYPE))->buffer($content)!==self::TYPES[$extension]) {
            throw new \DomainException('Use a matching PDF, JPEG, PNG, WebP or text file with a simple name.');
        }
        return ['name'=>$name,'bytes'=>strlen($content),'digest'=>hash('sha256',$content),'content'=>$content];
    }

    private static function latest(int $project,int $id): array
    {
        $row=db()->fetchOne('SELECT series,revision,decision FROM delivery_files WHERE project_id=? AND id=?',[$project,$id]);
        if (!$row || db()->fetchValue('SELECT id FROM delivery_files WHERE project_id=? AND series=? AND revision>? LIMIT 1',
            [$project,$row['series'],$row['revision']])) {
            throw new \DomainException('Select the latest file revision.',409);
        }
        return $row;
    }

    public static function save(int $project,int $base,array $upload): int
    {
        $file=self::upload($upload);
        $version=$base ? self::latest($project,$base) : ['series'=>bin2hex(random_bytes(16)),'revision'=>0];
        return (int)db()->insert('delivery_files',$file+['project_id'=>$project,'series'=>$version['series'],
            'revision'=>$version['revision']+1,'user_id'=>auth_id()]);
    }

    public static function decide(int $project,int $id,string $choice,string $feedback): int
    {
        $row=self::latest($project,$id);
        if ($row['decision']!=='pending') throw new \DomainException('This revision already has a decision.',409);
        if (!in_array($choice,['approved','changes'],true) || ($choice==='changes' && $feedback==='')) {
            throw new \DomainException('Include feedback when requesting changes.');
        }
        db()->query('UPDATE delivery_files SET decision=?,feedback=?,reviewed_by=?,reviewed_at=NOW() WHERE project_id=? AND id=?',
            [$choice,$feedback,auth_id(),$project,$id]);
        return $id;
    }

    public static function download(int $project,int $id): array
    {
        Delivery::project($project);
        $file=db()->fetchOne('SELECT name,content,digest FROM delivery_files WHERE project_id=? AND id=?',[$project,$id]);
        if (!$file || !hash_equals($file['digest'],hash('sha256',$file['content']))) {
            throw new \DomainException('File unavailable.',404);
        }
        return $file;
    }

    public static function openCount(int $project): int
    {
        return (int)db()->fetchValue("SELECT COUNT(*) FROM delivery_files f WHERE f.project_id=? AND f.decision<>'approved'
            AND NOT EXISTS (SELECT 1 FROM delivery_files n WHERE n.project_id=f.project_id AND n.series=f.series AND n.revision>f.revision)",[$project]);
    }
}
