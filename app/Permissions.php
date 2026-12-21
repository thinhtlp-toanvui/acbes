<?php

namespace App;

final class Permissions
{
    /** @return array<string, array{0: string, 1: string}> */
    public static function all(): array
    {
        return [
            'pages.edit' => ['Sửa nội dung trang', 'Sửa tiêu đề và nội dung các trang hiện có, khôi phục bản cũ.'],
            'pages.manage' => ['Thêm, xóa trang và menu', 'Tạo trang mới, xóa trang, đổi địa chỉ, ẩn hiện và sắp xếp menu.'],
            'speakers' => ['Diễn giả và banner', 'Quản lý keynote speaker và banner trang chủ.'],
            'schedule' => ['Mốc thời gian và các kỳ trước', 'Quản lý các mốc quan trọng và bảng thống kê.'],
            'committee' => ['Ban tổ chức', 'Quản lý các ban và thành viên.'],
            'media' => ['Thư viện tệp', 'Tải lên và xóa hình ảnh, tệp PDF.'],
            'messages' => ['Thư liên hệ', 'Đọc, trả lời và xóa thư liên hệ.'],
            'settings' => ['Cài đặt website', 'Tên hội thảo, chữ trên banner, logo, liên kết.'],
            'mail' => ['Email SMTP', 'Cấu hình SMTP, mẫu email và nhật ký gửi.'],
            'users' => ['Người dùng', 'Thêm, sửa, khóa tài khoản có quyền không vượt quá quyền của mình.'],
            'activity' => ['Nhật ký hoạt động', 'Xem ai đã thay đổi gì.'],
        ];
    }
}
