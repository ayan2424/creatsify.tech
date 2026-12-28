<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Traffic;
use Core\Request;
use Core\Response;

final class AnalyticsController
{
    public function index(Request $request): Response
    {
        $days = (int)$request->get('days', 7);
        if (!in_array($days, [7,14,30], true)) $days = 7;
        $source = (string)$request->get('source', '');
        $device = (string)$request->get('device', '');
        if (!in_array($source, Traffic::SOURCES, true)) $source = '';
        if (!in_array($device, Traffic::DEVICES, true)) $device = '';
        $filters = compact('days','source','device');
        $report = Traffic::report($days,$source,$device,$request->get('format') === 'pulse');
        $headers = ['day','sessions','views','inquiries','whatsapp','service','work','brief','completed'];
        if ($request->get('format') === 'csv') {
            $file = fopen('php://temp','w+');
            fputcsv($file, $headers, ',', '"', '');
            foreach ($report['daysList'] as $row) {
                fputcsv($file, array_map(fn($key) => $row[$key] ?? 0, $headers), ',', '"', '');
            }
            rewind($file);
            return Response::make(stream_get_contents($file), 200, [
                'Content-Type'=>'text/csv; charset=utf-8',
                'Content-Disposition'=>'attachment; filename="creatsify-traffic-'.date('Y-m-d').'.csv"',
                'Cache-Control'=>'private, no-store',
            ]);
        }
        if ($request->get('format') === 'pulse') {
            return Response::json(['recent'=>$report['recent']], 200, ['Cache-Control'=>'private, no-store']);
        }
        return view('admin/analytics/index', $report + ['filters'=>$filters, 'meta_title'=>'Traffic and inquiries']);
    }
}
