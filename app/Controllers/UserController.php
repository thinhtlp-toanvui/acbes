<?php

namespace App\Controllers;

use App\Activity;
use App\Auth;
use App\DB;
use App\HttpError;
use App\Mailer;
use App\Permissions;

final class UserController
{
    public function index(): string
    {
        return view('admin/users', [
            'title' => 'Người dùng',
            'users' => DB::all('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.name'),
        ], 'admin/layout');
    }

    public function create(): string
    {
        return $this->form(['id' => null, 'name' => '', 'email' => '', 'role_id' => 0, 'is_active' => 1]);
    }

    public function edit(int $id): string
    {
        return $this->form($this->manageable($id));
    }

    private function form(array $user, array $errors = []): string
    {
        if ($errors) {
            http_response_code(422);
        }
        $roles = array_filter(DB::all('SELECT * FROM roles ORDER BY is_super DESC, id'), static fn($r) => Auth::canGrantRole((int) $r['id']));
        return view('admin/user-form', [
            'title' => $user['id'] ? 'Sửa người dùng ' . $user['name'] : 'Thêm người dùng',
            'user' => $user, 'roles' => $roles, 'errors' => $errors, 'mail' => Mailer::enabled(),
            'isSelf' => $user['id'] && (int) $user['id'] === Auth::id(),
        ], 'admin/layout');
    }

