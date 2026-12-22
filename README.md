# Website ACBES 2027

Website của The 9th Asia Conference on Business and Economic Studies, viết bằng PHP và MySQL. Không cần framework, không cần build. Thư viện đã nằm sẵn trong `vendor/`, nên không phải chạy Composer.

## Yêu cầu

- PHP 8.1 trở lên, có `pdo_mysql`, `mbstring`, `openssl`, `gd`, `fileinfo`, `dom`
- MySQL 5.7 trở lên hoặc MariaDB (đã kiểm thử trên MySQL 8.0 và MariaDB 10.11)
- Apache có `mod_rewrite`, hoặc Nginx

## Chạy trên máy cá nhân

```bash
git clone https://github.com/thinhtlp-toanvui/acbes.git
cd acbes
mysql -u root -p -e "CREATE DATABASE acbes CHARACTER SET utf8mb4"
php -d upload_max_filesize=12M -d post_max_size=100M -S localhost:8000 -t public public/router.php
```

Mở http://localhost:8000. Lần đầu, website hiện trang cài đặt: nhập thông tin MySQL và tạo tài khoản quản trị viên cao nhất. Trình cài đặt tạo bảng, nạp nội dung ban đầu và ghi `config/config.php`. Sau đó đăng nhập tại http://localhost:8000/admin.

### Trên Windows

