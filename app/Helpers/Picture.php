<?php
declare(strict_types=1);
namespace App\Helpers;

/** Image derivatives can be rebuilt or discarded independently of the source upload. */
final class Picture
{
    private const SIZES = [480,960,1600];
    private const UPLOAD = '~^/assets/uploads/[a-f0-9]{32}\.(?:png|jpe?g|webp)$~D';

    public static function variants(string $path): ?array
    {
        if (!preg_match(self::UPLOAD,$path)) return null;
        $base=dirname(__DIR__,2).'/public'.$path;
        $size=@getimagesize($base);
        if (!$size) return null;
        $webp=[];
        foreach (self::SIZES as $target) {
            $suffix=".$target.webp";
            if (is_file($base.$suffix)) $webp[]=$path.$suffix.' '.min($target,$size[0]).'w';
            if ($target >= $size[0]) break;
        }
        return ['width'=>$size[0],'height'=>$size[1],'webp'=>implode(', ',$webp),
            'fallback'=>is_file($base.'.fallback.png')?$path.'.fallback.png':$path,
            'social'=>is_file($base.'.social.jpg')?$path.'.social.jpg':null];
    }

    public static function discard(string $file): void
    {
        foreach (['.480.webp','.960.webp','.1600.webp','.fallback.png','.social.jpg'] as $suffix) {
            if (is_file($file.$suffix)) @unlink($file.$suffix);
        }
    }

    /** Return false for unsupported hosts and oversized or rotated sources. Never replace the original. */
    public static function build(string $file): bool
    {
        if (!function_exists('imagewebp') || !function_exists('imagejpeg') || !is_file($file)) return false;
        $size=@getimagesize($file);
        if (!$size || !in_array($size[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)) return false;
        [$w,$h]=$size;
        if ($w*$h>12000000 || $w<1 || $h<1 || $h>10000 || $w>10000) return false;
        $limit=ini_parse_quantity(ini_get('memory_limit'));
        if ($limit>0 && memory_get_usage(true)+$w*$h*9+filesize($file)+16000000>$limit) return false;
        if ($size[2]===IMAGETYPE_JPEG && function_exists('exif_read_data') &&
            (@exif_read_data($file)['Orientation']??1)>1) return false;
        $staged=[];
        try {
            $original=@imagecreatefromstring(file_get_contents($file));
            if (!$original) return false;
            $write=static function(\GdImage $image,string $suffix) use (&$staged,$file): void {
                $tmp=$file.'.'.bin2hex(random_bytes(10)).'.tmp';
                $staged[$file.$suffix]=$tmp;
                $ok=match (pathinfo($suffix,PATHINFO_EXTENSION)) {
                    'webp'=>@imagewebp($image,$tmp,82),
                    'png'=>@imagepng($image,$tmp),
                    'jpg'=>@imagejpeg($image,$tmp,88),
                };
                if (!$ok || !@getimagesize($tmp)) throw new \RuntimeException('Image encoding failed.');
            };
            foreach (self::SIZES as $target) {
                $width=min($w,$target);
                $height=max(1,(int)round($width*$h/$w));
                $image=imagecreatetruecolor($width,$height);
                imagealphablending($image,false);
                imagesavealpha($image,true);
                imagecopyresampled($image,$original,0,0,0,0,$width,$height,$w,$h);
                $write($image,".$target.webp");
                if ($target>=$w || $target===1600) break;
            }
            if ($size[2]===IMAGETYPE_WEBP) $write($image,'.fallback.png');
            unset($image);
            $card=imagecreatetruecolor(1200,630);
            imagefill($card,0,0,imagecolorallocate($card,13,19,32));
            $scale=min(1200/$w,630/$h);
            $cw=max(1,(int)round($scale*$w));
            $ch=max(1,(int)round($scale*$h));
            imagecopyresampled($card,$original,intdiv(1200-$cw,2),intdiv(630-$ch,2),0,0,$cw,$ch,$w,$h);
            $write($card,'.social.jpg');
            foreach ($staged as $dest=>$tmp) if (!@rename($tmp,$dest)) return false;
            return true;
        } catch (\Throwable) {
            return false;
        } finally {
            foreach ($staged as $tmp) if (is_file($tmp)) @unlink($tmp);
        }
    }
}
