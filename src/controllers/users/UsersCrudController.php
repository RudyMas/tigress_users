<?php

namespace Controller\users;

use JetBrains\PhpStorm\NoReturn;
use Repository\SystemRightsRepo;
use Repository\UsersRightsRepo;
use Repository\UsersRepo;
use Throwable;
use Tigress\Controller;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

/**
 * Class UsersCrudController (PHP version 8.6)
 *
 * @author Rudy Mas <rudy.mas@rudymas.be>
 * @copyright 2025-2026 Rudy Mas (https://www.rudymas.be)
 * @license Apache License 2.0 (https://www.apache.org/licenses/LICENSE-2.0)
 * @version 2026.11.26.0
 * @package Tigress\Users
 */
class UsersCrudController extends Controller
{
    public function __construct()
    {
        TRANSLATIONS->load(SYSTEM_ROOT . '/vendor/tigress/users/translations/translations.json');
    }

    /**
     * Get all active users
     *
     * @param array $args
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function getUsers(array $args): void
    {
        if (RIGHTS->checkRights() === false) {
            TWIG->render(null, [], 'DT');
            exit;
        }

        $active = ($args['show'] == 'active') ? 1 : 0;

        $users = new UsersRepo();

        if ($_SESSION['user']['access_level'] < 100) {
            $usersData = $users->getAll(null, "active = {$active} AND access_level < 100");
        } else {
            $usersData = $users->getAll(null , "active = {$active}");
        }

        $userRights = new UsersRightsRepo();
        $userRights->loadAll('id');

        foreach ($usersData as &$user) {
            $user->access_level_name = $userRights->get($user->access_level)->name ?? __('Information not available');
        }

        TWIG->render(null, $usersData, 'DT');
    }

    /**
     * Save user
     *
     * @return void
     * @throws Throwable
     */
    #[NoReturn] public function saveUser(): void
    {
        $this->checkRights('write');

        $users = new UsersRepo();
        $users->loadById($_POST['id']);
        $user = $users->current();
        $user->updateByPost($_POST);
        $users->save($user);

        if (isset($_POST['save_default'])) {
            $systemRights = new SystemRightsRepo();
            $systemRights->updateRightsUser('home/tiles.json', $_POST['id'], $_POST['access_level']);
        }

        $_SESSION['success'] = __('User successfully saved.');
        TWIG->redirect('/users');
    }

    /**
     * Save user rights
     *
     * @param array $args
     * @return void
     * @throws Throwable
     */
    #[NoReturn] public function saveUserRights(array $args): void
    {
        $this->checkRights('write');

        $systemRights = new SystemRightsRepo();

        if (isset($_POST['rights'])) {
            foreach ($_POST['rights'] as $tool => $data) {
                $access = $data['access'] ?? 0;
                $read = $data['read'] ?? 0;
                $write = $data['write'] ?? 0;
                $delete = $data['delete'] ?? 0;

                if ($access == 0 && $read == 0 && $write == 0 && $delete == 0) {
                    $systemRights->deleteByPrimaryKey([
                        'user_id' => $_POST['id'],
                        'tool' => $tool
                    ]);
                } else {
                    $systemRights->reset();
                    $systemRights->loadByWhere([
                        'user_id' => (int)$_POST['id'],
                        'tool' => $tool
                    ]);
                    if ($systemRights->isEmpty()) {
                        $systemRights->new();
                    }
                    $systemRight = $systemRights->current();
                    $systemRight->user_id = (int)$_POST['id'];
                    $systemRight->tool = $tool;
                    $systemRight->access = (int)$access;
                    $systemRight->read = (int)$read;
                    $systemRight->write = (int)$write;
                    $systemRight->delete = (int)$delete;
                    $systemRights->save($systemRight);
                }
            }
        }

        $_SESSION['success'] = __('Rights successfully saved.');
        TWIG->redirect('/users');
    }

    /**
     * Delete user
     *
     * @return void
     * @throws Throwable
     */
    #[NoReturn] public function deleteUser(): void
    {
        $this->checkRights('delete');

        $users = new UsersRepo();
        $users->deleteById($_POST['DeleteUser']);

        $_SESSION['success'] = __('User successfully archived.');
        TWIG->redirect('/users');
    }

    /**
     * Undelete user
     *
     * @return void
     * @throws Throwable
     */
    #[NoReturn] public function undeleteUser(): void
    {
        $this->checkRights('delete');

        $users = new UsersRepo();
        $users->undeleteById((int)$_POST['RestoreUser']);

        $_SESSION['success'] = __('User successfully restored.');
        TWIG->redirect('/users?show=archive');
    }
}