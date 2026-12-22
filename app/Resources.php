<?php

namespace App;

/** Lists that share one admin screen: what to show, what to edit, who may do it. */
final class Resources
{
    public static function all(): array
    {
        $visible = ['label' => 'Hiện trên website', 'type' => 'bool', 'default' => 1];
        return [
            'speakers' => [
                'table' => 'speakers', 'permission' => 'speakers', 'title' => 'Diễn giả', 'one' => 'diễn giả',
                'intro' => 'Diễn giả có đánh dấu “Hiện trong banner” xuất hiện ở banner trang chủ theo đúng thứ tự dưới đây. Kéo hàng để đổi thứ tự.',
                'sortable' => true, 'view' => '/keynote-speakers',
                'columns' => ['photo' => 'Ảnh', 'name' => 'Họ tên', 'affiliation' => 'Đơn vị', 'in_banner' => 'Banner', 'is_visible' => 'Hiện'],
                'fields' => [
                    'name' => ['label' => 'Họ tên', 'type' => 'text', 'required' => true, 'max' => 150],
                    'position' => ['label' => 'Chức danh', 'type' => 'text', 'max' => 255],
                    'affiliation' => ['label' => 'Đơn vị công tác', 'type' => 'text', 'max' => 255],
                    'highlight' => ['label' => 'Danh hiệu nổi bật', 'type' => 'text', 'max' => 150, 'help' => 'Ví dụ: 2019 Nobel Prize in Economic Sciences. Hiện nổi bật trên banner.'],
                    'photo' => ['label' => 'Ảnh chân dung', 'type' => 'image', 'help' => 'Nên dùng ảnh đứng hoặc vuông, cao từ 1000 px. Khi chưa có ảnh, banner hiện chữ cái đầu của tên.'],
                    'photo_focus' => ['label' => 'Vị trí khuôn mặt trong ảnh', 'type' => 'select', 'options' => ['center' => 'Ở giữa', 'left' => 'Lệch trái', 'right' => 'Lệch phải', 'top' => 'Phía trên']],
                    'bio' => ['label' => 'Tiểu sử', 'type' => 'html'],
                    'in_banner' => ['label' => 'Hiện trong banner trang chủ', 'type' => 'bool', 'default' => 1],
                    'is_visible' => $visible,
                ],
            ],
            'dates' => [
                'table' => 'important_dates', 'permission' => 'schedule', 'title' => 'Mốc thời gian', 'one' => 'mốc thời gian',
                'intro' => 'Các mốc tự xếp theo ngày trên trang chủ. Mốc sắp tới gần nhất được làm nổi bật và đếm ngược.',
                'order' => 'date_start', 'view' => '/',
                'columns' => ['date_start' => 'Bắt đầu', 'date_end' => 'Kết thúc', 'label' => 'Nội dung', 'note' => 'Ghi chú', 'is_visible' => 'Hiện'],
                'fields' => [
                    'label' => ['label' => 'Nội dung', 'type' => 'text', 'required' => true, 'max' => 200],
                    'note' => ['label' => 'Ghi chú', 'type' => 'text', 'max' => 200, 'help' => 'Ví dụ: USD 175'],
                    'date_start' => ['label' => 'Ngày bắt đầu', 'type' => 'date', 'required' => true],
                    'date_end' => ['label' => 'Ngày kết thúc', 'type' => 'date', 'help' => 'Để trống nếu chỉ diễn ra trong một ngày.'],
                    'is_visible' => $visible,
                ],
            ],
            'editions' => [
                'table' => 'editions', 'permission' => 'schedule', 'title' => 'Các kỳ trước', 'one' => 'kỳ hội thảo',
                'intro' => 'Mỗi kỳ có một trang riêng với bảng thống kê, program và ảnh. Trang Previous conferences và bảng ở trang chủ dẫn tới các trang này. Xếp từ kỳ cũ đến kỳ mới; trang Previous conferences tự hiện kỳ mới nhất trước.',
                'sortable' => true, 'view' => '/previous-conferences',
                'columns' => ['name' => 'Kỳ', 'submissions' => 'Bài gửi', 'countries' => 'Quốc gia', 'accepted' => 'Bài nhận', 'is_visible' => 'Hiện'],
                'fields' => [
                    'name' => ['label' => 'Tên kỳ', 'type' => 'text', 'required' => true, 'max' => 100],
                    'dates' => ['label' => 'Thời gian', 'type' => 'text', 'max' => 100, 'help' => 'Ví dụ: 3–4 August 2026. Có thể để trống.'],
                    'location' => ['label' => 'Địa điểm', 'type' => 'text', 'max' => 150],
                    'submissions' => ['label' => 'Số bài gửi', 'type' => 'text', 'max' => 20],
                    'countries' => ['label' => 'Số quốc gia và vùng lãnh thổ', 'type' => 'text', 'max' => 20],
                    'accepted' => ['label' => 'Số bài được nhận', 'type' => 'text', 'max' => 20],
                    'program' => ['label' => 'Program', 'type' => 'html'],
                    'program_file' => ['label' => 'Tệp program (PDF)', 'type' => 'file', 'help' => 'Hiện thành liên kết tải về. Có thể dùng thay cho hoặc cùng với phần nội dung ở trên.'],
                    'photos' => ['label' => 'Hình ảnh nổi bật', 'type' => 'gallery', 'help' => 'Ảnh có thứ tự nhỏ nhất dùng làm ảnh đại diện của kỳ này.', 'table' => 'edition_photos', 'parent' => 'edition_id'],
                    'is_visible' => $visible,
                ],
            ],
            'committee-groups' => [
                'table' => 'committee_groups', 'permission' => 'committee', 'title' => 'Các ban', 'one' => 'ban',
                'intro' => 'Các nhóm hiện trên trang Committee. Xóa một ban sẽ xóa cả thành viên của ban đó.',
                'sortable' => true, 'view' => '/committee',
                'columns' => ['name' => 'Tên ban', 'is_visible' => 'Hiện'],
                'fields' => [
                    'name' => ['label' => 'Tên ban', 'type' => 'text', 'required' => true, 'max' => 150],
                    'is_visible' => $visible,
                ],
            ],
            'committee' => [
                'table' => 'committee_members', 'permission' => 'committee', 'title' => 'Thành viên ban tổ chức', 'one' => 'thành viên',
                'sortable' => true, 'view' => '/committee',
                'filter' => ['column' => 'group_id', 'source' => 'committee_groups'],
                'columns' => ['name' => 'Họ tên', 'role' => 'Vai trò', 'affiliation' => 'Đơn vị', 'is_visible' => 'Hiện'],
                'fields' => [
                    'group_id' => ['label' => 'Ban', 'type' => 'select', 'source' => 'committee_groups', 'required' => true],
                    'name' => ['label' => 'Họ tên', 'type' => 'text', 'required' => true, 'max' => 150],
                    'role' => ['label' => 'Vai trò', 'type' => 'text', 'max' => 150, 'help' => 'Để trống nếu không cần hiện.'],
                    'affiliation' => ['label' => 'Đơn vị công tác', 'type' => 'text', 'max' => 300],
                    'is_visible' => $visible,
                ],
            ],
        ];
    }
}
