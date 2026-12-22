<?php

namespace App;

use PDOException;
use RuntimeException;
use Throwable;

/** Runs only while config/config.php does not exist. */
final class Installer
{
    public function handle(): void
    {
        $form = [
            'base_url' => self::guessUrl(), 'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => '',
            'admin_name' => '', 'admin_email' => '',
        ];
        $error = null;
        $manual = null;
        $checks = self::checks();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($form as $key => $_) {
                $form[$key] = input($key);
            }
            try {
                if (in_array(false, $checks, true)) {
                    throw new RuntimeException('Máy chủ chưa đủ điều kiện. Hãy xử lý các mục chưa đạt ở trên.');
                }
                $manual = self::install($form, (string) ($_POST['db_pass'] ?? ''), (string) ($_POST['admin_pass'] ?? ''));
                if ($manual === null) {
                    redirect('/admin/login');
                }
            } catch (PDOException $exception) {
                $error = 'Lỗi MySQL: ' . $exception->getMessage();
            } catch (Throwable $exception) {
                $error = $exception->getMessage();
            }
        }
        echo view('install/form', compact('form', 'error', 'checks', 'manual'));
    }

    private static function guessUrl(): string
    {
        $host = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        return (Kernel::isHttps() ? 'https' : 'http') . '://' . $host . base_path();
    }

    /** @return array<string, bool> */
    private static function checks(): array
    {
        $checks = ['PHP 8.1 trở lên (đang dùng ' . PHP_VERSION . ')' => PHP_VERSION_ID >= 80100];
        foreach (['pdo_mysql', 'mbstring', 'openssl', 'gd', 'fileinfo', 'dom'] as $extension) {
            $checks["Phần mở rộng $extension"] = extension_loaded($extension);
        }
        foreach (['public/uploads', 'storage/cache', 'storage/logs'] as $folder) {
            $checks["Ghi được vào thư mục $folder"] = is_writable(ROOT_DIR . "/$folder");
        }
        return $checks;
    }

    /** Returns null when done, or the config text when config/ is not writable. */
    public static function install(array $form, string $dbPass, string $adminPass): ?string
    {
        if (!preg_match('~^https?://[^\s/]+~', $form['base_url'])) {
            throw new RuntimeException('Địa chỉ website cần bắt đầu bằng http:// hoặc https://.');
        }
        if ($form['admin_name'] === '' || !filter_var($form['admin_email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Hãy nhập họ tên và địa chỉ email hợp lệ cho quản trị viên.');
        }
        if ($problem = Auth::passwordProblem($adminPass)) {
            throw new RuntimeException($problem);
        }
        $config = [
            'base_url' => rtrim($form['base_url'], '/'),
            'app_key' => base64_encode(random_bytes(32)),
            'debug' => false,
            'timezone' => 'Asia/Ho_Chi_Minh',
            'db' => [
                'host' => $form['db_host'], 'port' => (int) $form['db_port'], 'name' => $form['db_name'],
                'user' => $form['db_user'], 'pass' => $dbPass,
            ],
        ];
        $pdo = DB::connect($config['db']);
        if ($pdo->query('SHOW TABLES')->fetch()) {
            throw new RuntimeException('Cơ sở dữ liệu này đã có bảng. Hãy dùng một cơ sở dữ liệu trống để không ghi đè dữ liệu cũ.');
        }
        Config::set($config);
        try {
            foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(ROOT_DIR . '/database/schema.sql')))) as $statement) {
                $pdo->exec($statement);
            }
            $pdo->beginTransaction();
            require ROOT_DIR . '/database/seed/seed.php';
            DB::insert('users', [
                'role_id' => (int) DB::value('SELECT id FROM roles WHERE is_super = 1'),
                'name' => $form['admin_name'],
                'email' => mb_strtolower($form['admin_email']),
                'password_hash' => password_hash($adminPass, PASSWORD_DEFAULT),
            ]);
            $pdo->commit();
            Migrator::run();
        } catch (Throwable $exception) {
            // The database was empty when we started, so everything in it is ours.
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN) as $table) {
                $pdo->exec("DROP TABLE `$table`");
            }
            throw $exception;
        }
        $php = "<?php\nreturn " . var_export($config, true) . ";\n";
        if (@file_put_contents(Config::file(), $php, LOCK_EX) === false) {
            return $php;
        }
        @chmod(Config::file(), 0640);
        return null;
    }
}
