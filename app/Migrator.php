<?php

namespace App;

/**
 * Brings an existing database up to date after new code is deployed.
 * Steps check before they change anything, so one that stopped half-way can run again.
 */
final class Migrator
{
    private const LATEST = 3;

    public static function run(): void
    {
        if ((int) setting('schema_version', '0') >= self::LATEST) {
            return;
        }
        // Two visitors may arrive at once; only the first does the work.
        if (!DB::value("SELECT GET_LOCK('acbes_migrate', 20)")) {
            return;
        }
        try {
            $version = (int) DB::value("SELECT value FROM settings WHERE name = 'schema_version'");
            for ($next = $version + 1; $next <= self::LATEST; $next++) {
                self::{"step$next"}();
                Settings::save(['schema_version' => (string) $next]);
            }
        } finally {
            DB::value("SELECT RELEASE_LOCK('acbes_migrate')");
        }
    }

    private static function addColumn(string $table, string $column, string $definition): void
    {
        $exists = DB::value(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
            [$table, $column]
        );
        if (!$exists) {
            DB::pdo()->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        }
    }

    /** A page with the statistics, program and photos of each previous conference. */
    private static function step1(): void
    {
        self::addColumn('editions', 'dates', "VARCHAR(100) NOT NULL DEFAULT '' AFTER name");
        self::addColumn('editions', 'location', "VARCHAR(150) NOT NULL DEFAULT '' AFTER dates");
        self::addColumn('editions', 'program', 'MEDIUMTEXT NULL');
        self::addColumn('editions', 'program_file', "VARCHAR(255) NOT NULL DEFAULT ''");
        DB::pdo()->exec('CREATE TABLE IF NOT EXISTS edition_photos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            edition_id INT UNSIGNED NOT NULL,
            path VARCHAR(255) NOT NULL,
            caption VARCHAR(255) NOT NULL DEFAULT \'\',
            sort_order INT NOT NULL DEFAULT 0,
            FOREIGN KEY (edition_id) REFERENCES editions(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        if (!DB::value("SELECT id FROM pages WHERE template = 'editions'")) {
            $slug = DB::value("SELECT id FROM pages WHERE slug = 'previous-conferences'") ? 'acbes-previous-conferences' : 'previous-conferences';
            $contact = DB::value("SELECT sort_order FROM pages WHERE slug = 'contact'");
            DB::insert('pages', [
                'slug' => $slug, 'title' => 'Previous conferences', 'nav_label' => 'Past editions',
                'lead_text' => 'Statistics, programs and photos from earlier ACBES conferences.',
                'body' => '', 'template' => 'editions', 'is_system' => 1,
                'sort_order' => $contact === false ? 1000 : (int) $contact - 1,
            ]);
        }
    }

    /** Drop-down groups in the main menu. */
    private static function step2(): void
    {
        self::addColumn('pages', 'nav_group', "VARCHAR(80) NOT NULL DEFAULT '' AFTER nav_label");
        foreach ([
            'For authors' => ['call-for-papers', 'submission', 'publication'],
            'Conference' => ['registration', 'keynote-speakers', 'program', 'venue'],
            'About' => ['committee', 'previous-conferences'],
        ] as $group => $slugs) {
            foreach ($slugs as $slug) {
                DB::run("UPDATE pages SET nav_group = ?, updated_at = updated_at WHERE slug = ? AND nav_group = ''", [$group, $slug]);
            }
        }
    }

    /** Google Analytics property of acbes.ueh.edu.vn. */
    private static function step3(): void
    {
        DB::run("INSERT IGNORE INTO settings (name, value) VALUES ('ga_measurement_id', 'G-DDBEBH7NHX')");
    }
}
