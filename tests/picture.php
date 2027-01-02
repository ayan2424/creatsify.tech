<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
use App\Helpers\Picture;

$source=__DIR__.'/../public/assets/images/cheetah-showcase.webp';
$root=__DIR__.'/../public/assets/uploads';
if (!is_dir($root)) mkdir($root,0755,true);
$path='/assets/uploads/'.bin2hex(random_bytes(16)).'.webp';
$file=__DIR__.'/../public'.$path;
copy($source,$file);
try {
    check(Picture::variants('/assets/uploads/../image.jpg')===null,'Only CMS file names eligible');
    check(!Picture::build($file.'.missing'),'Missing source fails safely');
    if (!function_exists('imagewebp')) {
        check(!Picture::build($file) && Picture::variants($path)['fallback']===$path,'Original retained on hosts without GD');
    } else {
        check(Picture::build($file),'Build from upload');
        $data=Picture::variants($path);
        check(getimagesize($file.'.social.jpg')[0]===1200 && getimagesize($file.'.social.jpg')[1]===630,'Social aspect ratio');
        check(str_contains($data['webp'],'480w') && str_contains($data['webp'],'789w') && !str_contains($data['webp'],'1600w'),'Real widths with no upscaling');
        check(str_ends_with($data['fallback'],'.png'),'WebP has PNG fallback');
        unlink($file.'.480.webp');
        check(!str_contains(Picture::variants($path)['webp'],'480w'),'Missing derivative excluded');
        check(Picture::build($file) && is_file($file.'.480.webp'),'Retry restores missing size');
        echo 'Original / 480px bytes '.filesize($file).' / '.filesize($file.'.480.webp').PHP_EOL;
    }
    Picture::discard($file);
    check(hash_file('sha256',$file)===hash_file('sha256',$source) && count(glob($file.'*'))===1,'Original preserved byte for byte');
} finally {
    Picture::discard($file);
    unlink($file);
}
