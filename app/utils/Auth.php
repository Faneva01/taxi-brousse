<?php

namespace app\utils;

/**
 * Droits par rôle : un seul endroit, utilisé par les routes (RoleMiddleware) et par les vues (boutons).
 * Reprend le tableau « Droits par rôle » de l'étape 4.
 */
class Auth
{
	public const ADMIN        = 'administrateur';
	public const GESTIONNAIRE = 'gestionnaire';
	public const UTILISATEUR  = 'utilisateur';

	/** action => rôles autorisés */
	private const PERMISSIONS = [
		'clients.voir'      => [self::UTILISATEUR, self::GESTIONNAIRE, self::ADMIN],
		'clients.creer'     => [self::UTILISATEUR, self::GESTIONNAIRE, self::ADMIN],
		'clients.modifier'  => [self::UTILISATEUR, self::GESTIONNAIRE, self::ADMIN],
		'clients.supprimer' => [self::GESTIONNAIRE, self::ADMIN],
		'trajets.voir'      => [self::UTILISATEUR, self::GESTIONNAIRE, self::ADMIN],
		'trajets.creer'     => [self::GESTIONNAIRE, self::ADMIN],
		'trajets.modifier'  => [self::GESTIONNAIRE, self::ADMIN],
	];

	/** Utilisateur connecté, ou null. */
	public static function user(): ?array
	{
		return $_SESSION['user'] ?? null;
	}

	/** Vrai si l'utilisateur connecté a le droit de faire cette action. Action inconnue = refusée. */
	public static function can(string $action): bool
	{
		$role = self::user()['role'] ?? null;

		return $role !== null && in_array($role, self::PERMISSIONS[$action] ?? [], true);
	}
}
