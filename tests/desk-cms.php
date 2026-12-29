<?php
declare(strict_types=1);
use App\Helpers\CmsDocument;
require __DIR__.'/bootstrap.php';
require 'app/Helpers/CmsDocument.php';
require 'app/Models/ServicePackage.php';
require 'app/Models/Project.php';
$article = CmsDocument::validate('posts',['title'=>'Design systems','author_id'=>1,'is_published'=>false]);
check(!isset($article['author_id']) && $article['slug']==='design-systems','Generate slugs and exclude user-supplied ownership');
check(!CmsDocument::live('posts',$article) && CmsDocument::live('projects',[]),'Distinguish drafts from instantly public projects');
check(!isset(CmsDocument::validate('team',['name'=>'Test','role_title'=>'Designer','user_id'=>4])['user_id']),'Only user management links staff identities');
check(CmsDocument::validate('packages',['title'=>'Build','track'=>'growth'])['track']==='growth','Recognize existing package tracks');
foreach ([
    ['posts',['slug'=>'bad/slug']],
    ['services',['title'=>'  ']],
    ['projects',['image_url'=>'//other.example/image.png']],
    ['projects',['live_url'=>'javascript:alert(1)']],
    ['portfolio',['project_url'=>'/\\other.example']],
    ['packages',['track'=>'unknown']],
] as [$kind,$input]) {
    try {
        CmsDocument::validate($kind,$input+['title'=>'Sample']);
        throw new RuntimeException('Accepted invalid CMS data');
    } catch (InvalidArgumentException) {
        check(true,'Reject invalid '.$kind.' '.array_key_first($input));
    }
}
