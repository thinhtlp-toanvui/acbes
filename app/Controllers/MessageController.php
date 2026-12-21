<?php

namespace App\Controllers;

use App\Activity;
use App\Auth;
use App\DB;
use App\HttpError;
use App\Mailer;

final class MessageController
{
    public function index(): string
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * 50;
        return view('admin/messages', [
            'title' => 'Thư liên hệ',
            'messages' => DB::all("SELECT * FROM contact_messages ORDER BY id DESC LIMIT 50 OFFSET $offset"),
            'page' => $page,
            'total' => (int) DB::value('SELECT COUNT(*) FROM contact_messages'),
        ], 'admin/layout');
    }

    public function show(int $id, string $reply = ''): string
    {
        $message = $this->find($id);
        if (!$message['is_read']) {
            DB::update('contact_messages', $id, ['is_read' => 1]);
        }
        return view('admin/message', ['title' => $message['subject'], 'message' => $message, 'mail' => Mailer::enabled(), 'reply' => $reply], 'admin/layout');
    }

    public function reply(int $id): string
    {
        $message = $this->find($id);
        $reply = mb_substr(input('reply'), 0, 10000);
        if ($reply === '') {
            flash('Hãy viết nội dung trả lời.', 'error');
            redirect("/admin/messages/$id");
        }
        $error = Mailer::template('contact_reply', $message['email'], ['name' => $message['name'], 'subject' => $message['subject'], 'reply' => $reply], setting('contact_email'));
        if ($error !== null) {
            flash("Chưa gửi được thư: $error", 'error');
            return $this->show($id, $reply);
        }
        DB::update('contact_messages', $id, ['reply' => $reply, 'replied_by' => Auth::id(), 'replied_at' => date('Y-m-d H:i:s')]);
        Activity::log("Trả lời thư của {$message['name']}");
        flash("Đã gửi trả lời tới {$message['email']}.");
        redirect("/admin/messages/$id");
    }

    public function delete(int $id): never
    {
        $message = $this->find($id);
        DB::delete('contact_messages', $id);
        Activity::log("Xóa thư của {$message['name']}");
        flash('Đã xóa thư.');
        redirect('/admin/messages');
    }

    private function find(int $id): array
    {
        return DB::one('SELECT m.*, u.name AS replier FROM contact_messages m LEFT JOIN users u ON u.id = m.replied_by WHERE m.id = ?', [$id]) ?? throw new HttpError(404);
    }
}
