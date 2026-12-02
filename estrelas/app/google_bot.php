<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
require_once __DIR__.'/fingerprint.php';
require_once __DIR__.'/ProxyManager.php';
require_once __DIR__.'/../vendor/autoload.php';

use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Page;

/**
 * Publica avaliação usando a digital fixa do perfil e sessão persistente.
 * Os seletores são PT-BR e dependem do DOM atual do Google.
 */
final class GoogleBot {
    public function __construct(
        private int $orgId,
        private string $chromeBin = '/usr/bin/google-chrome'
    ) {}

    public function submitReview(int $profileId, string $url, int $rating, string $body): array {
        $fp = fingerprint_get($profileId, $this->orgId);
        if (!$fp) return ['status' => 'error', 'message' => 'Perfil sem impressão digital.'];

        $dir = dirname(__DIR__).'/storage/profiles/'.$this->orgId.'-'.$profileId;
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            return ['status' => 'error', 'message' => 'Não foi possível criar o diretório de perfil.'];
        }

        $proxy = (new ProxyManager($this->orgId))->pick();

        $flags = [
            '--user-data-dir='.$dir,
            '--lang=pt-BR',
            '--disable-blink-features=AutomationControlled',
        ];
        if ($proxy) {
            // Autenticação de proxy exige extensão; aqui só host:porta.
            $flags[] = '--proxy-server='.$proxy['ip'].':'.$proxy['port'];
        }

        $browser = (new BrowserFactory($this->chromeBin))->createBrowser([
            'headless' => false,
            'userAgent' => $fp['user_agent'],
            'windowSize' => [(int)$fp['screen_w'], (int)$fp['screen_h']],
            'customFlags' => $flags,
        ]);

        try {
            $page = $browser->createPage();
            $page->setUserAgent($fp['user_agent']);
            $page->setDeviceMetricsOverride(
                (int)$fp['viewport_w'], (int)$fp['viewport_h'], (float)$fp['pixel_ratio'], true
            );
            $page->evaluate($this->spoofScript($fp));

            $page->navigate($url)->waitForNavigation(Page::LOAD, 30000);
            usleep(random_int(1800, 4200) * 1000);

            $page->evaluate(sprintf(
                'document.querySelector(\'button[aria-label="%d estrelas"]\')?.click()', $rating
            ));
            usleep(random_int(700, 1500) * 1000);

            $page->evaluate('document.querySelector("textarea")?.focus()');
            $page->keyboard()->typeText($body, random_int(45, 130));
            usleep(random_int(1200, 3000) * 1000);

            $page->evaluate('document.querySelector("button[type=submit]")?.click()');
            usleep(random_int(1500, 3000) * 1000);

            return ['status' => 'success', 'message' => 'Fluxo concluído. Confira visualmente.'];
        } catch (Throwable $e) {
            error_log('google_bot: '.$e->getMessage());
            return ['status' => 'error', 'message' => $e->getMessage()];
        } finally {
            try { $browser->close(); } catch (Throwable) {}
        }
    }

    /** Sobrescreve canvas/WebGL com a identidade fixa. value, não getter. */
    private function spoofScript(array $fp): string {
        return sprintf(
            'Object.defineProperty(HTMLCanvasElement.prototype, "toDataURL",
                { value: function () { return %s; }, configurable: true });
             Object.defineProperty(navigator, "platform", { get: () => %s });
             Object.defineProperty(navigator, "hardwareConcurrency", { get: () => %d });
             Object.defineProperty(navigator, "languages", { get: () => ["pt-BR", "pt"] });',
            json_encode('data:image/png;base64,'.$fp['canvas_hash']),
            json_encode($fp['platform']),
            (int)$fp['hardware_concurrency']
        );
    }
}
