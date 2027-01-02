<?php
declare(strict_types=1);
namespace App\Controllers\Api;

use App\Helpers\{CmsDocument,DeskAccess};
use App\Models\{ClientReview,GumroadCheckout,HomeLayout,Media,MemberPortfolio,Project,TeamMember};
use Core\{Request,Response};
use InvalidArgumentException;
use App\Models\ProjectCase;
use App\Models\SiteNotice;
use App\Helpers\Picture;

final class DeskCmsController
{
    private function error(string $message='Content access required.',int $status=403): Response
    {
        return Response::json(['error'=>$message],$status);
    }

    private function layout(): Response
    {
        $history=HomeLayout::history();
        foreach ($history as &$revision) {
            $revision['blocks']=json_decode($revision['layout_json'],true,512,JSON_THROW_ON_ERROR);
            if ($revision['kind']==='scheduled') {
                $revision['due']=$revision['blocks']['due'];
                $revision['blocks']=$revision['blocks']['blocks'];
            }
            unset($revision['layout_json']);
        }
        return Response::json(['history'=>$history,'notice'=>SiteNotice::current(),'current'=>HomeLayout::current(),'labels'=>HomeLayout::BLOCKS]);
    }

    public function read(Request $request,string $section): Response
    {
        if (!DeskAccess::can("$section.view")) return $this->error();
        if ($section==='sections') return $this->layout();
        $member=(int)$request->get('member',0);
        $kind=$section==='team' && $member ? 'portfolio' : $section;
        $id=(int)$request->get('id',0);
        if ($section==='reviews') {
            $review=ClientReview::findById($id);
            if (!$review) return $this->error('Review not found.',404);
            if ($review['status']==='approved' && empty($review['evidence_ref'])) $review['status']='pending';
            unset($review['ip_address']);
            return Response::json(['row'=>$review]);
        }
        if ($section==='media') {
            $file=db()->fetchOne('SELECT id,path,original_name,mime_type,file_size FROM media WHERE id=?',[$id]);
            if ($file) $file['social']=Picture::variants($file['path'])['social']??null;
            return $file ? Response::json(['row'=>$file]) : $this->error('File not found.',404);
        }
        if (!isset(CmsDocument::MODELS[$kind]) || $section==='portfolio') return $this->error();
        $model=CmsDocument::MODELS[$kind];
        $row=$id ? $model::findById($id) : [];
        if ($id && (!$row || ($kind==='portfolio' && (int)$row['member_id']!==$member))) {
            return $this->error('This record is unavailable.',404);
        }
        $fields=CmsDocument::fields($kind);
        if ($kind==='projects' && $row) {
            $row['category']=Project::normalizeCategory($row['category']);
            if (!isset($fields['category']['options'][$row['category']])) {
                $fields['category']['options'][$row['category']]=$row['category'];
            }
        }
        $portfolio=[];
        if ($kind==='team' && $id) {
            $portfolio=array_map(fn($item)=>array_intersect_key($item,array_flip(['id','title','is_featured'])),MemberPortfolio::forMember($id));
        }
        $checkout = null;
        if ($kind==='projects' && $row && isset(Project::EDITIONS[$row['slug']]) && has_role('super_admin')) {
            $checkout = ['edition'=>Project::EDITIONS[$row['slug']], 'problem'=>GumroadCheckout::problem($row),
                'verified'=>GumroadCheckout::approved($row), 'direct'=>Project::offer($row)['checkout_mode']==='direct'];
        }
        $row=array_intersect_key($row,$fields);
        return Response::json(['checkout'=>$checkout,
            'cases'=>$kind==='projects' && $id && DeskAccess::can('projects.edit') ? ProjectCase::history($id) : null,
            'fields'=>$fields,'row'=>$row,'portfolio'=>$portfolio,'live'=>CmsDocument::live($kind,$row)]);
    }

