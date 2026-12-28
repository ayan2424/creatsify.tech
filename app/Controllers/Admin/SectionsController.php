<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Models\HomeLayout;
use Core\Request;
use Core\Response;

class SectionsController
{
    public function index(Request $request): Response
    {
        $history = HomeLayout::history();
        $revision = (int)$request->get('revision', 0);
        $rows = HomeLayout::current();
        foreach ($history as $item) {
            if ($revision === (int)$item['id']) $rows = json_decode($item['layout_json'], true, 512, JSON_THROW_ON_ERROR);
        }
        return view('admin/sections/index', compact('history','rows','revision') + ['meta_title'=>'Homepage editor']);
    }

    public function save(Request $request): Response
    {
        $publish = $request->input('intent') === 'publish';
        try {
            HomeLayout::save((array)$request->input('blocks', []), $publish, (int)$request->input('version', -1));
        } catch (\InvalidArgumentException $e) {
            flash('error', $e->getMessage());
            return Response::redirect('/admin/sections');
        }
        audit_log($publish ? 'publish_home' : 'draft_home','section',null,'Saved homepage revision');
        flash('success', $publish ? 'Published. Allow a minute for the homepage cache to refresh.' : 'Draft saved. The public homepage is unchanged.');
        $path = '/admin/sections';
        if (!$publish) $path .= '?revision=' . (int)HomeLayout::history()[0]['id'];
        return Response::redirect($path);
    }
}
