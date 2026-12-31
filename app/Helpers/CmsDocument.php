<?php
declare(strict_types=1);
namespace App\Helpers;

use App\Models\{MemberPortfolio,Post,Project,Service,ServicePackage,TeamMember};
use InvalidArgumentException;

/** A shared form description and server-side write allowlist. */
final class CmsDocument
{
    public const MODELS = [
        'projects'=>Project::class,'services'=>Service::class,'packages'=>ServicePackage::class,
        'posts'=>Post::class,'team'=>TeamMember::class,'portfolio'=>MemberPortfolio::class,
    ];
    private const FIELDS = [
        'projects'=>'title slug category subcategory client status summary description tech_stack image_url image_alt live_url is_software sale_mode gumroad_product_id gumroad_url license_options license_terms price promo_price promo_until_utc featured sort_order',
        'services'=>'title slug icon short_description full_description deliverables sort_order is_active',
        'packages'=>'title slug track tier_badge subtitle price_label billing_cycle delivery_time features cta_text sort_order is_popular is_active',
        'posts'=>'title slug category cover_image excerpt content is_published',
        'team'=>'name slug role_title avatar email phone bio skills github_url linkedin_url portfolio_url cv_url profile_public sort_order is_active',
        'portfolio'=>'title slug category client role_in_project completion_date summary description tech_stack image_url project_url sort_order is_featured',
    ];
    private const FLAGS = ['profile_public','is_active','is_published','is_popular','featured','is_featured','is_software'];
    private const LONG = ['license_terms','summary','description','short_description','full_description','deliverables','subtitle','features','excerpt','content','bio'];
    private const IMAGES = ['image_url','cover_image','avatar'];
    private const LENGTH = [
        'title'=>200,'slug'=>200,'category'=>100,'client'=>150,'status'=>50,'summary'=>350,
        'name'=>150,'role_title'=>150,'role_in_project'=>150,'email'=>150,'phone'=>50,
        'completion_date'=>50,'short_description'=>350,'excerpt'=>400,'subtitle'=>350,'icon'=>80,
        'gumroad_product_id'=>128,'license_terms'=>2000,'price'=>50,'promo_price'=>50,'promo_until_utc'=>16,'price_label'=>40,'billing_cycle'=>40,'delivery_time'=>80,'tier_badge'=>80,'cta_text'=>80,
        'bio'=>16000,'description'=>200000,'full_description'=>200000,'content'=>200000,
        'features'=>16000,'deliverables'=>16000,
    ];

    public static function fields(string $kind): array
    {
        $defaults = ['sale_mode'=>'direct','sort_order'=>0,'status'=>'Delivered','price'=>'','track'=>'dev','icon'=>'server',
            'price_label'=>'Custom','billing_cycle'=>'project','delivery_time'=>'2–4 weeks',
            'category'=>match($kind){'projects'=>'web-dev','posts'=>'Engineering',default=>'Design'},
            'cta_text'=>'Select package','completion_date'=>date('Y')];
        $fields = [];
        foreach (explode(' ',self::FIELDS[$kind]) as $name) {
            $options = match(true) {
                $name==='sale_mode'=>['direct'=>'Gumroad when configured','inquiry'=>'Request only','unavailable'=>'Visible, unavailable','hidden'=>'Hidden from public listings'],
                $name==='category' && $kind==='projects'=>Project::categories(),
                $name==='track'=>array_map(fn($t)=>$t['short'],ServicePackage::tracks()),
                default=>null,
            };
            $type = match (true) {
                $options!==null=>'select',
                in_array($name,self::FLAGS,true)=>'checkbox',
                in_array($name,self::IMAGES,true)=>'image',
                in_array($name,self::LONG,true)=>'textarea',
                $name==='sort_order'=>'number',
                $name==='email'=>'email',
                default=>'text',
            };
            $fields[$name] = [
                'type'=>$type,'options'=>$options,'max'=>$kind==='packages' && in_array($name,['title','slug'],true) ? 180 : (self::LENGTH[$name] ?? 255),
                'required'=>in_array($name,['title','name','role_title'],true),
                'default'=>$defaults[$name] ?? ($type==='checkbox'?0:''),
            ];
        }
        return $fields;
    }

    public static function validate(string $kind,array $input): array
    {
        $data = [];
        foreach (self::fields($kind) as $name=>$field) {
            $value = $input[$name] ?? $field['default'];
            $label = ucfirst(str_replace('_',' ',$name));
            if (!is_scalar($value)) throw new InvalidArgumentException("Check $label.");
            if ($field['type']==='checkbox') {
                $data[$name] = (int)in_array($value,[1,'1',true],true);
                continue;
            }
            $text = trim((string)$value);
            if ($field['required'] && $text==='') throw new InvalidArgumentException("$label is required.");
            if (mb_strlen($text)>$field['max']) throw new InvalidArgumentException("Shorten $label.");
            if ($field['options'] && !isset($field['options'][$text])) throw new InvalidArgumentException("Select a valid $label.");
            if ($text!=='' && (str_ends_with($name,'_url') || $field['type']==='image')) {
                $local = str_starts_with($text,'/') && !str_starts_with($text,'//');
                $web = filter_var($text,FILTER_VALIDATE_URL) && in_array(parse_url($text,PHP_URL_SCHEME),['http','https'],true);
                if ((!$local && !$web) || str_contains($text,'\\') || preg_match('/[\x00-\x1f]/',$text)) {
                    throw new InvalidArgumentException("Use a website URL or local path for $label.");
                }
            }
            if ($text!=='' && $name==='email' && !filter_var($text,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Check the email.');
            $data[$name] = $name==='sort_order' ? (int)$text : $text;
        }
        if ($kind==='team' && $data['cv_url']!=='' && !preg_match('~^/assets/uploads/[a-f0-9]{32}\.pdf$~D',$data['cv_url'])) {
            throw new InvalidArgumentException('Use a public PDF path from the media library.');
        }
        if ($kind === 'projects') {
            if ($data['gumroad_url'] !== '' && !Project::checkoutUrl($data['gumroad_url'])) {
                throw new InvalidArgumentException('Use the official HTTPS Gumroad product link ending in /l/product.');
            }
            $until = $data['promo_until_utc'];
            if ($until !== '' || $data['promo_price'] !== '') {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $until, new \DateTimeZone('UTC'));
                if (!$date || $date->format('Y-m-d H:i') !== $until || !$data['promo_price'] || !$data['price']) {
                    throw new InvalidArgumentException('Enter regular and promotional prices with an end time in UTC (YYYY-MM-DD HH:MM).');
                }
            }
        }
        $data['slug'] = $data['slug'] ?: trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/','-',$data['title'] ?? $data['name'])),'-');
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,199}$/D',$data['slug'])) {
            throw new InvalidArgumentException('Use letters, numbers, dashes or underscores for the slug.');
        }
        return $data;
    }

    public static function live(string $kind,array $row): bool
    {
        return match ($kind) {
            'projects','portfolio'=>true,
            'posts'=>!empty($row['is_published']),
            default=>!empty($row['is_active']),
        };
    }
}
