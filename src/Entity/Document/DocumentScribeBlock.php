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

namespace App\Entity\Document;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity()
 * @ORM\Table(name="bb__document_scribe_block",
 *     uniqueConstraints={@ORM\UniqueConstraint(name="document_scribe_block_unique", columns={"document_id","block_id"})},
 *     indexes={@ORM\Index(name="document_scribe_block_lookup", columns={"block_id"})})
 * @UniqueEntity(fields={"document", "block"}, errorPath="block", message="Выберите каждый блок один раз.")
 */
class DocumentScribeBlock
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity=Document::class, inversedBy="scribeBlockMemberships")
     * @ORM\JoinColumn(nullable=false, onDelete="CASCADE")
     */
    private ?Document $document = null;

    /**
     * @ORM\ManyToOne(targetEntity=ScribeBlock::class, inversedBy="memberships")
     * @ORM\JoinColumn(nullable=false, onDelete="CASCADE")
     * @Assert\NotNull
     */
    private ?ScribeBlock $block = null;

    /** @ORM\Column(type="text", nullable=true) */
    private ?string $note = null;

    public function getDocument(): ?Document
    {
        return $this->document;
    }

    public function setDocument(?Document $document): void
    {
        $this->document = $document;
    }

    public function getBlock(): ?ScribeBlock
    {
        return $this->block;
    }

    public function setBlock(?ScribeBlock $block): void
    {
        $this->block = $block;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): void
    {
        $this->note = $note;
    }
}
