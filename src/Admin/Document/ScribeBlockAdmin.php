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
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\FormMapper;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

final class ScribeBlockAdmin extends AbstractEntityAdmin
{
    protected $baseRouteName = 'document_scribe_block';
    protected $baseRoutePattern = 'document/scribe-block';

    protected function configureListFields(ListMapper $listMapper): void
    {
        $listMapper
            ->addIdentifier('name', null, $this->createListOptions('name'))
            ->add('slug', null, $this->createListOptions('slug'))
            ->add('memberships', null, $this->createListOptions('memberships', [
                'template' => 'admin/document/scribe_block_memberships.html.twig',
            ]));
    }

    protected function configureFormFields(FormMapper $formMapper): void
    {
        $formMapper
            ->with($this->getSectionLabel('block'))
                ->add('name', TextType::class, $this->createFormOptions('name'))
                ->add('slug', TextType::class, $this->createFormOptions('slug', [
                    'disabled' => null !== $this->getSubject()->getId(),
                ]))
                ->add('description', TextareaType::class, $this->createFormOptions('description', ['required' => false]))
            ->end();
    }
}
