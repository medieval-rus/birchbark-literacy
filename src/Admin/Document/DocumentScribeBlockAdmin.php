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

namespace App\Admin\Document;

use App\Admin\AbstractEntityAdmin;
use App\Entity\Document\Document;
use App\Entity\Document\ScribeBlock;
use Doctrine\ORM\EntityRepository;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

final class DocumentScribeBlockAdmin extends AbstractEntityAdmin
{
    protected $baseRouteName = 'document_scribe_block_membership';
    protected $baseRoutePattern = 'document/scribe-block-membership';

    protected function configureFormFields(FormMapper $formMapper): void
    {
        if (!$this->hasParentFieldDescription()) {
            $formMapper->add('document', EntityType::class, $this->createFormOptions('document', [
                'class' => Document::class,
                'placeholder' => 'Выберите грамоту',
            ]));
        }

        $formMapper
            ->add('block', EntityType::class, $this->createFormOptions('block', [
                'class' => ScribeBlock::class,
                'choice_label' => 'name',
                'placeholder' => 'Выберите блок',
                'query_builder' => static fn (EntityRepository $repository) => $repository->createQueryBuilder('block')->orderBy('block.name', 'ASC'),
            ]))
            ->add('note', TextareaType::class, $this->createFormOptions('note', ['required' => false]));
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(['create']);
    }
}
