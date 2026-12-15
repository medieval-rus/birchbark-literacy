<?php

declare(strict_types=1);

/*
 * This file is part of «Birchbark Literacy from Medieval Rus» database.
 *
 * Copyright (c) Department of Linguistic and Literary Studies of the University of Padova
 *
 * «Birchbark Literacy from Medieval Rus» database is free software:
 * you can redistribute it and/or modify it under the terms of the
 * GNU General Public License as published by the Free Software Foundation, version 3.
 *
 * «Birchbark Literacy from Medieval Rus» database is distributed
 * in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even
 * the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code. If you have not received
 * a copy of the GNU General Public License along with
 * «Birchbark Literacy from Medieval Rus» database,
 * see <http://www.gnu.org/licenses/>.
 */

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add author sex and memberships of documents in scribal blocks.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE bb__scribe_block (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(255) NOT NULL,
            slug VARCHAR(255) NOT NULL,
            description LONGTEXT DEFAULT NULL,
            UNIQUE INDEX scribe_block_slug (slug), PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('CREATE TABLE bb__document_scribe_block (
            id INT AUTO_INCREMENT NOT NULL,
            document_id INT NOT NULL,
            block_id INT NOT NULL,
            note LONGTEXT DEFAULT NULL,
            UNIQUE INDEX document_scribe_block_unique (document_id, block_id),
            INDEX document_scribe_block_lookup (block_id),
            CONSTRAINT fk_document_scribe_block_document FOREIGN KEY (document_id) REFERENCES bb__document (id) ON DELETE CASCADE,
            CONSTRAINT fk_document_scribe_block_block FOREIGN KEY (block_id) REFERENCES bb__scribe_block (id) ON DELETE CASCADE,
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
        $this->addSql('ALTER TABLE bb__document ADD author_sex VARCHAR(16) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE bb__document_scribe_block');
        $this->addSql('DROP TABLE bb__scribe_block');
        $this->addSql('ALTER TABLE bb__document DROP author_sex');
    }
}
