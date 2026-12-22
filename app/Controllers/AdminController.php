<?php

namespace App\Controllers;

use App\Activity;
use App\Auth;
use App\DB;
use App\HttpError;
use App\Mailer;
use App\Settings;
use App\Upload;
use RuntimeException;

final class AdminController
{
    /** name => [label, type, help] */
    private const SETTINGS = [
        'Banner trang chủ' => [
            'site_name' => ['Tên ngắn của hội thảo', 'text', ''],
            'conference_title' => ['Tên đầy đủ', 'text', ''],
            'hero_dates' => ['Ngày diễn ra', 'text', ''],
            'hero_location' => ['Địa điểm', 'text', ''],
            'hero_cta_label' => ['Chữ trên nút nộp bài', 'text', ''],
            'hero_cta_note' => ['Dòng chú thích dưới nút', 'text', ''],
            'hero_speaker_title' => ['Tiêu đề phần diễn giả', 'text', ''],
            'hero_speaker_note' => ['Chú thích phần diễn giả', 'text', 'Để trống khi danh sách diễn giả đã đầy đủ.'],
        ],
        'Các mục khác trên trang chủ' => [
            'home_dates_title' => ['Tiêu đề phần mốc thời gian', 'text', ''],
            'home_about_title' => ['Tiêu đề phần giới thiệu', 'text', 'Nội dung giới thiệu sửa trong mục Trang, chọn Home.'],
            'home_editions_title' => ['Tiêu đề phần các kỳ trước', 'text', ''],
        ],
        'Liên kết và liên hệ' => [
            'submission_url' => ['Cổng nộp bài', 'url', 'Dùng cho mọi nút nộp bài ở đầu trang, banner và chân trang.'],
            'contact_email' => ['Email liên hệ', 'email', ''],
            'journal_url' => ['Trang tạp chí JABES', 'url', ''],
            'facebook_url' => ['Facebook', 'url', ''],
            'linkedin_url' => ['LinkedIn', 'url', ''],
        ],
        'Nhận diện' => [
            'logo_main' => ['Logo hội thảo', 'image', ''],
            'logo_partner_1' => ['Logo đơn vị tổ chức 1', 'image', ''],
            'logo_partner_2' => ['Logo đơn vị tổ chức 2', 'image', ''],
            'footer_text' => ['Chữ ở chân trang', 'textarea', ''],
            'meta_description' => ['Mô tả cho Google và mạng xã hội', 'textarea', 'Khoảng 150 ký tự.'],
        ],
        'Thống kê truy cập' => [
            'ga_measurement_id' => ['Mã đo lường Google Analytics', 'measurement', 'Dạng G-XXXXXXXXXX. Trong Google Analytics, mở Quản trị, Luồng dữ liệu rồi chọn website để xem mã. Để trống để tắt. Chỉ đếm lượt xem trên địa chỉ https, không đếm trang quản trị.'],
        ],
    ];

    public function dashboard(): string
    {
        return view('admin/dashboard', [
            'title' => 'Tổng quan',
            'unread' => can('messages') ? (int) DB::value('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0') : null,
            'next' => DB::one('SELECT * FROM important_dates WHERE is_visible = 1 AND COALESCE(date_end, date_start) >= ? ORDER BY date_start LIMIT 1', [date('Y-m-d')]),
            'noPhoto' => can('speakers') ? array_column(DB::all("SELECT name FROM speakers WHERE photo = '' AND is_visible = 1 ORDER BY sort_order"), 'name') : [],
            'mail' => Mailer::enabled(),
            'pages' => can('pages.edit') ? DB::all('SELECT p.id, p.title, p.updated_at, u.name AS editor FROM pages p LEFT JOIN users u ON u.id = p.updated_by ORDER BY p.updated_at DESC, p.sort_order LIMIT 6') : [],
        ], 'admin/layout');
    }

    public function settings(array $values = [], array $errors = []): string
    {
        return view('admin/settings', ['title' => 'Cài đặt website', 'groups' => self::SETTINGS, 'values' => $values, 'errors' => $errors], 'admin/layout');
    }

