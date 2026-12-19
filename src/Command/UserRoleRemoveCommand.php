<?php

declare(strict_types=1);

namespace App\Command;

use App\Security\Role;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

#[AsCommand('app:user:role:remove')]
class UserRoleRemoveCommand extends UserCommand // TODO: QoL https://symfony.com/blog/new-in-symfony-8-2-console-sub-commands
{
    public function __invoke(#[Argument] string $email, #[Argument] Role $role): int
    {
        $this->findUserByEmail($email)->removeRole($role);
        $this->entityManager->flush();

        return Command::SUCCESS;
    }
}
