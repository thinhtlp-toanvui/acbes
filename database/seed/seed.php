<?php
/** Nội dung ban đầu, lấy từ tài liệu ACBES_2027_Website_Full.docx. Được gọi bởi App\Installer. */

use App\DB;
use App\Permissions;

$page = static fn(string $slug): string => file_get_contents(__DIR__ . "/pages/$slug.html");

// ---------------------------------------------------------------- Cài đặt
$settings = [
    'site_name' => 'ACBES 2027',
    'conference_title' => 'The 9th Asia Conference on Business and Economic Studies',
    'hero_dates' => '2–3 August 2027',
    'hero_location' => 'Nha Trang, Vietnam',
    'hero_cta_label' => 'Submit your full paper',
    'hero_cta_note' => 'Full papers are due by 1 June 2027.',
    'hero_speaker_title' => 'Keynote speakers',
    'hero_speaker_note' => 'Additional keynote speakers to be confirmed',
    'home_dates_title' => 'Important dates and proposed fees',
    'home_about_title' => 'Two days of research on business and economics in Asia',
    'home_editions_title' => 'Previous conferences',
    'submission_url' => 'https://submit-acbes.ueh.edu.vn/',
    'contact_email' => 'acbes@ueh.edu.vn',
    'facebook_url' => 'https://www.facebook.com/jabes.ueh.edu.vn/',
    'linkedin_url' => 'https://www.linkedin.com/company/jabes-ueh/',
    'journal_url' => 'https://www.emerald.com/jabes',
    'footer_text' => 'Jointly organized by the Journal of Asian Business and Economic Studies (JABES) and the University of Economics Ho Chi Minh City (UEH), Vietnam.',
    'meta_description' => 'The 9th Asia Conference on Business and Economic Studies, 2–3 August 2027 in Nha Trang, Vietnam. Organized by JABES and UEH.',
    'logo_main' => 'assets/img/logo-acbes.png',
    'logo_partner_1' => 'assets/img/logo-ueh.png',
    'logo_partner_2' => 'assets/img/logo-jabes.png',
    'smtp_enabled' => '0',
    'smtp_host' => '',
    'smtp_port' => '587',
    'smtp_encryption' => 'tls',
    'smtp_user' => '',
    'smtp_pass' => '',
    'mail_from' => 'acbes@ueh.edu.vn',
    'mail_from_name' => 'ACBES 2027',
    'mail_notify' => 'acbes@ueh.edu.vn',
    'mail_autoreply' => '1',
];
foreach ($settings as $name => $value) {
    DB::insert('settings', compact('name', 'value'));
}

// ---------------------------------------------------------------- Vai trò
$content = ['pages.edit', 'pages.manage', 'speakers', 'schedule', 'committee', 'media'];
$roles = [
    ['Quản trị viên cao nhất', 'Toàn quyền, kể cả phân quyền và cấu hình email.', 1, []],
    ['Quản trị viên', 'Quản lý nội dung, người dùng, liên hệ và cài đặt.', 0, array_values(array_diff(array_keys(Permissions::all()), ['mail']))],
    ['Biên tập viên', 'Chỉnh sửa nội dung website.', 0, $content],
    ['Thư ký', 'Đọc và trả lời thư liên hệ, cập nhật mốc thời gian.', 0, ['messages', 'schedule']],
];
foreach ($roles as [$name, $description, $is_super, $permissions]) {
    $id = DB::insert('roles', compact('name', 'description', 'is_super'));
    foreach ($permissions as $permission) {
        DB::insert('role_permissions', ['role_id' => $id, 'permission' => $permission]);
    }
}

// ---------------------------------------------------------------- Trang
$pages = [
    ['home', 'Home', 'Home', '', 'home', 'home'],
    ['call-for-papers', 'Call for papers', '', 'Theoretical and empirical papers in business, economics and finance, with full papers due by 1 June 2027.', 'default', 'call-for-papers'],
    ['submission', 'Submission', '', 'Upload a full paper in English by 1 June 2027 and choose the track that fits it best.', 'default', 'submission'],
    ['registration', 'Registration', '', 'Fees, payment deadlines and attendance rules for authors and participants.', 'default', 'registration'],
    ['publication', 'Publication', '', 'What the conference publishes, and how to develop your paper for JABES and other journals.', 'default', 'publication'],
    ['keynote-speakers', 'Keynote speakers', '', '', 'speakers', null],
    ['program', 'Program', '', 'PhD Colloquium on 2 August, main conference on 3 August.', 'default', 'program'],
    ['venue', 'Venue and travel', 'Venue', 'Nha Trang, Vietnam, 2–3 August 2027.', 'default', 'venue'],
    ['committee', 'Committee', '', '', 'committee', null],
    ['contact', 'Contact', '', '', 'contact', 'contact'],
];
foreach ($pages as $i => [$slug, $title, $nav, $lead, $template, $file]) {
    DB::insert('pages', [
        'slug' => $slug, 'title' => $title, 'nav_label' => $nav, 'lead_text' => $lead,
        'body' => $file ? $page($file) : '', 'template' => $template,
        'is_system' => $template === 'default' ? 0 : 1, 'sort_order' => ($i + 1) * 10,
    ]);
}