    public function write(Request $request,string $section): Response
    {
        if (!DeskAccess::can("$section.view")) return $this->error();
        $action=$request->input('action','save');
        $id=(int)$request->input('id',0);
        $member=(int)$request->input('member',0);
        $kind=$section==='team' && $member ? 'portfolio' : $section;
        try {
            if ($section==='sections') {
                if ($action==='notice') {
                    if (!DeskAccess::can('sections.edit') || !DeskAccess::can('sections.publish')) return $this->error();
                    $input=(array)$request->input('notice');
                    $before=SiteNotice::current();
                    if (($before['mode']==='maintenance' && $before['expires']>time() || ($input['mode']??'')==='maintenance')
                        && !has_role('super_admin')) return $this->error('Maintenance requires Super Admin access.');
                    if ($before['version']!==(int)$request->input('version',-1)) return $this->error('Notice changed. Reload before saving.',409);
                    $slot=SiteNotice::save($before['version'],$input,time());
                    audit_log('site_notice_'.$slot['mode'],'section');
                    return Response::json(['notice'=>$slot]);
                }
                if (!in_array($action,['draft','publish','schedule'],true)) return $this->error('Choose draft, schedule or publish.',422);
                if (!DeskAccess::can('sections.edit') || ($action!=='draft' && !DeskAccess::can('sections.publish'))) return $this->error();
                $blocks=$request->input('blocks');
                if (!is_array($blocks)) return $this->error('Supply the complete layout.',422);
                $version=(int)$request->input('version',-1);
                if ((HomeLayout::history()[0]['kind'] ?? '')==='scheduled' && !DeskAccess::can('sections.publish')) {
                    return $this->error('A publisher must clear the current schedule first.');
                }
                HomeLayout::save($blocks,$action==='publish',$version,$action==='schedule'?(int)$request->input('due',0):null);
                audit_log('homepage_'.$action,'section');
                return $this->layout();
            }

            if ($kind==='projects' && $action==='case') {
                $mode=$request->input('mode');
                if (!DeskAccess::can('projects.edit') || ($mode!=='draft' && !DeskAccess::can('projects.publish'))) return $this->error();
                ProjectCase::save($id,(int)$request->input('version',-1),(string)$mode,(array)$request->input('blocks'),
                    $request->input('approved')===true,auth_id());
                audit_log('case_'.$mode,'projects',$id);
                return Response::json(['cases'=>ProjectCase::history($id)]);
            }

            $grant=match($action) {
                'save'=>$id?'edit':'create',
                'delete'=>'delete',
                'upload','variants'=>'create',
                'verify_checkout','toggle','popular','status','feature'=>'publish',
                default=>null,
            };
            if (!$grant || !DeskAccess::can("$section.$grant")) return $this->error();
            if ($section==='media' && $action==='upload') return $this->upload($request);
            if (!$id && $action!=='save') return $this->error('Select a record.',422);
            $model=match($kind) {
                'media'=>Media::class,'reviews'=>ClientReview::class,
                default=>CmsDocument::MODELS[$kind] ?? null,
            };
            if (!$model || $section==='portfolio') return $this->error();
            $row=$id ? ($section==='media' ? db()->fetchOne('SELECT id,path FROM media WHERE id=?',[$id]) : $model::findById($id)) : [];
            if ($id && !$row) return $this->error('Record not found.',404);
            if ($kind==='portfolio' && (!TeamMember::findById($member) || ($row && (int)$row['member_id']!==$member))) {
                return $this->error('This project does not belong to that member.',404);
            }
            if ($action==='variants' && $kind==='media') {
                if (!Picture::variants($row['path']) || !Picture::build(app()->getBasePath().'/public'.$row['path'])) {
                    return $this->error('Original retained. Check GD WebP support, orientation, image size and storage permissions.',422);
                }
                audit_log('cms_variants','media',$id);
                return Response::json(['success'=>true]);
            }
            if ($action==='verify_checkout') {
                if ($kind!=='projects' || !has_role('super_admin')) return $this->error();
                GumroadCheckout::verify($row);
            } elseif ($action==='delete') {
                if ($kind==='team' && (!empty($row['user_id']) || db()->fetchValue('SELECT id FROM agency_project_members WHERE team_member_id=? LIMIT 1',[$id]))) {
                    return $this->error('Unlink this staff profile or deactivate it to preserve assignment history.',409);
                }
                if ($kind==='media' && !preg_match('~^/assets/uploads/[a-z0-9_.-]+$~iD',$row['path'])) {
                    return $this->error('Only library uploads can be removed here.',422);
                }
                $model::delete($id);
            } elseif ($action==='save' && isset(CmsDocument::MODELS[$kind])) {
                $input=$request->input('fields',[]);
                if (!is_array($input)) return $this->error('Missing content fields.',422);
                $data=CmsDocument::validate($kind,$input);
                if ((CmsDocument::live($kind,$row) || CmsDocument::live($kind,$data)) && !DeskAccess::can("$section.publish")) {
                    return $this->error('Publishing access is required to change live content.');
                }
                if ($kind==='projects' && !empty($data['gumroad_product_id']) &&
                    db()->fetchValue('SELECT id FROM projects WHERE id<>? AND BINARY gumroad_product_id=? LIMIT 1',[$id,$data['gumroad_product_id']])) {
                    return $this->error('This Gumroad product is already linked to another project.',409);
                }
                if ($kind==='portfolio') $data['member_id']=$member;
                if ($kind==='posts' && !$id) $data['author_id']=auth_id();
                if ($kind==='posts' && $data['is_published'] && empty($row['published_at'])) $data['published_at']=date('Y-m-d H:i:s');
                if ($id) $model::update($id,$data);
                else $id=$model::create($data);
            } elseif ($action==='feature' && in_array($kind,['projects','reviews','portfolio'],true)) {
                $model::toggleFeatured($id);
            } elseif ($action==='popular' && $kind==='packages') {
                $model::togglePopular($id);
            } elseif ($action==='toggle' && in_array($kind,['team','services','packages','posts'],true)) {
                if ($kind==='posts') $model::togglePublish($id);
                else $model::toggleActive($id);
            } elseif ($action==='status' && $kind==='reviews' && in_array($request->input('status'),['approved','pending','rejected'],true)) {
                ClientReview::updateStatus($id,$request->input('status'),(array)$request->input('fields',[]));
            } else return $this->error('Unsupported action.',422);
            audit_log('cms_'.$action,$kind,$id);
            return Response::json(['success'=>true,'id'=>$id]);
        } catch (InvalidArgumentException $error) {
            return $this->error($error->getMessage(),str_contains($error->getMessage(),'revision')?409:422);
        } catch (\PDOException $error) {
            if ($error->getCode()==='23000') return $this->error('Check for duplicate slugs or linked records.',409);
            if ($error->getCode()==='22001') return $this->error('A field exceeds its maximum length.',422);
            throw $error;
        }
    }

