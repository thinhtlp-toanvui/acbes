<?php

namespace App\Controllers;

use App\Activity;
use App\DB;
use App\Html;
use App\HttpError;
use App\Resources;
use App\Upload;
use DateTimeImmutable;
use RuntimeException;

final class ResourceController
{
    private function resource(string $key): array
    {
        $resource = Resources::all()[$key] ?? throw new HttpError(404);
        if (!can($resource['permission'])) {
            throw new HttpError(403);
        }
        foreach ($resource['fields'] as &$field) {
            if (isset($field['source'])) {
                $field['options'] = $this->options($field['source']);
            }
        }
        return $resource + ['key' => $key];
    }

    private function options(string $table): array
    {
        return array_column(DB::all("SELECT id, name FROM `$table` ORDER BY sort_order, id"), 'name', 'id');
    }

    private function find(array $resource, int $id): array
    {
        return DB::one("SELECT * FROM `{$resource['table']}` WHERE id = ?", [$id]) ?? throw new HttpError(404);
    }

    public function index(string $key): string
    {
        $resource = $this->resource($key);
        $where = '';
        $params = [];
        $filters = null;
        $current = null;
        if (isset($resource['filter'])) {
            $filters = $this->options($resource['filter']['source']);
            $current = (int) ($_GET['filter'] ?? array_key_first($filters) ?? 0);
            $where = "WHERE `{$resource['filter']['column']}` = ?";
            $params = [$current];
        }
        $order = $resource['order'] ?? 'sort_order';
        return view('admin/list', [
            'title' => $resource['title'],
            'resource' => $resource,
            'rows' => DB::all("SELECT * FROM `{$resource['table']}` $where ORDER BY `$order`, id", $params),
            'filters' => $filters,
            'current' => $current,
        ], 'admin/layout');
    }

    public function create(string $key): string
    {
        $resource = $this->resource($key);
        $row = ['id' => null];
        foreach ($resource['fields'] as $name => $field) {
            $row[$name] = $field['default'] ?? '';
        }
        if (isset($resource['filter'])) {
            $row[$resource['filter']['column']] = (int) ($_GET['filter'] ?? 0);
        }
        return $this->form($resource, $row);
    }

    public function edit(string $key, int $id): string
    {
        $resource = $this->resource($key);
        return $this->form($resource, $this->find($resource, $id));
    }

    private function form(array $resource, array $row, array $errors = []): string
    {
        if ($errors) {
            http_response_code(422);
        }
        foreach ($resource['fields'] as $name => $field) {
            if ($field['type'] === 'gallery') {
                $row[$name] = $row['id'] ? DB::all("SELECT * FROM `{$field['table']}` WHERE `{$field['parent']}` = ? ORDER BY sort_order, id", [$row['id']]) : [];
            }
        }
        return view('admin/list-form', [
            'title' => ($row['id'] ? 'Sửa ' : 'Thêm ') . $resource['one'],
            'resource' => $resource, 'row' => $row, 'errors' => $errors,
            'editor' => in_array('html', array_column($resource['fields'], 'type'), true),
        ], 'admin/layout');
    }

    public function store(string $key): string
    {
        $resource = $this->resource($key);
        [$data, $errors] = $this->validate($resource, []);
        if ($errors) {
            return $this->form($resource, $data + ['id' => null], $errors);
        }
        if (!empty($resource['sortable'])) {
            $data['sort_order'] = 10 + (int) DB::value("SELECT MAX(sort_order) FROM `{$resource['table']}`");
        }
        $id = DB::insert($resource['table'], $data);
        $this->saveGalleries($resource, $id);
        return $this->done($resource, 'Thêm', $data);
    }

    public function update(string $key, int $id): string
    {
        $resource = $this->resource($key);
        $row = $this->find($resource, $id);
        [$data, $errors] = $this->validate($resource, $row);
        if ($errors) {
            return $this->form($resource, $data + $row, $errors);
        }
        DB::update($resource['table'], $id, $data);
        $this->saveGalleries($resource, $id);
        return $this->done($resource, 'Sửa', $data + $row);
    }

    public function delete(string $key, int $id): never
    {
        $resource = $this->resource($key);
        $row = $this->find($resource, $id);
        DB::delete($resource['table'], $id);
        $this->done($resource, 'Xóa', $row);
    }