// ---------------------------------------------------------------- Diễn giả
$speakers = [
    [
        'name' => 'Abhijit Banerjee', 'position' => 'Lemann Foundation Professor',
        'affiliation' => 'University of Zurich, Switzerland', 'highlight' => '2019 Nobel Prize in Economic Sciences',
        'photo' => 'assets/img/speaker-abhijit-banerjee.jpg', 'photo_focus' => 'center',
        'bio' => '<p><a href="https://www.povertyactionlab.org/person/banerjee?lang=en">Abhijit Banerjee</a> studies development economics, poverty and the institutions that shape household decisions. His research examines how access to credit, information and public services affects economic opportunity, and how evidence from individual programs can inform policy at a larger scale.</p><p>Duflo and Banerjee are <a href="https://www.econ.uzh.ch/en/news/insights_department/inaugural_lecture_esther_duflo_abhijit_banerjee.html">Lemann Foundation Professors at the University of Zurich</a> and co-founders of the Abdul Latif Jameel Poverty Action Lab (J-PAL). They shared the 2019 Nobel Prize in Economic Sciences with Michael Kremer for their experimental work on poverty reduction.</p>',
    ],
    [
        'name' => 'Esther Duflo', 'position' => 'Lemann Foundation Professor',
        'affiliation' => 'University of Zurich, Switzerland', 'highlight' => '2019 Nobel Prize in Economic Sciences',
        'photo' => 'assets/img/speaker-esther-duflo.jpg', 'photo_focus' => 'center',
        'bio' => '<p>Esther Duflo will attend ACBES together with her husband, Abhijit Banerjee, and is a keynote speaker alongside him. Her research on development economics and poverty alleviation, much of it carried out with Banerjee, uses field experiments to evaluate which policies help people living in poverty.</p>',
    ],
    [
        'name' => 'Robert Sparrow', 'position' => 'Associate Professor',
        'affiliation' => 'International Institute of Social Studies, Erasmus University Rotterdam, and Wageningen University & Research, the Netherlands', 'highlight' => '',
        'photo' => 'assets/img/speaker-robert-sparrow.jpg', 'photo_focus' => 'center',
        'bio' => '<p><a href="https://www.iss.nl/en/people/robert-sparrow">Robert Sparrow</a> is an associate professor whose research covers development economics, health, education and the evaluation of social policy. Much of his work focuses on Indonesia. He has studied how health insurance and changes in primary care affect the services households use and how environmental shocks affect health care demand.</p>',
    ],
    [
        'name' => 'Gang Li', 'position' => 'Professor of Tourism Economics, Associate Head of School (External Engagement), Director of the Centre for Competitiveness of the Visitor Economy',
        'affiliation' => 'Surrey Business School, University of Surrey, United Kingdom', 'highlight' => '',
        'photo' => 'assets/img/speaker-gang-li.jpg', 'photo_focus' => 'center',
        'bio' => '<p>Gang Li is a Professor of Tourism Economics, Associate Head (External Engagement) of <a href="https://www.surrey.ac.uk/business-school">Surrey Business School</a>, and Director of the <a href="https://www.surrey.ac.uk/school-hospitality-tourism-management/research/centre-competitiveness-visitor-economy">Centre for Competitiveness of the Visitor Economy</a>.</p><p>Gang received his BA (first-class) in Economics with a major in Investment and Accounting, and an MSc (distinction) in Econometrics and Statistics in China before joining the University of Surrey in 2000 to undertake doctoral research in tourism forecasting. In September 2003 Gang began his academic career as a lecturer at Surrey.</p><p>Gang’s research focuses on tourism demand analysis and forecasting, the economic impact and competitiveness of the visitor economy, and the application of advanced quantitative methods to understand tourist behaviour and support evidence-based policy and management.</p><p>Gang has collaborated with a range of international and national organisations, including World Travel &amp; Tourism Council (WTTC), World Bank, Pacific Asia Travel Association (PATA), VisitBritain and China National Tourism Administration, leading and contributing to research projects on tourism development, economic impact assessment, and destination performance.</p><p>Gang is a Fellow of both the <a href="https://acss.org.uk/professor-gang-li/">Academy of Social Sciences</a> (UK) and the <a href="https://www.tourismscholars.org/index.php">International Academy of the Study of Tourism</a>, and serves as Co-Editor-in-Chief of <a href="https://www.sciencedirect.com/journal/annals-of-tourism-research">Annals of Tourism Research</a>.</p>',
    ],
];
foreach ($speakers as $i => $speaker) {
    DB::insert('speakers', $speaker + ['sort_order' => ($i + 1) * 10]);
}