    /** @return array{0: array, 1: array<string, string>} */
    private function validate(?int $id): array
    {
        $data = [
            'name' => mb_substr(input('name'), 0, 120),
            'email' => mb_strtolower(mb_substr(input('email'), 0, 190)),
            'role_id' => (int) input('role_id'),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        $errors = [];
        if ($data['name'] === '') {
            $errors['name'] = 'Hãy nhập họ tên.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Hãy nhập địa chỉ email hợp lệ.';
        } elseif (DB::value('SELECT id FROM users WHERE email = ? AND id <> ?', [$data['email'], $id ?? 0])) {
            $errors['email'] = 'Email này đã có tài khoản.';
        }
        if (!Auth::canGrantRole($data['role_id'])) {
            $errors['role_id'] = 'Hãy chọn một vai trò trong danh sách.';
        }
        return [$data, $errors];
    }

    public function store(): string
    {
        [$data, $errors] = $this->validate(null);
        $password = (string) ($_POST['password'] ?? '');
        $invite = isset($_POST['send_invite']) && Mailer::enabled();
        if (!$invite && $problem = Auth::passwordProblem($password)) {
            $errors['password'] = $problem;
        }
        if ($errors) {
            return $this->form($data + ['id' => null], $errors);
        }
        $data['password_hash'] = password_hash($invite ? bin2hex(random_bytes(32)) : $password, PASSWORD_DEFAULT);
        $id = DB::insert('users', $data);
        Activity::log("Thêm người dùng {$data['email']}");
        $invite ? $this->sendInvite($id) : flash("Đã thêm {$data['name']}.");
        redirect('/admin/users');
    }

    public function update(int $id): string
    {
        $user = $this->manageable($id);
        [$data, $errors] = $this->validate($id);
        if ($id === Auth::id()) {
            // Nobody can lock themselves out or change their own rights.
            $data['role_id'] = (int) $user['role_id'];
            $data['is_active'] = 1;
            unset($errors['role_id']);
        } elseif ($user['is_super'] && $user['is_active'] && ($data['role_id'] !== (int) $user['role_id'] || !$data['is_active']) && $this->isLastSuper()) {
            $errors['role_id'] = 'Website cần ít nhất một quản trị viên cao nhất đang hoạt động.';
        }
        $password = (string) ($_POST['password'] ?? '');
        if ($password !== '' && $problem = Auth::passwordProblem($password)) {
            $errors['password'] = $problem;
        }
        if ($errors) {
            return $this->form($data + $user, $errors);
        }
        DB::update('users', $id, $data);
        if ($password !== '') {
            Auth::setPassword($id, $password);
        }
        Activity::log("Sửa người dùng {$data['email']}");
        flash("Đã lưu {$data['name']}.");
        redirect('/admin/users');
    }

    public function invite(int $id): never
    {
        $this->manageable($id);
        $this->sendInvite($id);
        redirect("/admin/users/$id");
    }

    private function sendInvite(int $id): void
    {
        $user = Auth::find($id);
        $error = Mailer::template('user_invite', $user['email'], [
            'name' => $user['name'], 'site' => setting('site_name'), 'role' => $user['role_name'], 'link' => Auth::passwordLink($id, 72),
        ]);
        $error === null
            ? flash("Đã gửi email mời đặt mật khẩu tới {$user['email']}.")
            : flash("Tài khoản đã có nhưng chưa gửi được email mời: $error", 'error');
    }

    public function delete(int $id): never
    {
        $user = $this->manageable($id);
        if ($id === Auth::id()) {
            flash('Bạn không thể xóa tài khoản của chính mình.', 'error');
        } elseif ($user['is_super'] && $user['is_active'] && $this->isLastSuper()) {
            flash('Website cần ít nhất một quản trị viên cao nhất đang hoạt động.', 'error');
        } else {
            DB::delete('users', $id);
            Activity::log("Xóa người dùng {$user['email']}");
            flash("Đã xóa {$user['name']}.");
        }
        redirect('/admin/users');
    }

    /** Loads a user the current one is allowed to act on. */
    private function manageable(int $id): array
    {
        $user = Auth::find($id) ?? throw new HttpError(404);
        if ($id !== Auth::id() && !Auth::canGrantRole((int) $user['role_id'])) {
            throw new HttpError(403, 'Tài khoản này có quyền cao hơn bạn.');
        }
        return $user;
    }

    private function isLastSuper(): bool
    {
        return (int) DB::value('SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.is_super = 1 AND u.is_active = 1') <= 1;
    }

    // ------------------------------------------------------------ Vai trò. Chỉ quản trị viên cao nhất được sửa.

    public function roles(): string
    {
        $roles = DB::all('SELECT r.*, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS members FROM roles r ORDER BY is_super DESC, id');
        foreach ($roles as &$role) {
            $role['permissions'] = Auth::rolePermissions((int) $role['id'], (bool) $role['is_super']);
        }
        return view('admin/roles', ['title' => 'Vai trò và quyền', 'roles' => $roles, 'permissions' => Permissions::all()], 'admin/layout');
    }

    public function roleForm(?int $id = null, ?array $role = null, ?string $error = null): string
    {
        $role ??= $id ? $this->role($id) : ['id' => null, 'name' => '', 'description' => '', 'permissions' => []];
        $this->superOnly();
        return view('admin/role-form', [
            'title' => $id ? "Sửa vai trò {$role['name']}" : 'Thêm vai trò', 'role' => $role, 'permissions' => Permissions::all(), 'error' => $error,
        ], 'admin/layout');
    }

    public function saveRole(?int $id = null): string
    {
        $this->superOnly();
        if ($id) {
            $this->role($id);
        }
        $chosen = array_values(array_intersect(array_keys(Permissions::all()), (array) ($_POST['permissions'] ?? [])));
        $data = ['name' => mb_substr(input('name'), 0, 100), 'description' => mb_substr(input('description'), 0, 255)];
        $error = match (true) {
            $data['name'] === '' => 'Hãy nhập tên vai trò.',
            (bool) DB::value('SELECT id FROM roles WHERE name = ? AND id <> ?', [$data['name'], $id ?? 0]) => 'Đã có vai trò dùng tên này.',
            default => null,
        };
        if ($error) {
            http_response_code(422);
            return $this->roleForm($id, $data + ['id' => $id, 'permissions' => $chosen], $error);
        }
        if (in_array('pages.manage', $chosen, true) && !in_array('pages.edit', $chosen, true)) {
            $chosen[] = 'pages.edit';
        }
        $id ? DB::update('roles', $id, $data) : $id = DB::insert('roles', $data);
        DB::run('DELETE FROM role_permissions WHERE role_id = ?', [$id]);
        foreach ($chosen as $permission) {
            DB::insert('role_permissions', ['role_id' => $id, 'permission' => $permission]);
        }
        Activity::log("Lưu vai trò {$data['name']}");
        flash("Đã lưu vai trò {$data['name']}.");
        redirect('/admin/roles');
    }

    public function deleteRole(int $id): never
    {
        $this->superOnly();
        $role = $this->role($id);
        if (DB::value('SELECT COUNT(*) FROM users WHERE role_id = ?', [$id])) {
            flash('Vai trò này đang có người dùng. Hãy chuyển họ sang vai trò khác trước.', 'error');
        } else {
            DB::delete('roles', $id);
            Activity::log("Xóa vai trò {$role['name']}");
            flash("Đã xóa vai trò {$role['name']}.");
        }
        redirect('/admin/roles');
    }

    private function role(int $id): array
    {
        $role = DB::one('SELECT * FROM roles WHERE id = ? AND is_super = 0', [$id]) ?? throw new HttpError(404);
        return $role + ['permissions' => Auth::rolePermissions($id, false)];
    }

    private function superOnly(): void
    {
        if (!Auth::isSuper()) {
            throw new HttpError(403, 'Chỉ quản trị viên cao nhất được thay đổi vai trò.');
        }
    }
}
