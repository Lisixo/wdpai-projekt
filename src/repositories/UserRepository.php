<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use DateTimeImmutable;
use PDO;

final class UserRepository extends BaseRepository
{
    public function __construct(private PDO $database)
    {
    }

    /** @return list<User> */
    public function findAll(): array
    {
        $statement = $this->database->query(
            'SELECT user_id, firstname, lastname, created_at, updated_at, last_seen_at, ip_address, avatar
             FROM users
             ORDER BY created_at DESC'
        );

        $users = [];
        foreach ($statement->fetchAll() as $row) {
            $users[] = $this->mapRowToUser($row);
        }

        return $users;
    }

    public function find(string $userId): ?User
    {
        $statement = $this->database->prepare(
            'SELECT user_id, firstname, lastname, created_at, updated_at, last_seen_at, ip_address, avatar
             FROM users
             WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToUser($row);
    }

    public function save(User $user): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO users (firstname, lastname, last_seen_at, ip_address, avatar)
             VALUES (:firstname, :lastname, :last_seen_at, :ip_address, :avatar)
             RETURNING user_id'
        );
        $statement->execute([
            'firstname' => $user->getFirstname(),
            'lastname' => $user->getLastname(),
            'last_seen_at' => $user->getLastSeenAt()?->format('Y-m-d H:i:s'),
            'ip_address' => $user->getIpAddress(),
            'avatar' => $user->getAvatar(),
        ]);

        $user->setUserId((string) $statement->fetchColumn());
    }

    public function update(User $user): void
    {
        if ($user->getUserId() === null) {
            throw new \InvalidArgumentException('Nie można zaktualizować użytkownika bez userId.');
        }

        $statement = $this->database->prepare(
            'UPDATE users
             SET firstname = :firstname,
                 lastname = :lastname,
                 last_seen_at = :last_seen_at,
                 ip_address = :ip_address,
                 avatar = :avatar,
                 updated_at = CURRENT_TIMESTAMP
             WHERE user_id = :user_id'
        );
        $statement->execute([
            'user_id' => $user->getUserId(),
            'firstname' => $user->getFirstname(),
            'lastname' => $user->getLastname(),
            'last_seen_at' => $user->getLastSeenAt()?->format('Y-m-d H:i:s'),
            'ip_address' => $user->getIpAddress(),
            'avatar' => $user->getAvatar(),
        ]);
    }

    public function delete(string $userId): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM users WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
    }

    /** @param array<string, mixed> $row */
    private function mapRowToUser(array $row): User
    {
        return new User(
            (string) $row['user_id'],
            (string) $row['firstname'],
            (string) $row['lastname'],
            $row['created_at'] === null ? null : new DateTimeImmutable((string) $row['created_at']),
            $row['updated_at'] === null ? null : new DateTimeImmutable((string) $row['updated_at']),
            $row['last_seen_at'] === null ? null : new DateTimeImmutable((string) $row['last_seen_at']),
            $row['ip_address'] === null ? null : (string) $row['ip_address'],
            $row['avatar'] === null ? null : (string) $row['avatar'],
        );
    }
}
