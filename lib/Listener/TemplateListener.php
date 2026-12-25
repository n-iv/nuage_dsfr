<?php

declare(strict_types=1);

/**
 * Injection des ressources DSFR :
 *  - CSS partout (mire de connexion comprise : les règles y sont scopées
 *    body#body-login, sans effet ailleurs) ;
 *  - JS structurel en session et sur les pages publiques (partages) :
 *    bloc-marque + intitulé de service partout où un #nextcloud existe ;
 *    la nav textuelle (rangée 2) ne se construit que si un menu
 *    d'applications est présent, donc jamais côté public (fail-open).
 *    La mire, elle, n'a ni menu ni bloc-marque à transformer : CSS seul.
 *
 * Le versioning de l'app (info.xml) sert de cache-busting : chaque bump de
 * version invalide les URL css/js chez les clients.
 */

namespace OCA\NuageDsfr\Listener;

use OCA\NuageDsfr\AppInfo\Application;
use OCP\AppFramework\Http\Events\BeforeLoginTemplateRenderedEvent;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\Defaults;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IConfig;
use OCP\IInitialStateService;
use OCP\IURLGenerator;
use OCP\Util;

/**
 * @template-implements IEventListener<BeforeTemplateRenderedEvent|BeforeLoginTemplateRenderedEvent>
 */
class TemplateListener implements IEventListener {
	public function __construct(
		private IConfig $config,
		private IURLGenerator $urlGenerator,
		private Defaults $defaults,
		private IInitialStateService $initialState,
	) {
	}

	public function handle(Event $event): void {
		if ($event instanceof BeforeLoginTemplateRenderedEvent) {
			$this->addFonts();
			Util::addStyle(Application::APP_ID, 'dsfr');
			if ($this->config->getSystemValueBool('nuage_dsfr.force_idp', false)) {
				$this->initialState->provideInitialState('core', 'webauthn-available', false);
			}
			return;
		}

		if ($event instanceof BeforeTemplateRenderedEvent) {
			$this->addFonts();
			Util::addStyle(Application::APP_ID, 'dsfr');
			$this->addNavigationExclusions();
			$this->addScriptSettings();
			$this->addEarlyScript();
			if ($event->isLoggedIn() && $this->config->getSystemValueBool('nuage_dsfr.masquages', false)) {
				// Masquages d'interface, sur demande de l'instance : en
				// session uniquement, leurs cibles (paramètres, corbeille)
				// n'existent pas sur les pages publiques.
				Util::addStyle(Application::APP_ID, 'functional');
			}
			if ($event->isLoggedIn()) {
				$this->removeForcedSettings();
			}
		}
	}

	/**
	 * Paramètres personnels rendus sans objet par les clefs force_idp et
	 * force_dsfr. L'état initial du serveur est réécrit après lui (l'événement
	 * suit le contrôleur) : Apparence retire alors d'elle-même la couleur et
	 * l'arrière-plan. Elle met à leur place un avis (« La personnalisation a
	 * été désactivée par votre administrateur »), sans intérêt pour l'usager.
	 * La section des clefs d'accès n'a pas d'état équivalent.
	 * Sélecteurs sans « > », addHeader l'échapperait.
	 */
	private function removeForcedSettings(): void {
		if ($this->config->getSystemValueBool('nuage_dsfr.force_dsfr', false)) {
			$this->initialState->provideInitialState('theming', 'isUserThemingDisabled', true);
			Util::addHeader('style', [], '#settings-personal-theming .theming~.notecard{display:none!important}');
		}
		if ($this->config->getSystemValueBool('nuage_dsfr.force_idp', false)) {
			Util::addHeader('style', [], '#security-webauthn{display:none!important}');
		}
	}

