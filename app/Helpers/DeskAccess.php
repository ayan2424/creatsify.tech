<?php
declare(strict_types=1);
namespace App\Helpers;

use App\Models\Role;

final class DeskAccess
{
    public const RESTRICTED = ['users','roles','settings','integrations','jobs','backups','audit-logs'];
    public const ASSIGNABLE = ['delivery-finance','billing','inquiries','clients','contracts','proposals','tickets','notes','chat','agency-projects'];
    public const BUILTINS = ['super_admin','admin','editor'];
    private const CONTENT = ['sections','projects','services','packages','posts','reviews','media'];
    private const ACTIONS = ['view','create','edit','delete','export','assign','publish','send'];
    private static array $resolved = [];

    public static function catalog(): array
    {
        $rows = [
            'analytics'=>'view export',
            'inquiries'=>'view edit delete assign send export',
            'clients'=>'view create edit delete assign export',
            'proposal-templates'=>'view create edit',
            'billing'=>'view create edit send export',
            'contracts'=>'view create edit send',
            'proposals'=>'view create edit delete export send',
            'tickets'=>'view create edit delete assign send export',
            'notes'=>'view create edit delete export',
            'delivery-finance'=>'view edit',
            'agency-projects'=>'view create edit assign export',
            'team'=>'view create edit delete publish export',
            'chat'=>'view edit assign send',
            'whatsapp'=>'view send edit assign',
            'sms'=>'view send edit assign',
            'sections'=>'view edit publish',
            'projects'=>'view create edit delete publish export',
            'services'=>'view create edit delete publish export',
            'packages'=>'view create edit delete publish export',
            'posts'=>'view create edit delete publish export',
            'reviews'=>'view edit delete publish export',
            'media'=>'view create delete export',
            'seo'=>'view edit',
            'newsletter'=>'view create edit delete send export',
            'automations'=>'view create edit delete publish',
        ];
        return array_map(fn($actions)=>explode(' ',$actions),$rows);
    }

    /** Only explicitly recognized grants can authorize a custom role. */
    public static function grants(string $role, ?string $stored): array
    {
        $permissions = [];
        $scopes = [];
        if (in_array($role,self::BUILTINS,true)) {
            foreach (['overview',...array_keys(self::catalog()),...self::RESTRICTED] as $module) {
                if ($role!=='super_admin' && in_array($module,self::RESTRICTED,true)) continue;
                if ($role==='editor' && !in_array($module,self::CONTENT,true)) continue;
                $scopes[$module] = 'all';
                foreach ($role==='editor' ? ['view','create','edit','delete','publish'] : self::ACTIONS as $action) {
                    $permissions[] = "$module.$action";
                }
            }
        } else {
            $config = json_decode($stored ?? '',true);
            $allowed = $config['permissions'] ?? [];
            foreach (self::catalog() as $module=>$actions) {
                if (!is_array($allowed) || !in_array("$module.view",$allowed,true)) continue;
                $scope = $config['scopes'][$module] ?? null;
                if (!in_array($scope,['assigned','all'],true)) continue;
                if ($scope==='assigned' && !in_array($module,self::ASSIGNABLE,true)) continue;
                $scopes[$module] = $scope;
                foreach ($actions as $action) {
                    if (in_array("$module.$action",$allowed,true)) $permissions[] = "$module.$action";
                }
            }
        }
        return compact('permissions','scopes');
    }

    public static function current(): array
    {
        $role = auth()['role'] ?? '';
        if ($role==='') return ['permissions'=>[],'scopes'=>[]];
        return self::$resolved[$role] ??= self::grants($role,
            in_array($role,self::BUILTINS,true) ? null : (Role::findBySlug($role)['permissions'] ?? null));
    }

    public static function can(string $permission): bool
    {
        return in_array($permission,self::current()['permissions'],true);
    }

    public static function scope(string $module): string
    {
        return self::current()['scopes'][$module] ?? 'none';
    }
}
