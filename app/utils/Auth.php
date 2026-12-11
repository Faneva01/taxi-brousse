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
		'trajets.supprimer' => [self::GESTIONNAIRE, self::ADMIN],
		// Réservations : chaque employé voit et modifie les siennes ; le gestionnaire voit tout
		'reservations.voir'     => [self::UTILISATEUR, self::GESTIONNAIRE, self::ADMIN],
		'reservations.creer'    => [self::UTILISATEUR, self::GESTIONNAIRE, self::ADMIN],
		'reservations.toutes'   => [self::GESTIONNAIRE, self::ADMIN],
		'reservations.terminer' => [self::GESTIONNAIRE, self::ADMIN],
		'reservations.annuler'  => [self::GESTIONNAIRE, self::ADMIN],
		'reservations.supprimer' => [self::GESTIONNAIRE, self::ADMIN],
		// Corbeille : restauration et suppression définitive
		'corbeille'             => [self::ADMIN],
	];

	/** Utilisateur connecté, ou null. */
	public static function user(): ?array
	{
		return $_SESSION['user'] ?? null;
	}

	/** Identifiant de l'utilisateur connecté, ou null. */
	public static function id(): ?int
	{
		return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
	}

	/** Vrai si l'utilisateur connecté a le droit de faire cette action. Action inconnue = refusée. */
	public static function can(string $action): bool
	{
		$role = self::user()['role'] ?? null;

		return $role !== null && in_array($role, self::PERMISSIONS[$action] ?? [], true);
	}
}
