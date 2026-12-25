<?php

declare(strict_types=1);

/**
 * Clef nuage_dsfr.force_idp : refuse la connexion sans mot de passe
 * (WebAuthn) et l'enregistrement d'une clef, pour que l'usager passe par le
 * fournisseur d'identité.
 *
 * Le réglage natif auth.webauthn.enabled ne retire que le bouton et la
 * section des paramètres : les routes répondent encore. Elles sont refusées
 * ici, retrait d'une clef excepté. Enregistré pour toutes les applications,
 * et seulement si la clef est posée (Application::register).
 */

namespace OCA\NuageDsfr\Middleware;

use OCA\NuageDsfr\Exception\PasswordlessRefusedException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Middleware;

class ForceIdpMiddleware extends Middleware {
	/** Par leur nom : ces contrôleurs n'ont pas d'interface publique. */
	private const REFUSED = [
		'OC\Core\Controller\WebAuthnController' => ['startAuthentication', 'finishAuthentication'],
		'OCA\Settings\Controller\WebAuthnController' => ['startRegistration', 'finishRegistration'],
	];

	#[\Override]
	public function beforeController(Controller $controller, string $methodName): void {
		if (in_array($methodName, self::REFUSED[$controller::class] ?? [], true)) {
			throw new PasswordlessRefusedException();
		}
	}

	#[\Override]
	public function afterException(Controller $controller, string $methodName, \Exception $exception): Response {
		if ($exception instanceof PasswordlessRefusedException) {
			return new JSONResponse([], Http::STATUS_FORBIDDEN);
		}
		throw $exception;
	}
}
