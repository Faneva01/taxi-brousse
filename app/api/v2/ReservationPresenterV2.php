<?php

namespace app\api\v2;

/** Transforme les lignes de la base au format JSON de la v2. */
class ReservationPresenterV2
{
	private const DEVISE = 'MGA';

	/** Réservation issue de OrderModel::search() ou OrderModel::find(). */
	public static function presenter(array $o): array
	{
		return [
			'id'                => (int) $o['id'],
			'reference'         => $o['reference'],
			'id_customer'       => (int) $o['id_customer'],
			'client_nom'        => $o['client_nom'],
			'client_prenom'     => $o['client_prenom'],
			'id_user'           => (int) $o['id_user'],
			'saisi_par'         => $o['saisi_par'],
			'id_statut'         => (int) $o['id_statut'],
			'date_heure_depart' => $o['date_depart'],
			'montant'           => ['valeur' => (int) $o['total'], 'devise' => self::DEVISE],
		];
	}

	/** Ligne issue de OrderModel::lines(). */
	public static function ligne(array $l): array
	{
		return [
			'id'            => (int) $l['id'],
			'id_product'    => (int) $l['id_product'],
			'code'          => $l['code'],
			'ville_depart'  => $l['ville_depart'],
			'ville_arrivee' => $l['ville_arrivee'],
			'categorie'     => $l['categorie'],
			'quantite'      => (int) $l['quantite'],
			'prix_unitaire' => (int) $l['prix_unitaire'],
			'sous_total'    => (int) $l['sous_total'],
		];
	}
}
