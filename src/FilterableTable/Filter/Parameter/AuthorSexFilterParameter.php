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

use App\Entity\Document\AuthorSex;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Vyfony\Bundle\FilterableTableBundle\Filter\Configurator\Parameter\ExpressionBuilderInterface;
use Vyfony\Bundle\FilterableTableBundle\Filter\Configurator\Parameter\FilterParameterInterface;

final class AuthorSexFilterParameter implements FilterParameterInterface, ExpressionBuilderInterface
{
    private const UNSET = 'unset';

    public function getQueryParameterName(): string
    {
        return 'authorSex';
    }

    public function getType(): string
    {
        return ChoiceType::class;
    }

    public function getOptions(EntityManager $entityManager): array
    {
        return [
            'label' => 'controller.document.list.filter.authorSex',
            'attr' => ['data-vyfony-filterable-table-filter-parameter' => true],
            'choices' => array_flip(AuthorSex::LABELS) + [AuthorSex::UNSET_LABEL => self::UNSET],
            'choice_translation_domain' => false,
            'multiple' => true,
        ];
    }

    public function buildWhereExpression(QueryBuilder $queryBuilder, $formData, string $entityAlias): ?string
    {
        if (!$formData) {
            return null;
        }

        $field = $entityAlias.'.authorSex';
        $expression = $queryBuilder->expr()->orX();
        $values = array_values(array_diff($formData, [self::UNSET]));
        if (\in_array(self::UNSET, $formData, true)) {
            $expression->add($field.' IS NULL');
        }
        if ($values) {
            if (\in_array(AuthorSex::MALE, $values, true) || \in_array(AuthorSex::FEMALE, $values, true)) {
                $values[] = AuthorSex::MIXED;
            }
            $expression->add($field.' IN (:selectedAuthorSex)');
            $queryBuilder->setParameter('selectedAuthorSex', array_unique($values));
        }

        return (string) $expression;
    }
}