    private function upload(Request $request): Response
    {
        $file=$request->file('file');
        if (!$file || $file['error']!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size']>20*1024*1024) {
            return $this->error('Choose one file up to 20 MB within the server upload limit.',422);
        }
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extensions=[
            'image/jpeg'=>['jpg','jpeg'],'image/png'=>['png'],'image/webp'=>['webp'],'image/gif'=>['gif'],
            'image/vnd.microsoft.icon'=>['ico'],'image/x-icon'=>['ico'],'application/pdf'=>['pdf'],'video/mp4'=>['mp4'],
        ];
        $original=basename($file['name']);
        $ext=strtolower(pathinfo($original,PATHINFO_EXTENSION));
        if (!in_array($ext,$extensions[$mime] ?? [],true)) return $this->error('File type and extension must match a supported format.',422);
        $name=bin2hex(random_bytes(16)).'.'.$ext;
        $path='/assets/uploads/'.$name;
        $dest=app()->getBasePath().'/public'.$path;
        if (!is_dir(dirname($dest))) mkdir(dirname($dest),0755,true);
        if (!move_uploaded_file($file['tmp_name'],$dest)) return $this->error('File storage unavailable.',503);
        try {
            $id=Media::create(['filename'=>$name,'original_name'=>mb_substr($original,0,240),'mime_type'=>$mime,'file_size'=>$file['size'],'path'=>$path]);
        } catch (\Throwable $error) {
            unlink($dest);
            throw $error;
        }
        if (in_array($mime,['image/jpeg','image/png','image/webp'],true)) Picture::build($dest);
        audit_log('upload_media','media',$id);
        return Response::json(['id'=>$id,'path'=>$path]);
    }
}
