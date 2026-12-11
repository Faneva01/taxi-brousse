<?php

namespace app\utils;

/** Droits par rôle. */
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
		// Réservations
		'reservations.voir'     => [self::UTILISATEUR, self::GESTIONNAIRE, self::ADMIN],
		'reservations.creer'    => [self::UTILISATEUR, self::GESTIONNAIRE, self::ADMIN],
		'reservations.toutes'   => [self::GESTIONNAIRE, self::ADMIN],
		'reservations.terminer' => [self::GESTIONNAIRE, self::ADMIN],
		'reservations.annuler'  => [self::GESTIONNAIRE, self::ADMIN],
		'reservations.supprimer' => [self::GESTIONNAIRE, self::ADMIN],
		// Corbeille
		'corbeille'             => [self::ADMIN],
		// Administration
		'utilisateurs'          => [self::ADMIN],
		'journal'               => [self::ADMIN],
	];

	/** Actions permises sans email vérifié. */
	private const READ_ONLY = ['clients.voir', 'trajets.voir', 'reservations.voir', 'reservations.toutes'];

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

	/** Vrai si l'email est vérifié. */
	public static function verified(): bool
	{
		return !empty($_SESSION['user']['verified']);
	}

	/** Vrai si l'utilisateur peut faire cette action. */
	public static function can(string $action): bool
	{
		return self::roleAllows($action) && (self::verified() || in_array($action, self::READ_ONLY, true));
	}

	/** Vrai si le rôle permet l'action. */
	public static function roleAllows(string $action): bool
	{
		$role = self::user()['role'] ?? null;

		return $role !== null && in_array($role, self::PERMISSIONS[$action] ?? [], true);
	}

	/** Enregistre l'utilisateur en session. */
	public static function login(array $user): void
	{
		$_SESSION['user'] = [
			'id'       => (int) $user['id'],
			'nom'      => $user['nom'],
			'prenom'   => $user['prenom'],
			'email'    => $user['email'],
			'role'     => $user['role'],
			'verified' => $user['email_verified_at'] !== null,
			// Préférences (absentes à la connexion : relues à la page suivante)
			'langue'        => $user['langue'] ?? Lang::DEFAUT,
			'notifications' => (bool) ($user['notifications'] ?? true),
		];
	}
}
