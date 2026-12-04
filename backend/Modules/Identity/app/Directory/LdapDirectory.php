<?php

declare(strict_types=1);

namespace Modules\Identity\Directory;

use LdapRecord\Container;
use LdapRecord\LdapRecordException;
use LdapRecord\Models\ActiveDirectory\User as DirectoryEntry;
use LdapRecord\Query\Model\Builder;
use Modules\Identity\Directory\Exceptions\DirectoryUnreachable;

final class LdapDirectory implements DirectoryInterface
{
    private const ACCOUNT_DISABLED_BIT = 2;

    public function __construct(
        private readonly bool $enabled,
        private readonly string $connection,
    ) {}

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function findByIdentifier(string $identifier): ?DirectoryUser
    {
        $this->guardEnabled();

        $identifier = mb_strtolower(trim($identifier));

        if ($identifier === '') {
            return null;
        }

        $entry = $this->search($identifier);

        return $entry instanceof DirectoryEntry ? $this->toDirectoryUser($entry) : null;
    }

    public function attempt(DirectoryUser $user, string $password): bool
    {
        $this->guardEnabled();

        if ($password === '') {
            return false;
        }

        try {
            return Container::getConnection($this->connection)
                ->auth()
                ->attempt($user->distinguishedName, $password);
        } catch (LdapRecordException $exception) {
            throw DirectoryUnreachable::from($exception);
        }
    }

    private function search(string $identifier): ?DirectoryEntry
    {
        $local = $this->localPart($identifier);

        try {
            $entry = DirectoryEntry::on($this->connection)
                ->whereEquals('objectclass', 'user')
                ->whereEquals('objectcategory', 'person')
                ->orFilter(static function (Builder $query) use ($identifier, $local): void {
                    $query->whereEquals('mail', $identifier)
                        ->whereEquals('userprincipalname', $identifier)
                        ->whereEquals('samaccountname', $local)
                        ->whereEquals('mailnickname', $local);
                })
                ->first();
        } catch (LdapRecordException $exception) {
            throw DirectoryUnreachable::from($exception);
        }

        return $entry instanceof DirectoryEntry ? $entry : null;
    }

    private function toDirectoryUser(DirectoryEntry $entry): DirectoryUser
    {
        return new DirectoryUser(
            distinguishedName: (string) $entry->getDn(),
            externalId: (string) $entry->getConvertedGuid(),
            username: (string) $entry->getFirstAttribute('samaccountname'),
            name: $this->displayName($entry),
            email: $this->attribute($entry, 'mail'),
            department: $this->attribute($entry, 'department'),
            title: $this->attribute($entry, 'title'),
            isEnabled: $this->isAccountEnabled($entry),
        );
    }

    private function displayName(DirectoryEntry $entry): string
    {
        return $this->attribute($entry, 'displayname')
            ?? $this->attribute($entry, 'cn')
            ?? (string) $entry->getFirstAttribute('samaccountname');
    }

    private function attribute(DirectoryEntry $entry, string $name): ?string
    {
        $value = $entry->getFirstAttribute($name);

        if (! is_string($value)) {
            return null;
        }

        return trim($value) === '' ? null : trim($value);
    }

    private function isAccountEnabled(DirectoryEntry $entry): bool
    {
        $control = $entry->getFirstAttribute('useraccountcontrol');

        if ($control === null) {
            return true;
        }

        return ((int) $control & self::ACCOUNT_DISABLED_BIT) === 0;
    }

    private function localPart(string $identifier): string
    {
        $position = mb_strpos($identifier, '@');

        return $position === false ? $identifier : mb_substr($identifier, 0, $position);
    }

    private function guardEnabled(): void
    {
        if (! $this->enabled) {
            throw DirectoryUnreachable::disabled();
        }
    }
}
