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

namespace App\Command;

use App\Entity\Document\AuthorSex;
use App\Entity\Document\DocumentScribeBlock;
use App\Entity\Document\ScribeBlock;
use App\Repository\Document\DocumentRepository;
use App\Services\Document\ScribeBlockNotation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

final class ImportDocumentAttributionCommand extends Command
{
    private const SLUGS = [
        'Блок Якима' => 'yakim',
        'Блок Григория' => 'grigoriy',
        'Блок Максима Онцифоровича' => 'maksim-ontsiforovich',
        'Блок Серафьяна' => 'serafyan',
        'Блок Фефилы' => 'fefila',
        'Блок писца А' => 'pisets-a',
        'Блок Петра' => 'petr',
        'Блок Есифа' => 'esif',
        'Блок Дмитра' => 'dmitr',
        'Блок писца Б' => 'pisets-b',
        'Блок Кюр(ила?)' => 'kyur',
    ];
    protected static $defaultName = 'app:import-document-attribution';

    private DocumentRepository $documents;
    private EntityManagerInterface $manager;

    public function __construct(DocumentRepository $documents, EntityManagerInterface $manager)
    {
        parent::__construct();
        $this->documents = $documents;
        $this->manager = $manager;
    }

    protected function configure(): void
    {
        $this->setDescription('Preview or import block memberships and author sex from birchbark.csv.')
            ->addArgument('csv', InputArgument::REQUIRED)
            ->addOption('apply', null, InputOption::VALUE_NONE, 'Save the changes reported by the import.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $rows = $this->readRows($input->getArgument('csv'));
        } catch (\RuntimeException $error) {
            $output->writeln($error->getMessage(), OutputInterface::OUTPUT_RAW);

            return self::FAILURE;
        }

        $apply = $input->getOption('apply');
        $repository = $this->manager->getRepository(ScribeBlock::class);
        $blocks = [];
        foreach ($repository->findAll() as $block) {
            $blocks[$block->getSlug()] = $block;
        }
        $counts = ['blocks' => 0, 'memberships' => 0, 'sex' => 0, 'conflicts' => 0, 'missing records' => 0];
        foreach ($rows as [$town, $number, $memberships, $sex]) {
            $document = $this->documents->findOneByTownAliasAndNumber($town, $number);
            if (null === $document) {
                $output->writeln('Missing: '.$town.'/'.$number, OutputInterface::OUTPUT_RAW);
                ++$counts['missing records'];
                continue;
            }

            if (null !== $sex && null === $document->getAuthorSex()) {
                ++$counts['sex'];
                if ($apply) {
                    $document->setAuthorSex($sex);
                }
            } elseif (null !== $sex && $sex !== $document->getAuthorSex()) {
                $output->writeln('Keeping edited author sex: '.$town.'/'.$number, OutputInterface::OUTPUT_RAW);
                ++$counts['conflicts'];
            }

            foreach ($memberships as $name => $note) {
                $slug = self::SLUGS[$name];
                if (!isset($blocks[$slug])) {
                    $blocks[$slug] = new ScribeBlock();
                    $blocks[$slug]->setName($name);
                    $blocks[$slug]->setSlug($slug);
                    ++$counts['blocks'];
                    if ($apply) {
                        $this->manager->persist($blocks[$slug]);
                    }
                }
                if ($document->getScribeBlockMemberships()->exists(
                    static fn ($index, DocumentScribeBlock $entry): bool => $entry->getBlock() === $blocks[$slug]
                )) {
                    continue;
                }
                ++$counts['memberships'];
                if ($apply) {
                    $membership = new DocumentScribeBlock();
                    $membership->setBlock($blocks[$slug]);
                    $membership->setNote($note);
                    $document->addScribeBlockMembership($membership);
                }
            }
        }

        if ($apply) {
            $this->manager->flush();
        }

        $output->writeln($apply ? 'Applied:' : 'Preview:');
        foreach ($counts as $label => $count) {
            $output->writeln(sprintf('%s: %d', $label, $count));
        }

        return self::SUCCESS;
    }

    private function readRows(string $filename): array
    {
        $file = fopen($filename, 'r');
        if (false === $file) {
            throw new \RuntimeException('Could not open CSV.');
        }

        try {
            $header = fgetcsv($file, 0, ';', '"', '');
            if (false === $header) {
                throw new \RuntimeException('The CSV is empty.');
            }
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            $columns = array_flip($header);
            if (!isset($columns['link'], $columns['non_stratigraphic_date'], $columns['sex'])) {
                throw new \RuntimeException('Expected link, non_stratigraphic_date and sex columns.');
            }

            $rows = [];
            $seen = [];
            $sexValues = array_flip(AuthorSex::CSV);
            for ($line = 2; false !== ($cells = fgetcsv($file, 0, ';', '"', '')); ++$line) {
                if ([null] === $cells) {
                    continue;
                }
                if (\count($header) !== \count($cells)) {
                    throw new \RuntimeException('Invalid column count at CSV record '.$line.'.');
                }
                $memberships = ScribeBlockNotation::memberships($cells[$columns['non_stratigraphic_date']]);
                $sexValue = trim($cells[$columns['sex']]);
                if ([] === $memberships && '' === $sexValue) {
                    continue;
                }
                if (array_diff_key($memberships, self::SLUGS) || ('' !== $sexValue && !isset($sexValues[$sexValue]))) {
                    throw new \RuntimeException('Unrecognized attribution at CSV record '.$line.'.');
                }
                $path = parse_url($cells[$columns['link']], \PHP_URL_PATH);
                if (!\is_string($path) || !preg_match('~^/birchbark/document/show/([^/]+)/(.+)/$~D', $path, $parts)) {
                    throw new \RuntimeException('Invalid document URL at CSV record '.$line.'.');
                }
                $key = rawurldecode($parts[1]).'/'.rawurldecode($parts[2]);
                if (isset($seen[$key])) {
                    throw new \RuntimeException('Duplicate document URL at CSV record '.$line.'.');
                }
                $seen[$key] = true;
                $rows[] = [rawurldecode($parts[1]), rawurldecode($parts[2]), $memberships, $sexValues[$sexValue] ?? null];
            }

            return $rows;
        } finally {
            fclose($file);
        }
    }
}
