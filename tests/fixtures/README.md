# Test fixtures

`system-users.json` is a snapshot of the users, departments, department roles and
role permissions in the local dev database (`vertex_pl`). `NcrFullSystemTest` loads
it into `vertex_pl_test` and uses only active users in active departments.

Refresh it after changing users, departments or roles (reads `vertex_pl`, writes the file only):

```powershell
php artisan tinker --execute="`$d=['departments'=>App\Models\Department::orderBy('id')->get(['code','name_th','is_active']),'department_roles'=>DB::table('department_roles')->orderBy('id')->get(['code','name_th']),'roles'=>Spatie\Permission\Models\Role::with('permissions')->orderBy('id')->get()->mapWithKeys(fn(`$r)=>[`$r->name=>`$r->permissions->pluck('name')->sort()->values()]),'users'=>App\Models\User::with('roles','department')->orderBy('id')->get()->map(fn(`$u)=>['email'=>`$u->email,'name'=>`$u->name,'department'=>`$u->department?->code,'department_role'=>`$u->department_role,'roles'=>`$u->roles->pluck('name')->values(),'direct_permissions'=>`$u->getDirectPermissions()->pluck('name')->values(),'is_active'=>(bool)`$u->is_active])]; file_put_contents(base_path('tests/fixtures/system-users.json'), json_encode(`$d, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));"
```

Mock accounts only (`@mock.vertexpl.local`, `admin@example.com`); no passwords are stored.
