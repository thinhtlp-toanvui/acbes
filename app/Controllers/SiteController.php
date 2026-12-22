<?php

namespace App\Controllers;

use App\DB;
use App\Html;
use App\HttpError;
use App\Mailer;
use App\RateLimit;

final class SiteController
{
    /**
     * Main menu in order. Pages sharing a group sit in one drop-down, placed where its first page is.
     * @return array<int, array{group: string, pages: array}> group is '' for a plain link
     */
    public static function nav(): array
    {
        $menu = [];
        foreach (DB::all('SELECT slug, title, nav_label, nav_group FROM pages WHERE is_published = 1 AND in_nav = 1 ORDER BY sort_order, id') as $page) {
            $group = $page['nav_group'];
            $key = $group === '' ? 'page:' . $page['slug'] : 'group:' . mb_strtolower($group);
            $menu[$key] ??= ['group' => $group, 'pages' => []];
            $menu[$key]['pages'][] = $page;
        }
        return array_values($menu);
    }

    public function home(): string
    {
        $page = $this->find('home');
        [$body] = Html::page($page['body']);
        return view('site/home', [
            'page' => $page,
            'title' => $page['title'],
            'body' => $body,
            'speakers' => DB::all('SELECT * FROM speakers WHERE is_visible = 1 AND in_banner = 1 ORDER BY sort_order, id'),
            'dates' => DB::all('SELECT * FROM important_dates WHERE is_visible = 1 ORDER BY date_start, id'),
            'editionsPage' => DB::value("SELECT slug FROM pages WHERE template = 'editions' AND is_published = 1"),
            'editions' => DB::all('SELECT * FROM editions WHERE is_visible = 1 ORDER BY sort_order, id'),
        ], 'site/layout');
    }

    public function page(string $slug, array $form = [], array $errors = []): string
    {
        if ($slug === 'home') {
            redirect('/');
        }
        $page = DB::one('SELECT * FROM pages WHERE slug = ? AND is_published = 1', [$slug]);
        if (!$page && ($target = (require dirname(__DIR__) . '/redirects.php')[$slug] ?? null)) {
            header("Location: $target", true, 302);
            exit;
        }
        $page ?? throw new HttpError(404);
        [$body, $toc] = Html::page($page['body']);
        $data = ['page' => $page, 'title' => $page['title'], 'body' => $body, 'toc' => $toc];
        switch ($page['template']) {
            case 'speakers':
                $data['speakers'] = DB::all('SELECT * FROM speakers WHERE is_visible = 1 ORDER BY sort_order, id');
                return view('site/speakers', $data, 'site/layout');
            case 'committee':
                $data['groups'] = DB::all('SELECT * FROM committee_groups WHERE is_visible = 1 ORDER BY sort_order, id');
                foreach ($data['groups'] as &$group) {
                    $group['members'] = DB::all('SELECT * FROM committee_members WHERE group_id = ? AND is_visible = 1 ORDER BY sort_order, id', [$group['id']]);
                    $group['anchor'] = slugify($group['name']);
                }
                unset($group);
                return view('site/committee', $data, 'site/layout');
            case 'editions':
                $data['editions'] = self::editions();
                $counts = array_column(DB::all('SELECT edition_id, COUNT(*) AS n FROM edition_photos GROUP BY edition_id'), 'n', 'edition_id');
                foreach ($data['editions'] as &$edition) {
                    $edition['photo_count'] = (int) ($counts[$edition['id']] ?? 0);
                    $edition['cover'] = $edition['photo_count']
                        ? DB::value('SELECT path FROM edition_photos WHERE edition_id = ? ORDER BY sort_order, id LIMIT 1', [$edition['id']])
                        : null;
                }
                unset($edition);
                return view('site/editions', $data, 'site/layout');
            case 'contact':
                return view('site/contact', $data + ['form' => $form, 'errors' => $errors, 'sent' => isset($_GET['sent'])], 'site/layout');
        }
        return view('site/page', $data, 'site/layout');
    }

