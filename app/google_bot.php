<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
require_once __DIR__.'/fingerprint.php';
require_once __DIR__.'/ProxyManager.php';
require_once __DIR__.'/../vendor/autoload.php';

use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Page;

final class GoogleBot {
    public function __construct(private int $orgId, private string $chromeBin = '/usr/bin/google-chrome') {}

    private function open(array $fp, ?array $proxy): \HeadlessChromium\Browser {
        $dir = dirname(__DIR__).'/storage/profiles/'.$this->orgId.'-'.(int)$fp['profile_id'];
        if (!is_dir($dir)) mkdir($dir, 0700, true);

        $flags = ['--user-data-dir='.$dir,'--lang=pt-BR','--disable-blink-features=AutomationControlled','--no-first-run','--no-default-browser-check'];
        if ($proxy) {
            $flags[] = '--proxy-server='.$proxy['ip'].':'.$proxy['port'];
            if (($proxy['username'] ?? '') !== '') {
                $ext = $this->proxyExtension($dir,$proxy);
                $flags[] = '--load-extension='.$ext;
                $flags[] = '--disable-extensions-except='.$ext;
            }
        }

        return (new BrowserFactory($this->chromeBin))->createBrowser([
            'headless' => false,
            'userAgent' => (string)$fp['user_agent'],
            'windowSize' => [(int)$fp['screen_w'],(int)$fp['screen_h']],
            'customFlags' => $flags,
        ]);
    }

    private function proxyExtension(string $dir, array $p): string {
        $ext = $dir.'/ext';
        if (!is_dir($ext)) mkdir($ext, 0700, true);
        file_put_contents($ext.'/manifest.json', json_encode([
            'manifest_version'=>3,'name'=>'auth','version'=>'1',
            'permissions'=>['webRequest','webRequestAuthProvider'],
            'host_permissions'=>['<all_urls>'],
            'background'=>['service_worker'=>'bg.js'],
        ]));
        file_put_contents($ext.'/bg.js', sprintf(
            'chrome.webRequest.onAuthRequired.addListener(()=>({authCredentials:{username:%s,password:%s}}),{urls:["<all_urls>"]},["asyncBlocking"]);',
            json_encode((string)$p['username']), json_encode((string)$p['password'])
        ));
        return $ext;
    }

    private function j(string $v): string { return (string)json_encode($v, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE); }

    private function spoofScript(array $fp): string {
        $canvas = $this->j((string)($fp['canvas_data'] ?? ''));
        $vendor = $this->j((string)$fp['webgl_vendor']);
        $renderer = $this->j((string)$fp['webgl_renderer']);
        $platform = $this->j((string)$fp['platform']);
        $cores = (int)$fp['hardware_concurrency'];
        $mem = (int)$fp['device_memory'];
        $tz = $this->j((string)$fp['timezone']);
        return <<<JS
(() => {
  const real = HTMLCanvasElement.prototype.toDataURL;
  HTMLCanvasElement.prototype.toDataURL = function (...a) {
    if (this.width === 300 && this.height === 60 && {$canvas} !== '') return {$canvas};
    return real.apply(this, a);
  };
  const gc = HTMLCanvasElement.prototype.getContext;
  HTMLCanvasElement.prototype.getContext = function (t, ...a) {
    const c = gc.call(this, t, ...a);
    if (c && String(t).startsWith('webgl')) {
      const g = c.getParameter.bind(c);
      c.getParameter = (p) => (p === 37445 ? {$vendor} : (p === 37446 ? {$renderer} : g(p)));
    }
    return c;
  };
  Object.defineProperty(navigator, 'platform', { get: () => {$platform} });
  Object.defineProperty(navigator, 'hardwareConcurrency', { get: () => {$cores} });
  Object.defineProperty(navigator, 'deviceMemory', { get: () => {$mem} });
  Object.defineProperty(navigator, 'webdriver', { get: () => false });
  Object.defineProperty(navigator, 'languages', { get: () => ['pt-BR','pt'] });
  try { Intl.DateTimeFormat.prototype.resolvedOptions = (function(o){
    return function(){ const r = o.call(this); r.timeZone = {$tz}; return r; };
  })(Intl.DateTimeFormat.prototype.resolvedOptions); } catch (e) {}
})();
JS;
    }

