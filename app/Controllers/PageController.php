<?php

namespace App\Controllers;

use App\Activity;
use App\Auth;
use App\DB;
use App\Html;
use App\HttpError;

final class PageController
{
    private const RESERVED = ['admin', 'assets', 'uploads', 'home', 'index', 'public', 'sitemap'];

    public function index(): string
    {
        return view('admin/pages', [
            'title' => 'Trang',
            'pages' => DB::all('SELECT p.*, u.name AS editor FROM pages p LEFT JOIN users u ON u.id = p.updated_by ORDER BY p.sort_order, p.id'),
        ], 'admin/layout');
    }

    public function create(): string
    {
        return $this->form(['id' => null, 'slug' => '', 'title' => '', 'nav_label' => '', 'nav_group' => '', 'lead_text' => '', 'body' => '', 'meta_description' => '', 'template' => 'default', 'in_nav' => 1, 'is_published' => 0, 'is_system' => 0]);
    }

    public function edit(int $id): string
    {
        return $this->form($this->find($id));
    }

    private function form(array $page, array $errors = []): string
    {
        if ($errors) {
            http_response_code(422);
        }
        return view('admin/page-form', [
            'title' => $page['id'] ? 'Sửa trang ' . $page['title'] : 'Thêm trang',
            'page' => $page,
            'errors' => $errors,
            'editor' => true,
            'groups' => array_column(DB::all("SELECT DISTINCT nav_group FROM pages WHERE nav_group <> '' ORDER BY nav_group"), 'nav_group'),
            'revisions' => $page['id'] ? DB::all('SELECT r.id, r.created_at, u.name AS editor FROM page_revisions r LEFT JOIN users u ON u.id = r.user_id WHERE r.page_id = ? ORDER BY r.id DESC LIMIT 20', [$page['id']]) : [],
        ], 'admin/layout');
    }

    public function store(): string
    {
        [$data, $errors] = $this->validate(null);
        if ($errors) {
            return $this->form($data + ['id' => null, 'template' => 'default', 'is_system' => 0], $errors);
        }
        $data['sort_order'] = 10 + (int) DB::value('SELECT MAX(sort_order) FROM pages');
        $id = DB::insert('pages', $data);
        Activity::log("Tạo trang {$data['title']}");
        flash('Đã tạo trang.');
        redirect("/admin/pages/$id");
    }

    public function update(int $id): string
    {
        $page = $this->find($id);
        [$data, $errors] = $this->validate($page);
        if ($errors) {
            return $this->form($data + $page, $errors);
        }
        if (array_intersect_key($page, ['title' => 1, 'lead_text' => 1, 'body' => 1]) != array_intersect_key($data, ['title' => 1, 'lead_text' => 1, 'body' => 1])) {
            $this->keepRevision($page);
        }
        DB::update('pages', $id, $data);
        Activity::log("Sửa trang {$data['title']}");
        flash('Đã lưu trang.');
        redirect("/admin/pages/$id");
    }

    /** @return array{0: array, 1: array<string, string>} */
    private function validate(?array $page): array
    {
        $data = [
            'title' => mb_substr(input('title'), 0, 200),
            'lead_text' => mb_substr(input('lead_text'), 0, 1000),
            'body' => Html::store(input('body')),
            'meta_description' => mb_substr(input('meta_description'), 0, 300),
            'updated_by' => Auth::id(),
        ];
        $errors = $data['title'] === '' ? ['title' => 'Hãy nhập tiêu đề.'] : [];
        // Address, menu and visibility need the wider permission.
        if (can('pages.manage')) {
            $data['nav_label'] = mb_substr(input('nav_label'), 0, 80);
            if (($page['slug'] ?? '') !== 'home') {
                $data['nav_group'] = mb_substr(input('nav_group'), 0, 80);
                $data['in_nav'] = isset($_POST['in_nav']) ? 1 : 0;
                $data['is_published'] = isset($_POST['is_published']) ? 1 : 0;
            }
            if (!($page['is_system'] ?? 0)) {
                $data['slug'] = mb_substr(slugify(input('slug') ?: $data['title']), 0, 120);
                if ($data['slug'] === '' || in_array($data['slug'], self::RESERVED, true)) {
                    $errors['slug'] = 'Địa chỉ này không dùng được. Hãy chọn địa chỉ khác.';
                } elseif (DB::value('SELECT id FROM pages WHERE slug = ? AND id <> ?', [$data['slug'], $page['id'] ?? 0])) {
                    $errors['slug'] = 'Đã có trang dùng địa chỉ này.';
                }
            }
        }
        return [$data, $errors];
    }

    private function keepRevision(array $page): void
    {
        DB::insert('page_revisions', [
            'page_id' => $page['id'], 'user_id' => $page['updated_by'], 'title' => $page['title'],
            'lead_text' => $page['lead_text'], 'body' => $page['body'], 'created_at' => $page['updated_at'],
        ]);
        $oldest = DB::value('SELECT id FROM page_revisions WHERE page_id = ? ORDER BY id DESC LIMIT 1 OFFSET 20', [$page['id']]);
        if ($oldest) {
            DB::run('DELETE FROM page_revisions WHERE page_id = ? AND id <= ?', [$page['id'], $oldest]);
        }
    }

    public function revision(int $id, int $revisionId): string
    {
        [$body] = Html::page($this->findRevision($id, $revisionId)['body']);
        return view('admin/revision', [
            'title' => 'Xem bản cũ', 'page' => $this->find($id), 'revision' => $this->findRevision($id, $revisionId), 'body' => $body,
        ], 'admin/layout');
    }

    public function restore(int $id, int $revisionId): never
    {
        $page = $this->find($id);
        $revision = $this->findRevision($id, $revisionId);
        $this->keepRevision($page);
        DB::update('pages', $id, [
            'title' => $revision['title'], 'lead_text' => $revision['lead_text'], 'body' => $revision['body'], 'updated_by' => Auth::id(),
        ]);
        Activity::log("Khôi phục bản cũ của trang {$page['title']}");
        flash('Đã khôi phục. Bản trước khi khôi phục vẫn được giữ trong lịch sử.');
        redirect("/admin/pages/$id");
    }

    public function delete(int $id): never
    {
        $page = $this->find($id);
        if ($page['is_system']) {
            flash('Đây là trang có chức năng riêng nên không xóa được. Bạn có thể bỏ chọn “Hiển thị công khai”.', 'error');
            redirect("/admin/pages/$id");
        }
        DB::delete('pages', $id);
        Activity::log("Xóa trang {$page['title']}");
        flash("Đã xóa trang {$page['title']}.");
        redirect('/admin/pages');
    }

    public function sort(): string
    {
        ResourceController::saveOrder('pages');
        return '{"ok":true}';
    }

    private function find(int $id): array
    {
        return DB::one('SELECT * FROM pages WHERE id = ?', [$id]) ?? throw new HttpError(404);
    }

    private function findRevision(int $pageId, int $id): array
    {
        return DB::one('SELECT r.*, u.name AS editor FROM page_revisions r LEFT JOIN users u ON u.id = r.user_id WHERE r.id = ? AND r.page_id = ?', [$id, $pageId]) ?? throw new HttpError(404);
    }
}