// ---------------------------------------------------------------- Mốc thời gian
foreach ([
    ['Full paper submission deadline', '', '2027-06-01', null],
    ['Notification of acceptance', '', '2027-06-15', null],
    ['Early bird payment deadline', 'USD 175', '2027-06-25', null],
    ['Standard payment deadline', 'USD 225', '2027-07-05', null],
    ['ACBES 2027 in Nha Trang, Vietnam', '', '2027-08-02', '2027-08-03'],
] as [$label, $note, $date_start, $date_end]) {
    DB::insert('important_dates', compact('label', 'note', 'date_start', 'date_end'));
}

// ---------------------------------------------------------------- Các kỳ trước
foreach ([
    ['ACBES 2018', '160+', '19', '64'], ['ACBES 2019', '200+', '27', '96'],
    ['ACBES 2021', '226', '31', '118'], ['ACBES 2022', '225', '32', '133'],
    ['ACBES 2023', '280', '34', '140'], ['J-ACBES 2024', '417', '36', '264'],
    ['ACBES 2025', '419', '45', '220'], ['ACBES 2026', '320', '29', '161'],
] as $i => [$name, $submissions, $countries, $accepted]) {
    DB::insert('editions', compact('name', 'submissions', 'countries', 'accepted') + ['sort_order' => ($i + 1) * 10]);
}

// ---------------------------------------------------------------- Ban tổ chức
foreach (json_decode(file_get_contents(__DIR__ . '/committee.json'), true) as $g => $group) {
    $groupId = DB::insert('committee_groups', ['name' => $group['name'], 'sort_order' => ($g + 1) * 10]);
    foreach ($group['members'] as $m => $member) {
        DB::insert('committee_members', $member + ['group_id' => $groupId, 'sort_order' => ($m + 1) * 10]);
    }
}

// ---------------------------------------------------------------- Mẫu email
foreach ([
    ['contact_notify', 'Báo có thư liên hệ mới (gửi ban tổ chức)', '[ACBES 2027] {{subject}}',
        "A new message was sent through the contact form.\n\nName: {{name}}\nEmail: {{email}}\nPaper ID: {{paper_id}}\n\n{{message}}\n\nRead and reply: {{link}}", 'name, email, paper_id, subject, message, link'],
    ['contact_autoreply', 'Thư trả lời tự động (gửi người liên hệ)', 'We received your message to ACBES 2027',
        "Dear {{name}},\n\nThank you for contacting the ACBES 2027 organizing team. We have received your message and will reply by email.\n\nKind regards,\nACBES 2027 organizing team", 'name'],
    ['contact_reply', 'Thư trả lời từ trang quản trị (gửi người liên hệ)', 'Re: {{subject}}',
        "Dear {{name}},\n\n{{reply}}\n\nKind regards,\nACBES 2027 organizing team", 'name, subject, reply'],
    ['user_invite', 'Mời người dùng mới', 'Tài khoản quản trị website {{site}}',
        "Chào {{name}},\n\nBạn vừa được cấp tài khoản quản trị website {{site}} với vai trò {{role}}.\n\nMở liên kết sau để đặt mật khẩu (có hiệu lực trong 72 giờ):\n{{link}}", 'name, site, role, link'],
    ['password_reset', 'Đặt lại mật khẩu', 'Đặt lại mật khẩu {{site}}',
        "Chào {{name}},\n\nMở liên kết sau để đặt mật khẩu mới (có hiệu lực trong 1 giờ):\n{{link}}\n\nNếu bạn không yêu cầu, hãy bỏ qua thư này. Mật khẩu hiện tại vẫn giữ nguyên.", 'name, site, link'],
] as [$name, $title, $subject, $body, $variables]) {
    DB::insert('email_templates', compact('name', 'title', 'subject', 'body', 'variables'));
}
