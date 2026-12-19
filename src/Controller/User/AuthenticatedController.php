<?php

declare(strict_types=1);

namespace App\Controller\User;

use App\Entity\User;
use App\Form\ChangeEmailFormType;
use App\Form\ChangePasswordFormType;
use App\Form\ContactPermitFormType;
use App\Form\DTO\Message;
use App\Repository\CreatorRepository;
use App\Repository\UserRepository;
use App\Security\Email;
use App\Security\EmailVerifier;
use App\Security\Role;
use App\Security\SecurityMailer;
use App\Service\DataService;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use function Symfony\Component\String\u;

#[Cache(public: false, noStore: true)]
#[IsGranted('IS_AUTHENTICATED')]
#[Route(path: '/user')]
class AuthenticatedController extends AbstractController
{
    public function __construct(
        #[Autowire(service: 'monolog.logger.fuzzrake.security')]
        private readonly LoggerInterface $logger,
        private readonly EmailVerifier $emailVerifier,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route(path: '/userinfo', name: 'rt_userinfo')]
    public function userinfo(#[CurrentUser] User $user): Response
    {
        $userRolesCsSafe = htmlspecialchars(implode(',', $user->getRoles()));

        return new Response('<div id="userinfo" data-roles="'.$userRolesCsSafe.'"></div>');
    }

    #[Route(path: '/logout', name: 'rt_user_logout', methods: 'POST')]
    public function logout(): void
    {
        $this->logger->emergency(__METHOD__.' has been called.');
        throw new LogicException('This should have been intercepted by the firewall.');
    }

    #[Route(path: '/main', name: 'rt_user_main')]
    public function main(
        Request $request,
        #[CurrentUser] User $user,
        EntityManagerInterface $entityManager,
        CreatorRepository $creatorRepository,
        DataService $dataService,
        EmailService $emailService,
    ): Response {
        $this->assignRandomNicknameIfMissingAndFlush($user);

        $contactPermitForm = $this->createForm(ContactPermitFormType::class, $user)->handleRequest($request);

        if ($contactPermitForm->isSubmitted() && $contactPermitForm->isValid()) {
            $this->addFlash('success', 'Your contact preferences have been saved.');
            $entityManager->flush();

            return $this->redirectToRoute('rt_user_main');
        }

        $creators = $dataService->getCreatorsDataByIds($creatorRepository->getIdsByOwnerUser($user));

        $message = new Message();
        // @phpstan-ignore argument.type (AsFormType since Symfony 8.2)
        $messageForm = $this->createForm(Message::class, $message)->handleRequest($request);

        if ($messageForm->isSubmitted() && $messageForm->isValid()) {
            $emailService->sendTemplated(null, 'getfursu.it - support request', 'support_request.txt.twig', [
                'creators' => $creators,
                'message' => $message,
            ], $user);
            $this->addFlash('success', 'Your message has been sent. Please make sure to check your SPAM if you don\'t receive a response in the next days.');

            return $this->redirectToRoute('rt_user_main');
        }

        return $this->render('user/main.html.twig', [
            'contact_permit_form' => $contactPermitForm,
            'message_form' => $messageForm,
            'creators' => $creators,
        ]);
    }

    #[Route(path: '/resend-verification-email', name: 'rt_user_resend_verification_email')]
    public function resendVerificationEmail(#[CurrentUser] User $user): Response
    {
        if ($this->isGranted('ROLE_VERIFIED')) {
            $this->addFlash('info', 'Your email address is already confirmed.');
        } else {
            $this->emailVerifier->sendEmailConfirmation($user);
            $this->addFlash('success', 'Confirmation email has been sent.'
                .' Please check your inbox and SPAM folders in a few minutes.');
        }

        return $this->redirectToRoute('rt_user_main');
    }

    #[Route(path: '/change-password', name: 'rt_user_change_password')]
    public function changePassword(Request $request, #[CurrentUser] User $user): Response
    {
        $form = $this->createForm(ChangePasswordFormType::class);
        $form->handleRequest($request);
        $this->validatePassword($form, ChangePasswordFormType::FLD_CURRENT_PASSWORD, $user);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $newPassword */
            $newPassword = $form->get(ChangePasswordFormType::FLD_NEW_PASSWORD)->getData();

            $user->setPassword($this->passwordHasher->hashPassword($user, $newPassword));
            $this->entityManager->flush();

            $this->logger->info('Changed password.', ['user ID' => $user->getId()]);
            $this->addFlash('success', 'Your password has been changed.');

            return $this->redirectToRoute('rt_user_main');
        }

        return $this->render('user/change_password.html.twig', [
            'password_form' => $form,
        ]);
    }

    #[Route(path: '/change-email', name: 'rt_user_change_email')]
    public function changeEmail(Request $request, #[CurrentUser] User $user, SecurityMailer $mailer,
        UserRepository $userRepository): Response
    {
        $form = $this->createForm(ChangeEmailFormType::class);
        $form->handleRequest($request);
        $this->validatePassword($form, ChangeEmailFormType::FLD_PASSWORD, $user);

        /** @var string $newEmail */
        $newEmail = $form->get(ChangeEmailFormType::FLD_NEW_EMAIL)->getData();

        if ($form->isSubmitted()) {
            $existingUser = $userRepository->findOneBy(['email' => $newEmail]);

            if (null !== $existingUser && $user !== $existingUser) {
                $this->logger->info('User tried to use email of another user.',
                    ['user ID' => $user->getId(), 'email' => Email::obfuscate($newEmail)]);
                $form->get(ChangeEmailFormType::FLD_NEW_EMAIL)
                    ->addError(new FormError('There is already an account registered with the given email.'));
            }
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $oldEmail = $user->getEmail();

            $user->setEmail($newEmail)->removeRole(Role::VERIFIED);
            $this->entityManager->flush();
            $this->logger->info('User email has been changed.', ['user ID' => $user->getId(),
                'old' => Email::obfuscate($oldEmail), 'new' => Email::obfuscate($newEmail)]);

            $mailer->notifyEmailChange($oldEmail, $newEmail);
            $this->logger->info('Sent the email changed notification to the old address.',
                ['user ID' => $user->getId(), 'old' => Email::obfuscate($oldEmail)]);

            $this->emailVerifier->sendEmailConfirmation($user);
            $this->addFlash('warning', 'Your email has been changed. Confirmation email has been sent.'
                .' Please check your inbox and SPAM folders in a few minutes.');

            return $this->redirectToRoute('rt_user_main');
        }

        return $this->render('user/change_email.html.twig', [
            'email_form' => $form,
        ]);
    }

    /**
     * @param FormInterface<mixed> $form
     */
    private function validatePassword(FormInterface $form, string $passwordFieldName, User $user): void
    {
        if (!$form->isSubmitted()) {
            return;
        }

        /** @var string $password */
        $password = $form->get($passwordFieldName)->getData();

        if (!$this->passwordHasher->isPasswordValid($user, $password)) {
            $form->get($passwordFieldName)->addError(new FormError('Invalid password.'));
        }
    }

    /**
     * While reviews are an experimental feature, simply assign something random.
     */
    private function assignRandomNicknameIfMissingAndFlush(User $user): void
    {
        if ('' !== $user->getNickname()) {
            return;
        }

        $sets = [
            u('🔴🟡🟢🔵🟣⚫🟥🟨🟩🟦🟪⬛'),
            u('🍍🍎🥝🍅🍉🫑🍄‍🟫🍓🫐🍒🥕🥦'),
            u('🐶🐺🦊🦝🐱🦁🐯🐭🐻🐼🐮🐰'),
        ];

        usort($sets, static fn () => -1 + 2 * mt_rand(0, 1));

        $newNickname = $sets[0]->slice(mt_rand(0, 9), 1)
            .$sets[1]->slice(mt_rand(0, 9), 1)
            .$sets[2]->slice(mt_rand(0, 9), 1);

        $user->setNickname($newNickname);
        $this->entityManager->flush();
    }
}
