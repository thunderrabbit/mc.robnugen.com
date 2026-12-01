<?php

/**
 * This file tries to simplify knowing if user is logged in.
 *
 *
 */

namespace Auth;

class IsLoggedIn
{
    private int $who_is_logged_in = 0;

    private string $loggedInUsername = 'YUNOset?'; // default value, should be overwritten if user is logged in
    /**
     * A bcrypt hash at password_hash()'s default cost (12), checked when the
     * username does not exist so that a miss takes as long as a wrong
     * password. Its result is thrown away. Regenerate it if PHP's default
     * cost changes, or the two cases drift apart again.
     */
    private const string ABSENT_USER_HASH = '$2y$12$CNNMbz7HrYFfGv3BK2PH.uNFv1u/rjjvtBsMzzvkhF69Rvm14J8u6';

    private bool $was_throttled = false;

    public function __construct(
        private readonly \PDO $di_pdo,
        private readonly \Config $di_config,
        private readonly LoginThrottle $di_throttle,
    ) {
    }

    public function checkLogin(\Mlaphp\Request $mla_request): void
    {
        $found_user_id = 0;
        $cookie = $mla_request->cookie[CookieOptions::name($this->di_config->cookie_name)] ?? null;
        $username = $mla_request->post['username'] ?? null;
        $password = $mla_request->post['pass'] ?? null;
        if (is_string($cookie) && $cookie !== '') {
            $found_user_id = $this->getUserIdForCookieInDatabase(
                cookie: $cookie,
                ip_address: self::serverString('REMOTE_ADDR'),
                user_agent: self::serverString('HTTP_USER_AGENT')
            );
            if (empty($found_user_id)) {
                $this->killCookie();
                $this->who_is_logged_in = 0;
            } else {
                $this->who_is_logged_in = $found_user_id;
            }
        } elseif (is_string($username) && $username !== '' && is_string($password) && $password !== '') {
            // admit() counts this attempt as a failure before anything else, so
            // parallel guesses cannot slip past the limit together. A refused
            // attempt never has its password looked at.
            if (!$this->di_throttle->admit($username, self::serverString('REMOTE_ADDR'))) {
                $this->was_throttled = true;
                $found_user_id = 0;
            } else {
                $found_user_id = $this->checkPHPHashedPassword($username, $password);
            }
            if (empty($found_user_id)) {
                // The failure admit() recorded stands.
                $this->killCookie();        // bad login, so kill any cookie
                $this->who_is_logged_in = 0;
            } else {
                $this->di_throttle->clearFailures($username);
                $this->setAutoLoginCookie($found_user_id);
                $this->who_is_logged_in = $found_user_id;
            }
        }
        // set the session variable for username
        $this->setUsernameOfLoggedInID($this->who_is_logged_in);
    }

