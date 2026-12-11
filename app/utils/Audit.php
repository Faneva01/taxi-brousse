<?php

namespace app\utils;

use Flight;

/**
 * Journal des actions sensibles.
 * Jamais de mot de passe ni de jeton dans $details.
 */
class Audit
{
	/** Action => libellé. */
	public const ACTIONS = [
		'connexion.echec'           => 'Connexion échouée',
		'connexion.reussie'         => 'Connexion réussie',
		'mot_de_passe.modification' => 'Mot de passe modifié',
		'mot_de_passe.reinitialisation' => 'Mot de passe réinitialisé',
		'email.modification'        => 'Adresse e-mail modifiée',
		'utilisateur.role'          => 'Rôle modifié',
		'client.suppression'        => 'Client supprimé',
		'trajet.suppression'        => 'Trajet supprimé',
		'reservation.suppression'   => 'Réservation supprimée',
		'corbeille.restauration'    => 'Élément restauré',
		'corbeille.suppression_definitive' => 'Suppression définitive',
	];

	public static function log(string $action, ?string $targetType = null, ?int $targetId = null, ?string $details = null, ?array $actor = null): void
	{
		// Auteur : la personne connectée, sauf si $actor est donné
		$actor ??= Auth::user();

		Flight::db()->runQuery(
			'INSERT INTO audit_logs (id_user, user_label, action, cible_type, cible_id, details, ip) VALUES (?, ?, ?, ?, ?, ?, ?)',
			[
				$actor['id'] ?? null,
				$actor !== null ? trim(($actor['prenom'] ?? '') . ' ' . ($actor['nom'] ?? '')) . ' <' . ($actor['email'] ?? '') . '>' : null,
				$action,
				$targetType,
				$targetId,
				$details !== null ? mb_substr($details, 0, 255) : null,
				Flight::request()->ip,
			]
		);
	}
}
