<?php
// Trình cài đặt tự tạo config.php. Chỉ sao chép tệp này nếu bạn muốn cấu hình bằng tay.
return [
    'base_url' => 'https://acbes.ueh.edu.vn',      // địa chỉ công khai, không có dấu / ở cuối
    'app_key'  => '',                              // php -r "echo base64_encode(random_bytes(32));"
    'debug'    => false,
    'timezone' => 'Asia/Ho_Chi_Minh',
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'acbes',
        'user' => 'acbes',
        'pass' => '',
    ],
];