	/**
	 * Applications qui restent actives sans figurer au menu, par leur
	 * identifiant (clef nuage_dsfr.navigation_exclue) : masquées dans la nav
	 * textuelle comme dans le menu d'origine, qui reste si elle échoue.
	 * Sélecteur sans guillemets, addHeader les échapperait.
	 */
	private function addNavigationExclusions(): void {
		$css = '';
		foreach ((array)$this->config->getSystemValue('nuage_dsfr.navigation_exclue', []) as $app) {
			$href = '[href*=\\/apps\\/' . preg_replace('/[^a-z0-9_]/', '', (string)$app) . '\\/]';
			$css .= '.dsfr-nav a' . $href . ',.app-menu a' . $href . '{display:none!important}';
		}
		if ($css !== '') {
			Util::addHeader('style', [], $css);
		}
	}

	/**
	 * Réglages du script, dans un <meta> placé avant lui : il s'exécute
	 * pendant l'analyse du document, avant tout état initial.
	 */
	private function addScriptSettings(): void {
		Util::addHeader('meta', [
			'name' => 'nuage-dsfr',
			'content' => json_encode([
				'service' => $this->defaults->getName(),
				'racine' => $this->urlGenerator->getWebroot(),
				'intitule' => array_values((array)$this->config->getSystemValue('nuage_dsfr.intitule', [])),
			], JSON_UNESCAPED_UNICODE),
		]);
	}

	/**
	 * dsfr-header.js en <script async> depuis le <head>, plutôt que via
	 * Util::addScript : la file addScript est différée et s'exécute APRÈS
	 * les bundles Vue (plusieurs centaines de ms), laissant l'en-tête à
	 * moitié vide entre deux pages. En async, le script (petit, en cache)
	 * s'exécute pendant l'analyse du document et construit bloc-marque,
	 * intitulé et nav dès l'apparition de #header. La CSP des pages
	 * applicatives contient 'strict-dynamic' : 'self' y est ignoré, le
	 * NONCE est indispensable (vérifié : sans lui, script bloqué). Le
	 * gestionnaire de nonce n'a pas d'API publique [VERIF] : repli
	 * fail-open sur la file addScript (différée, plus tardive) si la
	 * classe privée bouge. Le ?v= reprend le cache-busting par version
	 * d'app d'addScript.
	 */
	private function addEarlyScript(): void {
		try {
			$nonce = \OCP\Server::get(\OC\Security\CSP\ContentSecurityPolicyNonceManager::class)
				->getNonce();
			$version = \OCP\Server::get(\OCP\App\IAppManager::class)
				->getAppVersion(Application::APP_ID);
			$url = \OCP\Server::get(\OCP\IURLGenerator::class)
				->linkTo(Application::APP_ID, 'js/dsfr-header.js') . '?v=' . urlencode($version);
			Util::addHeader('script', [
				'src' => $url,
				'async' => 'async',
				'nonce' => $nonce,
			], '');
		} catch (\Throwable $e) {
			Util::addScript(Application::APP_ID, 'dsfr-header');
		}
	}

	/**
	 * Marianne, déclarée et préchargée depuis le thème serveur de l'instance
	 * (clef theme de config.php) : la police est réservée à l'État, l'app ne
	 * la fournit pas. Sans thème, la pile de repli de dsfr.css s'applique.
	 * Pas de guillemets dans la feuille, addHeader les échapperait.
	 */
	private function addFonts(): void {
		$theme = $this->config->getSystemValueString('theme');
		if ($theme === '') {
			return;
		}
		$base = $this->urlGenerator->getWebroot() . '/themes/' . rawurlencode($theme) . '/fonts/';
		$css = '';
		foreach (['Marianne-Regular' => 400, 'Marianne-Medium' => 500, 'Marianne-Bold' => 700] as $font => $weight) {
			$url = $base . $font . '.woff2';
			Util::addHeader('link', [
				'rel' => 'preload',
				'href' => $url,
				'as' => 'font',
				'type' => 'font/woff2',
				'crossorigin' => 'anonymous',
			]);
			$css .= '@font-face{font-family:Marianne;src:url(' . $url . ');font-weight:' . $weight . ';font-style:normal;font-display:swap}';
		}
		Util::addHeader('style', [], $css);
	}
}