1. Cài [XAMPP](https://www.apachefriends.org) bản PHP 8.2, giữ thư mục mặc định `C:\xampp`.
2. Tải mã nguồn về và giải nén.
3. Nhấp đúp `chay-thu-windows.bat`. Tệp này bật MySQL, tạo cơ sở dữ liệu `acbes` và mở trình duyệt.
4. Ở trang cài đặt, nhập tên cơ sở dữ liệu `acbes`, tên đăng nhập `root`, để trống mật khẩu MySQL.

## Đưa lên hosting

1. Tạo một cơ sở dữ liệu trống.
2. Tải toàn bộ mã nguồn lên. Nên trỏ document root vào `public/`. Nếu hosting không cho đổi, tải vào `public_html`; tệp `.htaccess` ở gốc sẽ tự chuyển hướng.
3. Cho phép ghi vào `public/uploads`, `storage/cache`, `storage/logs`, và `config` trong lúc cài.
4. Mở website ngay và hoàn tất cài đặt. Trước khi cài xong, bất kỳ ai mở địa chỉ này cũng thấy trang cài đặt.
5. Đăng nhập, vào **Email SMTP** để cấu hình và gửi thử.

Với Nginx, trỏ `root` vào `public/` và dùng:

```nginx
location / { try_files $uri /index.php$is_args$args; }
location ~* ^/uploads/.*\.(php|phtml|phar|html?|svg)$ { deny all; }
location = /index.php { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root/index.php; fastcgi_pass unix:/run/php/php-fpm.sock; }
```

### CloudPanel, khi site là loại Reverse Proxy

Site loại này không có sẵn PHP. Dùng hai tệp trong `hosting/`: `start-php.sh` chạy PHP-FPM bằng chính tài khoản của site và được cron gọi mỗi phút; `nginx-vhost.conf` là nội dung thay cho tab Vhost. Root Directory phải là thư mục `public`. Nếu tạo được site loại PHP thì không cần hai tệp này.

## Tự đồng bộ lên hosting

Mỗi lần nhánh mặc định trên GitHub có thay đổi, `.github/workflows/deploy.yml` kiểm tra cú pháp PHP rồi tải các tệp đã đổi lên hosting qua SSH. Lần đầu tải toàn bộ, các lần sau chỉ tải phần khác biệt.

Thiết lập một lần:

1. Tạo khóa SSH riêng cho việc này. Trên Windows, mở PowerShell và thay `USER`, `HOST`, `22` bằng tên đăng nhập, máy chủ và cổng SSH của hosting. Khi được hỏi passphrase, nhấn Enter hai lần để trống.

   ```powershell
   ssh-keygen -t ed25519 -C acbes-deploy -f "$HOME\.ssh\acbes_deploy"
   Get-Content "$HOME\.ssh\acbes_deploy.pub" | ssh -p 22 USER@HOST "mkdir -p ~/.ssh && chmod 700 ~/.ssh && tr -d '\r' >> ~/.ssh/authorized_keys && chmod 600 ~/.ssh/authorized_keys"
   ssh -p 22 -i "$HOME\.ssh\acbes_deploy" USER@HOST pwd
   ```

   Lệnh cuối phải in ra thư mục gốc của tài khoản mà không hỏi mật khẩu.

2. Trong **Settings → Secrets and variables → Actions** của kho mã trên GitHub, thẻ **Secrets**, tạo các mục:

   | Tên | Giá trị |
   | --- | --- |
   | `SSH_HOST` | Tên máy chủ hoặc IP |
   | `SSH_PORT` | Cổng SSH; bỏ qua nếu là 22 |
   | `SSH_USER` | Tên đăng nhập SSH |
   | `SSH_PATH` | Thư mục website, ví dụ `public_html` |
   | `SSH_PRIVATE_KEY` | Chép bằng `Get-Content -Raw "$HOME\.ssh\acbes_deploy" \| Set-Clipboard` rồi dán |
   | `SSH_KNOWN_HOSTS` | Chép bằng `ssh-keyscan -p 22 HOST \| Set-Clipboard` rồi dán |

3. Thẻ **Variables**, tạo `HOSTING_DEPLOY` với giá trị `on`.
4. Mở **Actions → Deploy → Run workflow**, giữ ô chạy thử. Nếu kết quả đúng thì chạy lại và bỏ ô này. Nếu thư mục đã có tệp trùng tên, quy trình dừng và liệt kê các tệp đó; chỉ chọn ô ghi đè khi các tệp đó không còn cần.
5. Nếu là website mới, mở địa chỉ ngay để hoàn tất cài đặt như mục trên.

Những thứ không được đồng bộ, nên cũng không bị ghi đè: ảnh và tệp tải lên qua trang quản trị, `config/config.php`, cơ sở dữ liệu. Vì vậy khi website đã chạy trên hosting, hãy sửa nội dung ở trang quản trị của hosting; nội dung sửa trên máy cá nhân không tự chuyển lên. Mã nguồn thì ngược lại: chỉ sửa ở máy cá nhân rồi đẩy lên GitHub, vì tệp sửa thẳng trên hosting sẽ bị ghi đè khi tệp đó thay đổi trên GitHub.

Địa chỉ ngắn của website cũ (`/share`, `/proceeding`, `/meeting`...) nằm trong `app/redirects.php`. Tệp cũ trong `wp-content/uploads` được chép thẳng vào `public/wp-content/` trên hosting, không nằm trong Git.

Muốn tạm dừng, đổi `HOSTING_DEPLOY` thành `off`.

## Google Analytics

Vào **Cài đặt website**, mục **Thống kê truy cập**, để đổi hoặc xóa mã đo lường (dạng `G-XXXXXXXXXX`). Mã chỉ chạy trên các trang công khai mở qua `https`, nên bản chạy thử trên máy cá nhân và trang quản trị không bị tính vào số liệu.

## Chuyển sang máy khác

Git chỉ giữ mã nguồn và nội dung ban đầu. Những gì đã sửa trong trang quản trị nằm ở ba nơi ngoài Git, cần chép riêng:

- Cơ sở dữ liệu: `mysqldump -u root -p acbes > acbes.sql`, rồi nhập vào máy mới
- Ảnh và tệp đã tải lên: `public/uploads/`
- `config/config.php`: chứa mật khẩu MySQL và khóa giải mã mật khẩu SMTP. Không đưa tệp này lên Git.

Chỉ muốn chuyển nội dung mà giữ tài khoản và cấu hình email ở máy đích: chép `public/uploads/` sang, rồi chạy `php hosting/content.php export noi-dung.json` ở máy nguồn và `php hosting/content.php import noi-dung.json` ở máy đích.

Nếu chưa sửa gì trong trang quản trị, chỉ cần clone rồi cài đặt lại.

## Cập nhật phiên bản

Chép mã nguồn mới đè lên (hoặc `git pull`). Lần mở website đầu tiên sau đó, `app/Migrator.php` tự nâng cấp cơ sở dữ liệu và giữ nguyên nội dung đã sửa. Nên sao lưu cơ sở dữ liệu trước.

## Phân quyền

| Vai trò có sẵn | Được làm |
| --- | --- |
| Quản trị viên cao nhất | Mọi thứ, kể cả sửa vai trò |
| Quản trị viên | Mọi thứ trừ cấu hình email và sửa vai trò |
| Biên tập viên | Nội dung website và thư viện tệp |
| Thư ký | Thư liên hệ, mốc thời gian, các kỳ trước |

Quản trị viên cao nhất có thể tạo vai trò mới và chọn từng quyền. Không ai cấp được quyền mà chính họ không có.

## Cấu trúc

| Thư mục | Nội dung |
| --- | --- |
| `public/` | Tệp công khai, `index.php` nhận mọi yêu cầu |
| `app/Kernel.php` | Danh sách địa chỉ và quyền cần có |
| `app/Controllers/` | Xử lý từng khu vực |
| `app/Resources.php` | Khai báo các danh sách quản trị (diễn giả, mốc thời gian, ban tổ chức) |
| `app/views/site/`, `app/views/admin/` | Giao diện website và quản trị |
| `database/` | Cấu trúc bảng và nội dung ban đầu |
| `storage/logs/php-error.log` | Lỗi khi website chạy |

Màu và phông chữ khai báo ở đầu `public/assets/css/content.css`.

## Thư viện

PHPMailer (LGPL 2.1), HTML Purifier (LGPL 2.1), TinyMCE (GPL 2 trở lên), phông Bricolage Grotesque và Be Vietnam Pro (OFL).