    /** Captions, order and removals of existing photos, then any newly chosen files. */
    private function saveGalleries(array $resource, int $id): void
    {
        foreach ($resource['fields'] as $name => $field) {
            if ($field['type'] !== 'gallery') {
                continue;
            }
            ['table' => $table, 'parent' => $parent] = $field;
            $posted = (array) ($_POST[$name] ?? []);
            foreach (DB::all("SELECT id FROM `$table` WHERE `$parent` = ?", [$id]) as ['id' => $photoId]) {
                $photo = $posted[$photoId] ?? null;
                if (!is_array($photo)) {
                    continue;
                }
                if (isset($photo['delete'])) {
                    DB::delete($table, (int) $photoId);
                } else {
                    DB::update($table, (int) $photoId, [
                        'caption' => mb_substr(trim((string) ($photo['caption'] ?? '')), 0, 255),
                        'sort_order' => (int) ($photo['sort_order'] ?? 0),
                    ]);
                }
            }
            $order = (int) DB::value("SELECT MAX(sort_order) FROM `$table` WHERE `$parent` = ?", [$id]);
            foreach (Upload::each("{$name}_new") as $file) {
                try {
                    $path = Upload::store($file);
                    Upload::thumb($path);
                    DB::insert($table, [$parent => $id, 'path' => $path, 'sort_order' => $order += 1]);
                } catch (RuntimeException $error) {
                    flash("{$file['name']}: {$error->getMessage()}", 'error');
                }
            }
        }
    }

    private function done(array $resource, string $verb, array $row): never
    {
        $name = $row['name'] ?? $row['label'] ?? '';
        Activity::log("$verb {$resource['one']} $name");
        flash(['Thêm' => 'Đã thêm', 'Sửa' => 'Đã lưu', 'Xóa' => 'Đã xóa'][$verb] . " $name.");
        $filter = isset($resource['filter']) ? '?filter=' . $row[$resource['filter']['column']] : '';
        redirect("/admin/list/{$resource['key']}$filter");
    }

    public function sort(string $key): string
    {
        $resource = $this->resource($key);
        if (empty($resource['sortable'])) {
            throw new HttpError(404);
        }
        self::saveOrder($resource['table']);
        return '{"ok":true}';
    }

    /** The browser sends every id on screen in its new order. */
    public static function saveOrder(string $table): void
    {
        header('Content-Type: application/json');
        $ids = array_filter(array_map('intval', explode(',', input('ids'))));
        foreach (array_values($ids) as $i => $id) {
            DB::run("UPDATE `$table` SET sort_order = ? WHERE id = ?", [($i + 1) * 10, $id]);
        }
    }

    /** @return array{0: array, 1: array<string, string>} */
    private function validate(array $resource, array $row): array
    {
        $data = $errors = [];
        foreach ($resource['fields'] as $name => $field) {
            if ($field['type'] === 'gallery') {
                continue;
            }
            $value = input($name);
            switch ($field['type']) {
                case 'bool':
                    $value = isset($_POST[$name]) ? 1 : 0;
                    break;
                case 'html':
                    $value = Html::store($value);
                    break;
                case 'select':
                    if (!isset($field['options'][$value])) {
                        $errors[$name] = 'Hãy chọn một mục trong danh sách.';
                        $value = array_key_first($field['options']);
                    }
                    break;
                case 'date':
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                    if ($value !== '' && (!$date || $date->format('Y-m-d') !== $value)) {
                        $errors[$name] = 'Ngày không hợp lệ.';
                    }
                    $value = $value === '' ? null : $value;
                    break;
                case 'image':
                case 'file':
                    $value = $row[$name] ?? '';
                    try {
                        if (!empty($_FILES[$name]['name'])) {
                            $value = Upload::store($_FILES[$name], $field['type'] === 'image');
                        } elseif (isset($_POST["{$name}_remove"])) {
                            $value = '';
                        }
                    } catch (RuntimeException $error) {
                        $errors[$name] = $error->getMessage();
                    }
                    break;
                default:
                    $value = mb_substr($value, 0, $field['max'] ?? 255);
            }
            if (!empty($field['required']) && ($value === '' || $value === null)) {
                $errors[$name] ??= 'Mục này cần được điền.';
            }
            $data[$name] = $value;
        }
        if (isset($data['date_start'], $data['date_end']) && $data['date_end'] < $data['date_start']) {
            $errors['date_end'] ??= 'Ngày kết thúc phải sau ngày bắt đầu.';
        }
        return [$data, $errors];
    }
}
