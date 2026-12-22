<?php

/**
 * Chuyển nội dung website giữa hai máy. Chỉ chạy được từ dòng lệnh.
 *
 *   php hosting/content.php export noi-dung.json
 *   php hosting/content.php import noi-dung.json
 *
 * Gồm: trang, diễn giả, mốc thời gian, các kỳ trước, ban tổ chức, danh sách tệp và cài đặt chung.
 * Không gồm: tài khoản, vai trò, cấu hình và mẫu email, mã Google Analytics, thư liên hệ, nhật ký.
 * Lệnh import THAY toàn bộ các phần trên; nội dung cũ được ghi ra storage/ để nhập lại nếu cần.
 * Tệp ảnh và PDF trong public/uploads phải chép sang trước khi import.
 */

declare(strict_types=1);

use App\DB;

PHP_SAPI === 'cli' || exit;

define('ROOT_DIR', dirname(__DIR__));
define('PUBLIC_DIR', ROOT_DIR . '/public');
define('APP_DIR', ROOT_DIR . '/app');
require ROOT_DIR . '/vendor/autoload.php';

const TABLES = [
    'pages', 'page_revisions', 'speakers', 'important_dates', 'editions', 'edition_photos',
    'committee_groups', 'committee_members', 'media',
];
// Accounts differ between the two machines, so links to them are dropped.
const USER_COLUMNS = ['updated_by', 'user_id', 'uploaded_by'];
const SETTINGS = "name NOT LIKE 'smtp\\_%' AND name NOT LIKE 'mail\\_%' AND name NOT IN ('schema_version', 'ga_measurement_id')";

function fail(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function schemaVersion(): string
{
    return (string) DB::value("SELECT value FROM settings WHERE name = 'schema_version'");
}

function export(string $file): array
{
    $content = ['schema_version' => schemaVersion(), 'settings' => DB::all('SELECT * FROM settings WHERE ' . SETTINGS), 'tables' => []];
    foreach (TABLES as $table) {
        $content['tables'][$table] = array_map(
            static fn(array $row) => array_replace($row, array_fill_keys(array_intersect(USER_COLUMNS, array_keys($row)), null)),
            DB::all("SELECT * FROM `$table` ORDER BY id")
        );
    }
    $json = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    file_put_contents($file, $json) === strlen($json) || fail("Không ghi được $file");
    return $content;
}

function counts(array $content): string
{
    $parts = array_map(static fn($table, $rows) => "$table " . count($rows), array_keys($content['tables']), $content['tables']);
    return implode(', ', [...$parts, 'settings ' . count($content['settings'])]);
}

[, $command, $file] = $argv + ['', '', ''];
if (!in_array($command, ['export', 'import'], true) || $file === '') {
    fail('Cách dùng: php hosting/content.php export|import <tệp.json>');
}

if ($command === 'export') {
    echo 'Đã xuất: ', counts(export($file)), "\n";
    exit;
}

$json = @file_get_contents($file);
$content = $json === false ? null : json_decode($json, true);
if (!isset($content['schema_version'], $content['settings'], $content['tables']) || array_keys($content['tables']) !== TABLES) {
    fail('Tệp nội dung không hợp lệ.');
}
if ($content['schema_version'] !== schemaVersion()) {
    fail('Hai website khác phiên bản cơ sở dữ liệu. Hãy cập nhật cả hai lên cùng phiên bản rồi thử lại.');
}
// JSON writes / plainly here, so upload paths inside page text are found too.
preg_match_all('~uploads/\d{4}/\d{2}/[A-Za-z0-9._-]+~', $json, $matches);
$missing = array_filter(array_unique($matches[0]), static fn($path) => !is_file(PUBLIC_DIR . "/$path"));
if ($missing) {
    fail("Chưa thay đổi gì. Thiếu tệp trong public/:\n  " . implode("\n  ", $missing));
}

$backup = ROOT_DIR . '/storage/content-' . date('Ymd-His') . '.json';
export($backup);

$pdo = DB::pdo();
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
$pdo->beginTransaction();
try {
    foreach ($content['tables'] as $table => $rows) {
        $pdo->exec("DELETE FROM `$table`");
        $columns = array_flip(array_column(DB::all("SHOW COLUMNS FROM `$table`"), 'Field'));
        foreach ($rows as $row) {
            if (array_diff_key($row, $columns)) {
                throw new RuntimeException("Bảng $table có cột lạ.");
            }
            DB::insert($table, $row);
        }
    }
    foreach ($content['settings'] as $row) {
        DB::run('REPLACE INTO settings (name, value) VALUES (?, ?)', [$row['name'], $row['value']]);
    }
    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    fail('Chưa thay đổi gì: ' . $error->getMessage());
}
echo 'Đã nhập: ', counts($content), "\nNội dung trước đó: $backup\n";