    public function saveSettings(): string
    {
        $values = $errors = [];
        foreach (self::SETTINGS as $fields) {
            foreach ($fields as $name => [$label, $type]) {
                $value = input($name);
                if ($type === 'image') {
                    $value = setting($name);
                    try {
                        if (!empty($_FILES[$name]['name'])) {
                            $value = Upload::store($_FILES[$name]);
                        } elseif (isset($_POST["{$name}_remove"])) {
                            $value = '';
                        }
                    } catch (RuntimeException $error) {
                        $errors[$name] = $error->getMessage();
                    }
                } elseif ($type === 'url' && $value !== '' && !preg_match('~^https?://\S+$~', $value)) {
                    $errors[$name] = 'Địa chỉ cần bắt đầu bằng https://.';
                } elseif ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$name] = 'Hãy nhập địa chỉ email hợp lệ.';
                } elseif ($type === 'measurement' && $value !== '') {
                    $value = strtoupper($value);
                    if (!preg_match('/^G-[A-Z0-9]{4,20}$/D', $value)) {
                        $errors[$name] = 'Mã đo lường bắt đầu bằng G-, ví dụ G-AB12CD34EF.';
                    }
                }
                $values[$name] = $value;
            }
        }
        if ($errors) {
            http_response_code(422);
            return $this->settings($values, $errors);
        }
        Settings::save($values);
        Activity::log('Lưu cài đặt website');
        flash('Đã lưu cài đặt.');
        redirect('/admin/settings');
    }

    public function media(): string
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * 48;
        return view('admin/media', [
            'title' => 'Thư viện tệp',
            'files' => DB::all("SELECT m.*, u.name AS uploader FROM media m LEFT JOIN users u ON u.id = m.uploaded_by ORDER BY m.id DESC LIMIT 48 OFFSET $offset"),
            'page' => $page,
            'total' => (int) DB::value('SELECT COUNT(*) FROM media'),
        ], 'admin/layout');
    }

    public function uploadMedia(): never
    {
        try {
            $path = Upload::store($_FILES['file'] ?? [], false);
            Activity::log("Tải lên $path");
            flash('Đã tải tệp lên.');
        } catch (RuntimeException $error) {
            flash($error->getMessage(), 'error');
        }
        redirect('/admin/media');
    }

    public function deleteMedia(int $id): never
    {
        $file = DB::one('SELECT * FROM media WHERE id = ?', [$id]) ?? throw new HttpError(404);
        $like = '%' . addcslashes($file['path'], '%_\\') . '%';
        $used = DB::value(
            'SELECT (SELECT COUNT(*) FROM pages WHERE body LIKE ?) + (SELECT COUNT(*) FROM speakers WHERE photo = ? OR bio LIKE ?) + (SELECT COUNT(*) FROM settings WHERE value = ?)
            + (SELECT COUNT(*) FROM editions WHERE program_file = ? OR program LIKE ?) + (SELECT COUNT(*) FROM edition_photos WHERE path = ?)',
            [$like, $file['path'], $like, $file['path'], $file['path'], $like, $file['path']]
        );
        if ($used) {
            flash('Tệp này đang được dùng trên website nên chưa thể xóa. Hãy gỡ tệp khỏi trang trước.', 'error');
        } else {
            Upload::delete($file['path']);
            DB::delete('media', $id);
            Activity::log("Xóa tệp {$file['path']}");
            flash('Đã xóa tệp.');
        }
        redirect('/admin/media');
    }

    /** Images pasted or picked inside the rich-text editor. */
    public function editorUpload(): string
    {
        if (!can('media') && !can('pages.edit') && !can('speakers') && !can('schedule')) {
            throw new HttpError(403);
        }
        header('Content-Type: application/json');
        try {
            return json_encode(['location' => url(Upload::store($_FILES['file'] ?? []))]);
        } catch (RuntimeException $error) {
            http_response_code(422);
            return json_encode(['error' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    public function activity(): string
    {
        return view('admin/activity', [
            'title' => 'Nhật ký hoạt động',
            'rows' => DB::all('SELECT * FROM activity_log ORDER BY id DESC LIMIT 200'),
        ], 'admin/layout');
    }
}
