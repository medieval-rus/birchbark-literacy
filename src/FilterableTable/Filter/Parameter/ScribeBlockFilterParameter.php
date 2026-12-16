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

namespace App\FilterableTable\Filter\Parameter;

use App\Entity\Document\DocumentScribeBlock;
use App\Entity\Document\ScribeBlock;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Vyfony\Bundle\FilterableTableBundle\Filter\Configurator\Parameter\ExpressionBuilderInterface;
use Vyfony\Bundle\FilterableTableBundle\Filter\Configurator\Parameter\FilterParameterInterface;

final class ScribeBlockFilterParameter implements FilterParameterInterface, ExpressionBuilderInterface
{
    private const ANY = '_any';

    public function getQueryParameterName(): string
    {
        return 'scribeBlock';
    }

    public function getType(): string
    {
        return ChoiceType::class;
    }

    public function getOptions(EntityManager $entityManager): array
    {
        $blocks = $entityManager->createQueryBuilder()
            ->select('DISTINCT block')
            ->from(ScribeBlock::class, 'block')
            ->innerJoin('block.memberships', 'membership')
            ->innerJoin('membership.document', 'document')
            ->where('document.isShownOnSite = true')
            ->orderBy('block.name', 'ASC')
            ->getQuery()->getResult();

        return [
            'label' => 'controller.document.list.filter.scribeBlock',
            'attr' => ['data-vyfony-filterable-table-filter-parameter' => true],
            'choices' => array_merge([self::ANY], $blocks),
            'choice_label' => static fn ($value): string => self::ANY === $value ? 'Любой установленный блок' : (string) $value,
            'choice_value' => static fn ($value): string => $value instanceof ScribeBlock ? $value->getSlug() : ($value ?? ''),
            'choice_translation_domain' => false,
            'multiple' => true,
        ];
    }

    public function buildWhereExpression(QueryBuilder $queryBuilder, $formData, string $entityAlias): ?string
    {
        if (!$formData) {
            return null;
        }

        $subquery = $queryBuilder->getEntityManager()->createQueryBuilder()
            ->select('1')
            ->from(DocumentScribeBlock::class, 'blockFilterMembership')
            ->where('blockFilterMembership.document = '.$entityAlias.'.id');
        if (!\in_array(self::ANY, $formData, true)) {
            $subquery->innerJoin('blockFilterMembership.block', 'blockFilterBlock')
                ->andWhere('blockFilterBlock.slug IN (:selectedBlockSlugs)');
            $queryBuilder->setParameter('selectedBlockSlugs', array_map(
                static fn (ScribeBlock $block): string => $block->getSlug(),
                $formData
            ));
        }

        return (string) $queryBuilder->expr()->exists($subquery->getDQL());
    }
}
