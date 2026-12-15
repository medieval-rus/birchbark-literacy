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

namespace App\Controller;

use App\Entity\Document\DocumentScribeBlock;
use App\Entity\Document\ScribeBlock;
use App\Services\Document\Sorting\DocumentComparerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

final class ScribeBlockController extends AbstractController
{
    /**
     * @Route("/block/{slug}/", name="scribe_block__show", methods={"GET"},
     *     requirements={"slug"="[a-z0-9]+(?:-[a-z0-9]+)*"})
     */
    public function show(string $slug, EntityManagerInterface $manager, DocumentComparerInterface $comparer): Response
    {
        $block = $manager->getRepository(ScribeBlock::class)->findOneBy(['slug' => $slug]);
        if (null === $block) {
            throw $this->createNotFoundException();
        }

        $memberships = $manager->createQueryBuilder()
            ->select('membership', 'document', 'town')
            ->from(DocumentScribeBlock::class, 'membership')
            ->innerJoin('membership.document', 'document')
            ->innerJoin('document.town', 'town')
            ->where('membership.block = :block')
            ->andWhere('document.isShownOnSite = true')
            ->setParameter('block', $block)
            ->getQuery()->getResult();
        usort(
            $memberships,
            static function (DocumentScribeBlock $a, DocumentScribeBlock $b) use ($comparer): int {
                return $comparer->compare($a->getDocument(), $b->getDocument());
            }
        );

        return $this->render('site/document/scribe_block.html.twig', [
            'assetsContext' => 'document/list',
            'block' => $block,
            'memberships' => $memberships,
        ]);
    }
}