    public function submitReview(int $profileId, string $url, int $rating, string $body): array {
        $fp = fingerprint_get($profileId,$this->orgId);
        if (!$fp) return ['status'=>'error','message'=>'Perfil sem impressão digital.'];
        $fp['profile_id'] = $profileId;
        $proxy = (new ProxyManager($this->orgId))->pick();

        $browser = null;
        try {
            $browser = $this->open($fp,$proxy);
            $page = $browser->createPage();
            $page->setUserAgent((string)$fp['user_agent']);
            $page->setDeviceMetricsOverride((int)$fp['viewport_w'],(int)$fp['viewport_h'],(float)$fp['pixel_ratio'],true);
            $page->addScriptOnNewDocument($this->spoofScript($fp));

            $exitIp = '';
            if ($proxy) {
                $page->navigate('https://api.ipify.org?format=json')->waitForNavigation(Page::LOAD,20000);
                $j = json_decode((string)$page->evaluate('document.body.innerText')->getReturnValue(),true);
                $exitIp = (string)($j['ip'] ?? '');
                if ($exitIp !== '' && $exitIp !== (string)$proxy['ip']) {
                    return ['status'=>'error','message'=>'IP de saída '.$exitIp.' difere do proxy '.$proxy['ip'].'.'];
                }
            }

            $page->navigate($url)->waitForNavigation(Page::LOAD,45000);
            usleep(random_int(2200,5200)*1000);

            $page->evaluate(sprintf('document.querySelector(\'button[aria-label="%d estrelas"]\')?.click()',$rating));
            usleep(random_int(800,1800)*1000);
            $page->evaluate('document.querySelector("textarea")?.focus()');
            $page->keyboard()->typeText($body, random_int(38,120));
            usleep(random_int(1500,3400)*1000);

            $page->evaluate('document.querySelector("button[type=submit]")?.click()');
            usleep(random_int(4000,7000)*1000);

            $html = (string)$page->evaluate('document.querySelector(\'[data-review-id], article\')?.outerHTML || ""')->getReturnValue();
            $png = '';
            try { $png = $page->screenshot(['format'=>'png'])->getBinary(); } catch (Throwable) {}

            return ['status'=>'success','message'=>'Enviado.','exit_ip'=>$exitIp,'html'=>$html,'png'=>$png,
                    'fp_hash'=>hash('sha256',(string)$fp['canvas_hash'].(string)$fp['user_agent'])];
        } catch (Throwable $e) {
            error_log('google_bot: '.$e->getMessage());
            return ['status'=>'error','message'=>substr($e->getMessage(),0,400)];
        } finally { if ($browser) { try { $browser->close(); } catch (Throwable) {} } }
    }

    public function checkPresence(int $profileId, string $url, string $body): array {
        $fp = fingerprint_get($profileId,$this->orgId);
        if (!$fp) return ['result'=>'unverifiable','note'=>'perfil sem digital'];
        $fp['profile_id'] = $profileId;

        $w = preg_split('/\W+/u', mb_strtolower($body), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($w) < 7) return ['result'=>'unverifiable','note'=>'corpo curto'];
        $needle = implode(' ', array_slice($w, (int)floor(count($w)/2), 7));

        $browser = null;
        try {
            $browser = $this->open($fp,(new ProxyManager($this->orgId))->pick());
            $page = $browser->createPage();
            $page->setUserAgent((string)$fp['user_agent']);
            $page->addScriptOnNewDocument($this->spoofScript($fp));
            $page->navigate($url)->waitForNavigation(Page::LOAD,45000);

            for ($i = 0; $i < 6; $i++) {
                $page->evaluate('document.querySelector(\'button[aria-label*="avalia"], button[jsaction*="more"]\')?.click()');
                usleep(random_int(900,1900)*1000);
            }
            $text = (string)$page->evaluate('document.body.innerText')->getReturnValue();
            if (stripos($text,'atualizando') !== false) return ['result'=>'unverifiable','note'=>'feed em atualização'];

            $norm = static fn(string $s): string => (string)preg_replace('/\s+/u',' ',mb_strtolower($s));
            return str_contains($norm($text),$norm($needle))
                ? ['result'=>'present','note'=>'']
                : ['result'=>'missing','note'=>'trecho não encontrado após expansão'];
        } catch (Throwable $e) {
            return ['result'=>'unverifiable','note'=>substr($e->getMessage(),0,200)];
        } finally { if ($browser) { try { $browser->close(); } catch (Throwable) {} } }
    }
}