    /**
     * A $_SERVER entry as a string, or '' when it is absent or not a string.
     */
    private static function serverString(string $key): string
    {
        $value = $_SERVER[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    private function setUsernameOfLoggedInID(int $user_id): void
    {
        if ($user_id <= 0) {
            return;
        }
        // set the session variable for username
        $stmt = $this->di_pdo->prepare("SELECT `username` FROM `users` WHERE `user_id` = ? LIMIT 1");
        $stmt->execute([$user_id]);
        $username = $stmt->fetchColumn();

        if (is_string($username)) {
            $this->loggedInUsername = $username;
        }
    }

    /**
     * Was this request's password login refused for too many failures?
     */
    public function wasThrottled(): bool
    {
        return $this->was_throttled;
    }

    public function getLoggedInUsername(): string
    {
        return $this->loggedInUsername;
    }

    public function getUserRole(): string
    {
        if ($this->who_is_logged_in <= 0) {
            return '';
        }

        $stmt = $this->di_pdo->prepare("SELECT `role` FROM `users` WHERE `user_id` = ? LIMIT 1");
        $stmt->execute([$this->who_is_logged_in]);
        $role = $stmt->fetchColumn();

        return is_string($role) ? $role : '';
    }

    public function isAdmin(): bool
    {
        return $this->getUserRole() === 'admin';
    }
    private function setAutoLoginCookie(int $user_id): void
    {
        $cookie = \Utilities::randomString(32);

        $record = [
            'user_id' => $user_id,
            'cookie' => $cookie,
            'last_access' => date(format: "Y-m-d H:i:s"),
            'user_agent_md5' => md5(self::serverString('HTTP_USER_AGENT')),
            'ip_address' => \Auth\IPBin::ipToBinary(ip: self::serverString('REMOTE_ADDR'))
        ];

        // Insert using native PDO
        $stmt = $this->di_pdo->prepare("INSERT INTO `cookies` (`user_id`, `cookie`, `last_access`, `user_agent_md5`, `ip_address`) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(array_values($record));

        setcookie(
            CookieOptions::name($this->di_config->cookie_name),
            $cookie,
            CookieOptions::build(time() + $this->di_config->cookie_lifetime), // 30 days
        );
    }



    /**
     * @param string $username
     * @return array<mixed> The user_id and password_hash row, or [] when there is no such user
     */
    private function getIDandPHPHashedPasswordForUsername(string $username): array
    {
        // get password hash
        $stmt = $this->di_pdo->prepare("SELECT `user_id`, `password_hash` FROM `users` WHERE LOWER(`username`) = LOWER(?) LIMIT 1");
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : [];
    }
    /**
     * Looks up hashed password for username, and checks it against the password provided
     * @param string $username
     * @param string $password
     * @return int The user_id, or 0 when the password does not match
     */
    private function checkPHPHashedPassword(
        string $username,
        #[\SensitiveParameter] string $password
    ): int {
        // get password hash
        $user_id_and_hash_array = $this->getIDandPHPHashedPasswordForUsername($username);
        $hashed_password = $user_id_and_hash_array['password_hash'] ?? null;
        if (!is_string($hashed_password)) {
            // No such user. Answering at once would tell a guesser so: a real
            // username costs a bcrypt check, a made-up one would cost nothing,
            // and the difference shows on a stopwatch whatever the page says.
            password_verify($password, self::ABSENT_USER_HASH);
            return 0;
        }
        if (password_verify($password, $hashed_password)) {
            // password is correct, so this user_id has logged in properly
            $user_id = $user_id_and_hash_array['user_id'] ?? 0;
            if (!is_numeric($user_id)) {
                return 0;
            }
            // The one moment the plain password is in hand: if the stored hash is
            // weaker than password_hash() makes today (an older cost), replace it.
            if (password_needs_rehash($hashed_password, PASSWORD_DEFAULT)) {
                new \Database\PasswordRepository($this->di_pdo)->updatePasswordHash(
                    (int) $user_id,
                    password_hash($password, PASSWORD_DEFAULT),
                );
            }
            return (int) $user_id;
        }

        return 0;
    }


    private function getUserIdForCookieInDatabase(
        #[\SensitiveParameter]
        string $cookie,
        string $ip_address,
        string $user_agent
    ): int {
        $varbinary_ip = \Auth\IPBin::ipToBinary($ip_address);
        $stmt = $this->di_pdo->prepare("SELECT `user_id` FROM `cookies` WHERE `cookie` = ? AND `ip_address` = ? AND `user_agent_md5` = ? LIMIT 1");
        $stmt->execute([$cookie, $varbinary_ip, md5($user_agent)]);
        $user_id = $stmt->fetchColumn();

        if (is_numeric($user_id)) {
            return (int) $user_id;
        } else {
            return 0;
        }
    }
    public function isLoggedIn(): bool
    {
        return $this->who_is_logged_in > 0;
    }

    public function loggedInID(): int
    {
        return $this->who_is_logged_in;
    }


    public function logout(): void
    {
        $this->who_is_logged_in = 0;
        $this->killCookie();
        session_destroy();
        Session::start();
        session_regenerate_id();
    }

    private function killCookie(): void
    {
        setcookie(
            CookieOptions::name($this->di_config->cookie_name),
            '',
            CookieOptions::build(time() - 3600),
        );
        $this->who_is_logged_in = 0;
    }
}