    /** Visible editions, newest first, each with the last part of its address. */
    private static function editions(): array
    {
        $editions = DB::all('SELECT * FROM editions WHERE is_visible = 1 ORDER BY sort_order DESC, id DESC');
        foreach ($editions as &$edition) {
            $edition['slug'] = slugify($edition['name']) ?: 'edition-' . $edition['id'];
        }
        return $editions;
    }

    public function edition(string $slug, string $editionSlug): string
    {
        $page = $this->find($slug);
        $editions = $page['template'] === 'editions' ? self::editions() : [];
        $index = array_search($editionSlug, array_column($editions, 'slug'), true);
        if ($index === false) {
            throw new HttpError(404);
        }
        $edition = $editions[$index];
        [$program] = Html::page((string) $edition['program']);
        return view('site/edition', [
            'page' => $page,
            'title' => $edition['name'],
            'path' => "/$slug/$editionSlug",
            'description' => trim("{$edition['name']} {$edition['dates']} {$edition['location']}") . ': statistics, program and photos.',
            'edition' => $edition,
            'program' => $program,
            'photos' => DB::all('SELECT * FROM edition_photos WHERE edition_id = ? ORDER BY sort_order, id', [$edition['id']]),
            'newer' => $editions[$index - 1] ?? null,
            'older' => $editions[$index + 1] ?? null,
        ], 'site/layout');
    }

    public function contact(): string
    {
        $form = [];
        foreach (['name' => 120, 'email' => 190, 'paper_id' => 60, 'subject' => 200, 'message' => 5000] as $field => $max) {
            $form[$field] = mb_substr(input($field), 0, $max);
        }
        // Hidden field: people leave it empty, bots fill it in.
        if (input('website') !== '') {
            redirect('/contact?sent=1');
        }
        $errors = [];
        if ($form['name'] === '' || preg_match('~://|[<>\r\n]|www\.~i', $form['name'])) {
            $errors['name'] = 'Enter your name, without links.';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter an email address we can reply to, such as name@university.edu.';
        }
        if ($form['subject'] === '') {
            $errors['subject'] = 'Enter a subject.';
        }
        if ($form['message'] === '') {
            $errors['message'] = 'Write your message.';
        }
        if (!$errors && RateLimit::tooMany('contact:' . client_ip(), 5, 60)) {
            $errors['message'] = 'You have sent several messages in the last hour. Try again later, or write to ' . setting('contact_email') . '.';
        }
        if ($errors) {
            http_response_code(422);
            return $this->page('contact', $form, $errors);
        }
        RateLimit::hit('contact:' . client_ip());

        // Saved first, so a mail problem never loses a message.
        $id = DB::insert('contact_messages', $form);
        if (Mailer::enabled()) {
            Mailer::template('contact_notify', explode(',', setting('mail_notify')), $form + ['link' => absolute_url("/admin/messages/$id")], $form['email']);
            if (setting('mail_autoreply') === '1') {
                Mailer::template('contact_autoreply', $form['email'], ['name' => $form['name']]);
            }
        }
        redirect('/contact?sent=1');
    }

    public function sitemap(): string
    {
        header('Content-Type: application/xml; charset=utf-8');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach (DB::all('SELECT slug, template, updated_at FROM pages WHERE is_published = 1 ORDER BY sort_order') as $page) {
            $xml .= '<url><loc>' . e(absolute_url($page['slug'] === 'home' ? '/' : '/' . $page['slug'])) . '</loc><lastmod>'
                . substr($page['updated_at'], 0, 10) . '</lastmod></url>';
            foreach ($page['template'] === 'editions' ? self::editions() : [] as $edition) {
                $xml .= '<url><loc>' . e(absolute_url("/{$page['slug']}/{$edition['slug']}")) . '</loc></url>';
            }
        }
        return $xml . '</urlset>';
    }

    private function find(string $slug): array
    {
        return DB::one('SELECT * FROM pages WHERE slug = ? AND is_published = 1', [$slug]) ?? throw new HttpError(404);
    }
}
