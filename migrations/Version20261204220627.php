<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261204220627 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Remove Scritch URLs.';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql("DELETE FROM creators_urls_states WHERE creator_url_id IN (SELECT id FROM creators_urls WHERE type = 'URL_SCRITCH')");
        $this->addSql("DELETE FROM creators_urls WHERE type = 'URL_SCRITCH'");
        $this->addSql("DELETE FROM creators_urls_states WHERE creator_url_id IN (SELECT id FROM creators_urls WHERE type = 'URL_PHOTOS' AND url LIKE 'https://scritch.es/%')");
        $this->addSql("DELETE FROM creators_urls WHERE type = 'URL_PHOTOS' AND url LIKE 'https://scritch.es/%'");
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException(); // Restore the backup.
    }
}
