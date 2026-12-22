#!/bin/sh
# Chạy PHP-FPM cho website bằng chính tài khoản của site, dùng khi site trên CloudPanel
# là loại Reverse Proxy nên không có sẵn PHP. Vhost tương ứng nằm ở nginx-vhost.conf.
#
# Cron gọi tệp này mỗi phút. Nếu PHP đang chạy thì không làm gì, nếu đã tắt thì bật lại:
#   * * * * * sh $HOME/htdocs/acbes.ueh.edu.vn/hosting/start-php.sh
# Dừng hẳn: xoá dòng cron rồi chạy  kill $(cat ~/acbes-php/php-fpm.pid)
set -eu
umask 077
bin=${PHP_FPM:-/usr/sbin/php-fpm8.4}
dir="$HOME/acbes-php"
mkdir -p "$dir/sessions"
exec 9> "$dir/lock"
flock -n 9 || exit 0

pid=$(cat "$dir/php-fpm.pid" 2>/dev/null || true)
if [ -n "$pid" ] && grep -q "$dir/php-fpm.conf" "/proc/$pid/cmdline" 2>/dev/null && [ -S "$dir/php.sock" ]; then
  exit 0
fi

# Socket chỉ tài khoản này và root mở được, nên website khác trên cùng máy chủ không gọi vào được.
cat > "$dir/php-fpm.conf" <<CONF
[global]
pid = $dir/php-fpm.pid
error_log = $dir/php-fpm.log
log_level = warning
daemonize = yes

[acbes]
listen = $dir/php.sock
listen.mode = 0600
pm = ondemand
pm.max_children = 10
pm.process_idle_timeout = 60s
pm.max_requests = 500
php_admin_value[upload_max_filesize] = 12M
php_admin_value[post_max_size] = 100M
php_admin_value[max_file_uploads] = 50
php_admin_value[memory_limit] = 256M
php_admin_value[session.save_path] = $dir/sessions
php_admin_value[session.gc_probability] = 1
CONF
rm -f "$dir/php.sock"
# Ảnh tải lên phải đọc được bởi máy chủ web.
umask 022
exec "$bin" --fpm-config "$dir/php-fpm.conf" 9>&-
