<?php

declare(strict_types=1);

namespace App\Controller\Mx;

use App\Controller\Utils\ButtonClickedTrait;
use App\Form\Mx\CreatorType;
use App\ValueObject\CacheTags;
use App\ValueObject\Messages\InvalidateCacheTagsV1;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route(path: '/mx/creators')]
class CreatorsController extends FuzzrakeAbstractController
{
    use ButtonClickedTrait;

    /**
     * @throws ExceptionInterface
     */
    #[Route(path: '/{creatorId}/edit', name: 'rt_mx_creator_edit', methods: ['GET', 'POST'])]
    public function edit(MessageBusInterface $messageBus, Request $request, string $creatorId): Response
    {
        $creator = $this->getCreatorOrThrow404($creatorId);

        $form = $this->createForm(CreatorType::class, $creator, [CreatorType::OPT_DELETABLE => true])
            ->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $messageBus->dispatch(new InvalidateCacheTagsV1(CacheTags::CREATORS, CacheTags::creatorWithId($creator->getId() ?? 0)));

            if (self::clicked($form, CreatorType::BTN_DELETE)) {
                $this->creatorRepository->remove($creator, true);

                return $this->redirectToRoute('rt_main');
            } else {
                $creator->assureNsfwSafety();
                $this->creatorRepository->add($creator, true);

                return $this->redirectToRoute('rt_creator', ['creatorId' => $creator->getLastCreatorId()]);
            }
        }

        return $this->render('mx/creators/edit.html.twig', [
            'creator' => $creator,
            'form'    => $form,
        ]);
    }
}
