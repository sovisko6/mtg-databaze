<?php
setupEnvironment();
process(is_array($argv) ? $argv : array());

function setupEnvironment() {
    ini_set('display_errors', 1);
    if (extension_loaded('uopz') && !(ini_get('uopz.disable') || ini_get('uopz.exit'))) {
        if (function_exists('uopz_allow_exit')) {
            @uopz_allow_exit(true);
        } else {
            throw new RuntimeException('The uopz extension ignores exit calls and breaks this installer.');
        }
    }
    $installer = 'ComposerInstaller';
    if (defined('PHP_WINDOWS_VERSION_MAJOR') && $version = getenv('COMPOSERSETUP')) {
        $installer = sprintf('Composer-Setup.exe/%s', $version);
    }
    define('COMPOSER_INSTALLER', $installer);
}

function process($argv) {
    setUseAnsi($argv);
    if (in_array('--help', $argv) || in_array('-h', $argv)) {
        displayHelp();
        exit(0);
    }

    $check = in_array('--check', $argv);
    $force = in_array('--force', $argv);
    $quiet = in_array('--quiet', $argv);
    $channel = 'stable';
    
    if (in_array('--snapshot', $argv)) $channel = 'snapshot';
    elseif (in_array('--preview', $argv)) $channel = 'preview';
    elseif (in_array('--1', $argv)) $channel = '1';
    elseif (in_array('--2', $argv)) $channel = '2';
    elseif (in_array('--2.2', $argv)) $channel = '2.2';

    $disableTls = in_array('--disable-tls', $argv);
    $installDir = getOptValue('--install-dir', $argv, false);
    $version = getOptValue('--version', $argv, false);
    $filename = getOptValue('--filename', $argv, 'composer.phar');
    $cafile = getOptValue('--cafile', $argv, false);

    if (!checkParams($installDir, $version, $cafile)) exit(1);

    $ok = checkPlatform($warnings, $quiet, $disableTls, true);

    if ($check) {
        if ($ok) {
            showWarnings($warnings);
            showSecurityWarning($disableTls);
        }
        exit($ok ? 0 : 1);
    }

    if ($ok || $force) {
        if ($channel === '1' && !$quiet) {
            out('Warning: You forced install of Composer 1.x via --1, but 2.x is stable. Update recommended.', 'error');
        }
        $installer = new Installer($quiet, $disableTls, $cafile);
        if ($installer->run($version, $installDir, $filename, $channel)) {
            showWarnings($warnings);
            showSecurityWarning($disableTls);
            exit(0);
        }
    }
    exit(1);
}

function displayHelp() {
    echo <<<EOF
Composer Installer
------------------
Options
--help               this help
--check              for checking environment only
--force              forces the installation
--ansi               force ANSI color output
--no-ansi            disable ANSI color output
--quiet              do not output unimportant messages
--install-dir="..."  accepts a target installation directory
--preview            install latest preview (alpha/beta/rc)
--snapshot           install latest snapshot (dev builds)
--1                  install latest Composer 1.x (EOL)
--2                  install latest Composer 2.x
--2.2                install latest Composer 2.2.x (LTS)
--version="..."      accepts a specific version
--filename="..."     accepts a target filename (default: composer.phar)
--disable-tls        disable SSL/TLS security
--cafile="..."       accepts path to CA cert file

EOF;
}

function setUseAnsi($argv) {
    if (in_array('--no-ansi', $argv)) define('USE_ANSI', false);
    elseif (in_array('--ansi', $argv)) define('USE_ANSI', true);
    else define('USE_ANSI', outputSupportsColor());
}

function outputSupportsColor() {
    if (false !== getenv('NO_COLOR') || !defined('STDOUT')) return false;
    if ('Hyper' === getenv('TERM_PROGRAM')) return true;
    if (defined('PHP_WINDOWS_VERSION_BUILD')) {
        return (function_exists('sapi_windows_vt100_support') && sapi_windows_vt100_support(STDOUT))
            || false !== getenv('ANSICON') || 'ON' === getenv('ConEmuANSI') || 'xterm' === getenv('TERM');
    }
    if (function_exists('stream_isatty')) return stream_isatty(STDOUT);
    if (function_exists('posix_isatty')) return posix_isatty(STDOUT);
    $stat = fstat(STDOUT);
    return $stat ? 0020000 === ($stat['mode'] & 0170000) : false;
}

function getOptValue($opt, $argv, $default) {
    $optLength = strlen($opt);
    foreach ($argv as $key => $value) {
        $next = $key + 1;
        if (0 === strpos($value, $opt)) {
            if ($optLength === strlen($value) && isset($argv[$next])) return trim($argv[$next]);
            return trim(substr($value, $optLength + 1));
        }
    }
    return $default;
}

function checkParams($installDir, $version, $cafile) {
    $result = true;
    if (false !== $installDir && !is_dir($installDir)) {
        out("Install dir ({$installDir}) does not exist.", 'info');
        $result = false;
    }
    if (false !== $version && 1 !== preg_match('/^\d+\.\d+\.\d+(\-(alpha|beta|RC)\d*)*$/', $version)) {
        out("Install version ({$version}) does not match pattern.", 'info');
        $result = false;
    }
    if (false !== $cafile && (!file_exists($cafile) || !is_readable($cafile))) {
        out("CA cert file ({$cafile}) missing or not readable.", 'info');
        $result = false;
    }
    return $result;
}

function checkPlatform(&$warnings, $quiet, $disableTls, $install) {
    getPlatformIssues($errors, $warnings, $install);
    if (isset($warnings['openssl']) && !$disableTls) {
        $errors['openssl'] = $warnings['openssl'];
        unset($warnings['openssl']);
    }
    if (!empty($errors)) {
        out('Some settings on your machine make Composer unable to work properly.', 'error');
        outputIssues($errors);
        return false;
    }
    if (empty($warnings) && !$quiet) out('All settings correct for using Composer', 'success');
    return true;
}

function getPlatformIssues(&$errors, &$warnings, $install) {
    $errors = array();
    $warnings = array();
    $iniMessage = PHP_EOL.getIniMessage().PHP_EOL.'Or run `php -d option=value` to modify ini values on the fly.';

    if (ini_get('detect_unicode')) $errors['unicode'] = array('detect_unicode must be disabled.', $iniMessage);
    if (!function_exists('json_decode')) $errors['json'] = array('json extension is missing.');
    if (!extension_loaded('Phar')) $errors['phar'] = array('phar extension is missing.');
    if (!extension_loaded('filter')) $errors['filter'] = array('filter extension is missing.');
    if (!extension_loaded('hash')) $errors['hash'] = array('hash extension is missing.');
    if (!extension_loaded('iconv') && !extension_loaded('mbstring')) $errors['iconv_mbstring'] = array('iconv OR mbstring is required.');
    if (!ini_get('allow_url_fopen')) $errors['allow_url_fopen'] = array('allow_url_fopen must be On.', $iniMessage);
    
    if (!extension_loaded('openssl')) $warnings['openssl'] = array('openssl extension is missing.');
    elseif (OPENSSL_VERSION_NUMBER < 0x1000100f) $warnings['openssl_version'] = array('OpenSSL library does not support TLSv1.2.');

    if (!$install && extension_loaded('xdebug')) {
        $warnings['xdebug_loaded'] = array('xdebug is loaded, disabling it is recommended.');
        if (ini_get('xdebug.profiler_enabled')) $warnings['xdebug_profile'] = array('xdebug.profiler_enabled is on, this slows down Composer.');
    }
    if (!extension_loaded('zlib')) $warnings['zlib'] = array('zlib extension is missing, this slows down Composer.');
    if (extension_loaded('uopz') && !(ini_get('uopz.disable') || ini_get('uopz.exit'))) {
        $warnings['uopz'] = array('uopz ignores exit calls, disabling recommended.');
    }

    foreach ($errors as $key => $value) $errors[$key] = PHP_EOL.implode(PHP_EOL, $value);
    foreach ($warnings as $key => $value) $warnings[$key] = PHP_EOL.implode(PHP_EOL, $value);
}

function outputIssues($issues) {
    foreach ($issues as $issue) out($issue, 'info');
    out('');
}

function showWarnings($warnings) {
    if (!empty($warnings)) {
        out('Some settings may cause stability issues:', 'error');
        outputIssues($warnings);
    }
}

function showSecurityWarning($disableTls) {
    if ($disableTls) out('You have disabled SSL/TLS security. Downloads are vulnerable to MITM attacks.', 'info');
}

function out($text, $color = null, $newLine = true) {
    $styles = array('success' => "\033[0;32m%s\033[0m", 'error' => "\033[31;31m%s\033[0m", 'info' => "\033[33;33m%s\033[0m");
    $format = (is_string($color) && isset($styles[$color]) && USE_ANSI) ? $styles[$color] : '%s';
    if ($newLine) $format .= PHP_EOL;
    printf($format, $text);
}

function getHomeDir() {
    if ($home = getenv('COMPOSER_HOME')) return $home;
    $userDir = getUserDir();
    if (defined('PHP_WINDOWS_VERSION_MAJOR')) return $userDir.'/Composer';
    $dirs = array();
    if (useXdg()) $dirs[] = (getenv('XDG_CONFIG_HOME') ?: $userDir . '/.config') . '/composer';
    $dirs[] = $userDir . '/.composer';
    foreach ($dirs as $dir) if (is_dir($dir)) return $dir;
    return $dirs[0];
}

function getUserDir() {
    $userEnv = defined('PHP_WINDOWS_VERSION_MAJOR') ? 'APPDATA' : 'HOME';
    if (!$userDir = getenv($userEnv)) throw new RuntimeException("The {$userEnv} var must be set.");
    return rtrim(strtr($userDir, '\\', '/'), '/');
}

function useXdg() {
    foreach (array_keys($_SERVER) as $key) if (strpos((string) $key, 'XDG_') === 0) return true;
    return is_dir('/etc/xdg');
}

function validateCaFile($contents) {
    if (PHP_VERSION_ID <= 50327 || (PHP_VERSION_ID >= 50400 && PHP_VERSION_ID < 50422) || (PHP_VERSION_ID >= 50500 && PHP_VERSION_ID < 50506)) return !empty($contents);
    return (bool) openssl_x509_parse($contents);
}

function getIniMessage() {
    $paths = array((string) php_ini_loaded_file());
    if (($scanned = php_ini_scanned_files()) !== false) $paths = array_merge($paths, array_map('trim', explode(',', $scanned)));
    if ($paths[0] === '') array_shift($paths);
    if (($ini = array_shift($paths)) === null) return 'A php.ini file does not exist.';
    return count($paths) > 1 ? 'Using multiple ini files. Run `php --ini`.' : 'php.ini used: '.$ini;
}

class Installer {
    private $quiet, $disableTls, $cafile, $displayPath, $target, $tmpFile, $tmpCafile, $baseUrl, $algo, $errHandler, $httpClient;
    private $pubKeys = array(), $installs = array();

    public function __construct($quiet, $disableTls, $caFile) {
        if ($this->quiet = $quiet) ob_start();
        $this->disableTls = $disableTls;
        $this->cafile = $caFile;
        $this->errHandler = new ErrorHandler();
    }

    public function run($version, $installDir, $filename, $channel) {
        try {
            $this->initTargets($installDir, $filename);
            $this->initTls();
            $this->httpClient = new HttpClient($this->disableTls, $this->cafile);
            $result = $this->install($version, $channel);
            if (1 === preg_match('{^\d+$}D', $channel)) $channel = 'stable';
            if ($result && $channel !== 'stable' && !$version && defined('PHP_BINARY')) {
                $null = defined('PHP_WINDOWS_VERSION_MAJOR') ? 'NUL' : '/dev/null';
                @exec(escapeshellarg(PHP_BINARY) .' '.escapeshellarg($this->target).' self-update --'.$channel.' --set-channel-only -q > '.$null.' 2> '.$null);
            }
        } catch (Exception $e) {
            $result = false;
        }
        $this->cleanUp($result);
        if (isset($e)) {
            if (!$e instanceof RuntimeException) throw $e;
            out($e->getMessage(), 'error');
        }
        return $result;
    }

    protected function initTargets($installDir, $filename) {
        $this->displayPath = ($installDir ? rtrim($installDir, '/').'/' : '').$filename;
        $installDir = $installDir ? realpath($installDir) : getcwd();
        if (!is_writeable($installDir)) throw new RuntimeException('Install dir not writable');
        $this->target = $installDir.DIRECTORY_SEPARATOR.$filename;
        $this->tmpFile = $installDir.DIRECTORY_SEPARATOR.basename($this->target, '.phar').'-temp.phar';
        $this->baseUrl = ($this->disableTls ? 'http' : 'https').'://getcomposer.org';
    }

    protected function initTls() {
        if ($this->disableTls) return;
        if (!in_array('sha384', array_map('strtolower', openssl_get_md_methods()))) throw new RuntimeException('SHA384 not supported');
        $this->algo = defined('OPENSSL_ALGO_SHA384') ? OPENSSL_ALGO_SHA384 : 'SHA384';
        $home = $this->getComposerHome();
        $this->pubKeys = array(
            'dev' => $this->installKey(self::getPKDev(), $home, 'keys.dev.pub'),
            'tags' => $this->installKey(self::getPKTags(), $home, 'keys.tags.pub')
        );
        if (empty($this->cafile) && !HttpClient::getSystemCaRootBundlePath()) {
            $this->cafile = $this->tmpCafile = $this->installKey(HttpClient::getPackagedCaFile(), $home, 'cacert-temp.pem');
        }
    }

    protected function getComposerHome() {
        $home = getHomeDir();
        if (!is_dir($home)) {
            $this->errHandler->start();
            if (!mkdir($home, 0777, true)) throw new RuntimeException(sprintf('Unable to create home dir "%s": %s', $home, $this->errHandler->message));
            $this->installs[] = $home;
            $this->errHandler->stop();
        }
        return $home;
    }

    protected function installKey($data, $path, $filename) {
        $this->errHandler->start();
        $target = $path.DIRECTORY_SEPARATOR.$filename;
        $installed = file_exists($target);
        $write = file_put_contents($target, $data, LOCK_EX);
        @chmod($target, 0644);
        $this->errHandler->stop();
        if (!$write) throw new RuntimeException(sprintf('Unable to write %s to: %s', $filename, $path));
        if (!$installed) $this->installs[] = $target;
        return $target;
    }

    protected function install($version, $channel) {
        $retries = 3;
        $result = false;
        while ($retries--) {
            if (!$this->getVersion($channel, $version, $url, $error) || !$this->downloadToTmp($url, $signature, $error) || !$this->verifyAndSave($version, $signature, $error)) {
                if (!$this->quiet) out($error, 'error');
                continue;
            }
            $result = true;
            break;
        }
        if (!$this->quiet) {
            if ($result) {
                out(PHP_EOL."Composer ({$version}) successfully installed to: {$this->target}", 'success');
                out("Use it: php {$this->displayPath}", 'info');
                out('');
            } else out('The download failed repeatedly, aborting.', 'error');
        }
        return $result;
    }

    protected function getVersion($channel, &$version, &$url, &$error) {
        $error = '';
        if ($version) {
            if (empty($url)) $url = $this->baseUrl."/download/{$version}/composer.phar";
            return true;
        }
        $this->errHandler->start();
        if ($this->downloadVersionData($data, $error)) $this->parseVersionData($data, $channel, $version, $url);
        $this->errHandler->stop();
        return empty($error);
    }

    protected function downloadVersionData(&$data, &$error) {
        $url = $this->baseUrl.'/versions';
        if (!$json = $this->httpClient->get($url)) {
            $error = sprintf('The "%s" file could not be downloaded: %s', $url, $this->errHandler->message);
            return false;
        }
        if (!$data = json_decode($json, true)) {
            $error = sprintf('The "%s" file could not be json-decoded: %s', $url, json_last_error_msg());
            return false;
        }
        return true;
    }

    protected function downloadToTmp($url, &$signature, &$error) {
        $error = '';
        $this->errHandler->start();
        if (!$fh = fopen($this->tmpFile, 'w')) $error = sprintf('Could not create file "%s": %s', $this->tmpFile, $this->errHandler->message);
        elseif (!$this->getSignature($url.'.sig', $signature)) $error = sprintf('Signature failed: %s', $this->errHandler->message);
        elseif (!fwrite($fh, $this->httpClient->get($url))) $error = sprintf('Download failed "%s": %s', $url, $this->errHandler->message);
        if (is_resource($fh)) fclose($fh);
        $this->errHandler->stop();
        return empty($error);
    }

    protected function verifyAndSave($version, $signature, &$error) {
        $error = '';
        if (!$this->validatePhar($this->tmpFile, $pharError)) $error = 'The download is corrupt: '.$pharError;
        elseif (!$this->verifySignature($version, $signature, $this->tmpFile)) $error = 'Signature mismatch';
        else {
            $this->errHandler->start();
            if (!rename($this->tmpFile, $this->target)) $error = sprintf('Could not write to "%s": %s', $this->target, $this->errHandler->message);
            chmod($this->target, 0755);
            $this->errHandler->stop();
        }
        return empty($error);
    }

    protected function parseVersionData(array $data, $channel, &$version, &$url) {
        foreach ($data[$channel] as $candidate) {
            if ($candidate['min-php'] <= PHP_VERSION_ID) {
                $version = $candidate['version'];
                $url = $this->baseUrl.$candidate['path'];
                return;
            }
        }
        throw new RuntimeException("No {$channel} version of Composer matches your PHP version.");
    }

    protected function getSignature($url, &$signature) {
        if (!$result = $this->disableTls) {
            if ($signature = $this->httpClient->get($url)) {
                $signature = base64_decode(json_decode($signature, true)['sha384']);
                $result = true;
            }
        }
        return $result;
    }

    protected function verifySignature($version, $signature, $file) {
        if (!$result = $this->disableTls) {
            $path = preg_match('{^[0-9a-f]{40}$}', $version) ? $this->pubKeys['dev'] : $this->pubKeys['tags'];
            $pubkeyid = openssl_pkey_get_public('file://'.$path);
            $result = 1 === openssl_verify(file_get_contents($file), $signature, $pubkeyid, $this->algo);
            if (PHP_VERSION_ID < 80000) openssl_free_key($pubkeyid);
        }
        return $result;
    }

    protected function validatePhar($pharFile, &$error) {
        if (ini_get('phar.readonly')) return true;
        try {
            $phar = new Phar($pharFile);
            unset($phar);
            return true;
        } catch (Exception $e) {
            $error = $e->getMessage();
            return false;
        }
    }

    protected function cleanUp($result) {
        if ($this->quiet) $errors = explode(PHP_EOL, (string) ob_get_clean());
        if (!$result) {
            if ($this->quiet) foreach ($errors as $e) if ($e) out($e, 'error');
            foreach (array_reverse($this->installs) as $t) is_file($t) ? @unlink($t) : @rmdir($t);
            if ($this->tmpFile !== null && file_exists($this->tmpFile)) @unlink($this->tmpFile);
        } elseif ($this->tmpCafile !== null) @unlink($this->tmpCafile);
    }

    public static function getPKDev() {
        return <<<PKDEV
-----BEGIN PUBLIC KEY-----
MIICIjANBgkqhkiG9w0BAQEFAAOCAg8AMIICCgKCAgEAnBDHjZS6e0ZMoK3xTD7f
FNCzlXjX/Aie2dit8QXA03pSrOTbaMnxON3hUL47Lz3g1SC6YJEMVHr0zYq4elWi
i3ecFEgzLcj+pZM5X6qWu2Ozz4vWx3JYo1/a/HYdOuW9e3lwS8VtS0AVJA+U8X0A
hZnBmGpltHhO8hPKHgkJtkTUxCheTcbqn4wGHl8Z2SediDcPTLwqezWKUfrYzu1f
o/j3WFwFs6GtK4wdYtiXr+yspBZHO3y1udf8eFFGcb2V3EaLOrtfur6XQVizjOuk
8lw5zzse1Qp/klHqbDRsjSzJ6iL6F4aynBc6Euqt/8ccNAIz0rLjLhOraeyj4eNn
8iokwMKiXpcrQLTKH+RH1JCuOVxQ436bJwbSsp1VwiqftPQieN+tzqy+EiHJJmGf
TBAbWcncicCk9q2md+AmhNbvHO4PWbbz9TzC7HJb460jyWeuMEvw3gNIpEo2jYa9
pMV6cVqnSa+wOc0D7pC9a6bne0bvLcm3S+w6I5iDB3lZsb3A9UtRiSP7aGSo7D72
8tC8+cIgZcI7k9vjvOqH+d7sdOU2yPCnRY6wFh62/g8bDnUpr56nZN1G89GwM4d4
r/TU7BQQIzsZgAiqOGXvVklIgAMiV0iucgf3rNBLjjeNEwNSTTG9F0CtQ+7JLwaE
wSEuAuRm+pRqi8BRnQ/GKUcCAwEAAQ==
-----END PUBLIC KEY-----
PKDEV;
    }

    public static function getPKTags() {
        return <<<PKTAGS
-----BEGIN PUBLIC KEY-----
MIICIjANBgkqhkiG9w0BAQEFAAOCAg8AMIICCgKCAgEA0Vi/2K6apCVj76nCnCl2
MQUPdK+A9eqkYBacXo2wQBYmyVlXm2/n/ZsX6pCLYPQTHyr5jXbkQzBw8SKqPdlh
vA7NpbMeNCz7wP/AobvUXM8xQuXKbMDTY2uZ4O7sM+PfGbptKPBGLe8Z8d2sUnTO
bXtX6Lrj13wkRto7st/w/Yp33RHe9SlqkiiS4MsH1jBkcIkEHsRaveZzedUaxY0M
mba0uPhGUInpPzEHwrYqBBEtWvP97t2vtfx8I5qv28kh0Y6t+jnjL1Urid2iuQZf
noCMFIOu4vksK5HxJxxrN0GOmGmwVQjOOtxkwikNiotZGPR4KsVj8NnBrLX7oGuM
nQvGciiu+KoC2r3HDBrpDeBVdOWxDzT5R4iI0KoLzFh2pKqwbY+obNPS2bj+2dgJ
rV3V5Jjry42QOCBN3c88wU1PKftOLj2ECpewY6vnE478IipiEu7EAdK8Zwj2LmTr
RKQUSa9k7ggBkYZWAeO/2Ag0ey3g2bg7eqk+sHEq5ynIXd5lhv6tC5PBdHlWipDK
tl2IxiEnejnOmAzGVivE1YGduYBjN+mjxDVy8KGBrjnz1JPgAvgdwJ2dYw4Rsc/e
TzCFWGk/HM6a4f0IzBWbJ5ot0PIi4amk07IotBXDWwqDiQTwyuGCym5EqWQ2BD95
RGv89BPD+2DLnJysngsvVaUCAwEAAQ==
-----END PUBLIC KEY-----
PKTAGS;
    }
}

class ErrorHandler {
    public $message;
    protected $active;

    public function handleError($code, $msg) {
        if ($this->message) $this->message .= PHP_EOL;
        $this->message .= preg_replace('{^file_get_contents\(.*?\): }', '', $msg);
    }

    public function start() {
        if (!$this->active) { set_error_handler(array($this, 'handleError')); $this->active = true; }
        $this->message = '';
    }

    public function stop() {
        if ($this->active) { restore_error_handler(); $this->active = false; }
    }
}

class NoProxyPattern {
    private $composerInNoProxy = false, $rulePorts = array();

    public function __construct($pattern) {
        $rules = preg_split('{[\s,]+}', $pattern, null, PREG_SPLIT_NO_EMPTY);
        if ($matches = preg_grep('{getcomposer\.org(?::\d+)?}i', $rules)) {
            $this->composerInNoProxy = true;
            foreach ($matches as $match) if (strpos($match, ':') !== false) {
                list(, $port) = explode(':', $match);
                $this->rulePorts[] = (int) $port;
            }
        }
    }

    public function test($url) {
        if (!$this->composerInNoProxy) return false;
        if (empty($this->rulePorts)) return true;
        return in_array(strpos($url, 'http://') === 0 ? 80 : 443, $this->rulePorts);
    }
}

class HttpClient {
    private static $caPath;
    private $options = array('http' => array());
    private $disableTls = false;

    public function __construct($disableTls = false, $cafile = false) {
        $this->disableTls = $disableTls;
        if (!$disableTls) {
            if (!empty($cafile) && !is_dir($cafile) && (!is_readable($cafile) || !validateCaFile(file_get_contents($cafile)))) {
                throw new RuntimeException('Configured cafile was not valid.');
            }
            $this->options = array_replace_recursive($this->options, $this->getTlsStreamContextDefaults($cafile));
        }
    }

    public function get($url) {
        $context = $this->getStreamContext($url);
        $result = file_get_contents($url, false, $context);
        if ($result && extension_loaded('zlib')) {
            $headers = isset($http_response_header) ? $http_response_header : array();
            $decode = false;
            foreach ($headers as $header) {
                if (preg_match('{^content-encoding: *gzip *$}i', $header)) $decode = true;
                elseif (preg_match('{^HTTP/}i', $header)) $decode = false;
            }
            if ($decode) {
                $result = version_compare(PHP_VERSION, '5.4.0', '>=') ? zlib_decode($result) : file_get_contents('compress.zlib://data:application/octet-stream;base64,'.base64_encode($result));
                if (!$result) throw new RuntimeException('Failed to decode zlib stream');
            }
        }
        return $result;
    }

    protected function getStreamContext($url) {
        if (!$this->disableTls && PHP_VERSION_ID < 50600) $this->options['ssl']['SNI_server_name'] = parse_url($url, PHP_URL_HOST);
        return $this->getMergedStreamContext($url);
    }

    protected function getTlsStreamContextDefaults($cafile) {
        $options = array('ssl' => array('verify_peer' => true, 'verify_depth' => 7, 'SNI_enabled' => true));
        if (!$cafile) $cafile = self::getSystemCaRootBundlePath();
        if (is_dir($cafile)) $options['ssl']['capath'] = $cafile;
        elseif ($cafile) $options['ssl']['cafile'] = $cafile;
        else throw new RuntimeException('A valid cafile could not be located automatically.');
        if (version_compare(PHP_VERSION, '5.4.13') >= 0) $options['ssl']['disable_compression'] = true;
        return $options;
    }

    protected function getMergedStreamContext($url) {
        $options = $this->options;
        if ((PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') && (!empty($_SERVER['HTTP_PROXY']) || !empty($_SERVER['http_proxy']))) $proxy = parse_url($_SERVER['http_proxy'] ?: $_SERVER['HTTP_PROXY']);
        if (!empty($_SERVER['CGI_HTTP_PROXY'])) $proxy = parse_url($_SERVER['CGI_HTTP_PROXY']);
        if (preg_match('{^https://}i', $url) && (!empty($_SERVER['HTTPS_PROXY']) || !empty($_SERVER['https_proxy']))) $proxy = parse_url($_SERVER['https_proxy'] ?: $_SERVER['HTTPS_PROXY']);
        
        if ((!empty($_SERVER['NO_PROXY']) || !empty($_SERVER['no_proxy'])) && parse_url($url, PHP_URL_HOST)) {
            $pattern = new NoProxyPattern($_SERVER['no_proxy'] ?: $_SERVER['NO_PROXY']);
            if ($pattern->test($url)) unset($proxy);
        }

        if (!empty($proxy)) {
            $proxyURL = (isset($proxy['scheme']) ? $proxy['scheme'] . '://' : '') . (isset($proxy['host']) ? $proxy['host'] : '');
            if (isset($proxy['port'])) $proxyURL .= ":" . $proxy['port'];
            elseif (strpos($proxyURL, 'http://') === 0) $proxyURL .= ":80";
            elseif (strpos($proxyURL, 'https://') === 0) $proxyURL .= ":443";
            $proxyURL = str_replace(array('http://', 'https://'), array('tcp://', 'ssl://'), $proxyURL);
            $options['http']['proxy'] = $proxyURL;
            if ('http' === parse_url($url, PHP_URL_SCHEME)) $options['http']['request_fulluri'] = true;
        }

        $options['http']['header'] = isset($options['http']['header']) ? $options['http']['header'] . "Connection: close\r\n" : "Connection: close\r\n";
        if (extension_loaded('zlib')) $options['http']['header'] .= "Accept-Encoding: gzip\r\n";
        $options['http']['header'] .= "User-Agent: ".COMPOSER_INSTALLER."\r\n";
        $options['http']['protocol_version'] = 1.1;
        $options['http']['timeout'] = 600;

        return stream_context_create($options);
    }

    public static function getSystemCaRootBundlePath() {
        if (self::$caPath !== null) return self::$caPath;
        $envCertFile = getenv('SSL_CERT_FILE');
        if ($envCertFile && is_readable($envCertFile) && validateCaFile(file_get_contents($envCertFile))) return self::$caPath = $envCertFile;
        
        $caBundlePaths = array(
            '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', '/etc/ssl/ca-bundle.pem',
            '/usr/local/share/certs/ca-root-nss.crt', '/usr/ssl/certs/ca-bundle.crt', '/opt/local/share/curl/curl-ca-bundle.crt',
            '/usr/local/share/curl/curl-ca-bundle.crt', '/usr/share/ssl/certs/ca-bundle.crt', '/etc/ssl/cert.pem',
            '/usr/local/etc/ssl/cert.pem', '/usr/local/etc/openssl/cert.pem', '/usr/local/etc/openssl@1.1/cert.pem'
        );
        foreach ($caBundlePaths as $caBundle) if (@is_readable($caBundle) && validateCaFile(file_get_contents($caBundle))) return self::$caPath = $caBundle;
        return self::$caPath = false;
    }

    public static function getPackagedCaFile() {
        return <<<CACERT
-----BEGIN CERTIFICATE-----
MIIFazCCA1OgAwIBAgIRAIIQz7DSQONZRGPgu2OCiwAwDQYJKoZIhvcNAQELBQAw
TzELMAkGA1UEBhMCVVMxKTAnBgNVBAoTIEludGVybmV0IFNlY3VyaXR5IFJlc2Vh
cmNoIEdyb3VwMRUwEwYDVQQDEwxJU1JHIFJvb3QgWDEwHhcNMTUwNjA0MTEwNDM4
WhcNMzUwNjA0MTEwNDM4WjBPMQswCQYDVQQGEwJVUzEpMCcGA1UEChMgSW50ZXJu
ZXQgU2VjdXJpdHkgUmVzZWFyY2ggR3JvdXAxFTATBgNVBAMTDElTUkcgUm9vdCBY
MTCCAiIwDQYJKoZIhvcNAQEBBQADggIPADCCAgoCggIBAK3oJHP0FDfzm54rVygc
h77ct984kIxuPOZXoHj3dcKi/vVqbvYATyjb3miGbESTtrFj/RQSa78f0uoxmyF+
0TM8ukj13Xnfs7j/EvEhmkvBioZxaUpmZmyPfjxwv60pIgbz5MDmgK7iS4+3mX6U
A5/TR5d8mUgjU+g4rk8Kb4Mu0UlXjIB0ttov0DiNewNwIRt18jA8+o+u3dpjq+sW
T8KOEUt+zwvo/7V3LvSye0rgTBIlDHCNAymg4VMk7BPZ7hm/ELNKjD+Jo2FR3qyH
B5T0Y3HsLuJvW5iB4YlcNHlsdu87kGJ55tukmi8mxdAQ4Q7e2RCOFvu396j3x+UC
B5iPNgiV5+I3lg02dZ77DnKxHZu8A/lJBdiB3QW0KtZB6awBdpUKD9jf1b0SHzUv
KBds0pjBqAlkd25HN7rOrFleaJ1/ctaJxQZBKT5ZPt0m9STJEadao0xAH0ahmbWn
OlFuhjuefXKnEgV4We0+UXgVCwOPjdAvBbI+e0ocS3MFEvzG6uBQE3xDk3SzynTn
jh8BCNAw1FtxNrQHusEwMFxIt4I7mKZ9YIqioymCzLq9gwQbooMDQaHWBfEbwrbw
qHyGO0aoSCqI3Haadr8faqU9GY/rOPNk3sgrDQoo//fb4hVC1CLQJ13hef4Y53CI
rU7m2Ys6xt0nUW7/vGT1M0NPAgMBAAGjQjBAMA4GA1UdDwEB/wQEAwIBBjAPBgNV
HRMBAf8EBTADAQH/MB0GA1UdDgQWBBR5tFnme7bl5AFzgAiIyBpY9umbbjANBgkq
hkiG9w0BAQsFAAOCAgEAVR9YqbyyqFDQDLHYGmkgJykIrGF1XIpu+ILlaS/V9lZL
ubhzEFnTIZd+50xx+7LSYK05qAvqFyFWhfFQDlnrzuBZ6brJFe+GnY+EgPbk6ZGQ
3BebYhtF8GaV0nxvwuo77x/Py9auJ/GpsMiu/X1+mvoiBOv/2X/qkSsisRcOj/KK
NFtY2PwByVS5uCbMiogziUwthDyC3+6WVwW6LLv3xLfHTjuCvjHIInNzktHCgKQ5
ORAzI4JMPJ+GslWYHb4phowim57iaztXOoJwTdwJx4nLCgdNbOhdjsnvzqvHu7Ur
TkXWStAmzOVyyghqpZXjFaH3pO3JLF+l+/+sKAIuvtd7u+Nxe5AW0wdeRlN8NwdC
jNPElpzVmbUq4JUagEiuTDkHzsxHpFKVK7q4+63SM1N95R1NbdWhscdCb+ZAJzVc
oyi3B43njTOQ5yOf+1CceWxG1bQVs5ZufpsMljq4Ui0/1lvh+wjChP4kqKOJ2qxq
4RgqsahDYVvTH9w7jXbyLeiNdd8XM2w9U/t7y0Ff/9yi0GE44Za4rF2LN9d11TPA
mRGunUHBcnWEvgJBQl9nJEiU0Zsnvgc/ubhPgXRR4Xq37Z0j4r7g1SgEEzwxA57d
emyPxgcYxn/eR44/KJ4EBs+lVDR3veyJm+kXQ99b21/+jh5Xos1AnX5iItreGCc=
-----END CERTIFICATE-----
-----BEGIN CERTIFICATE-----
MIICGzCCAaGgAwIBAgIQQdKd0XLq7qeAwSxs6S+HUjAKBggqhkjOPQQDAzBPMQsw
CQYDVQQGEwJVUzEpMCcGA1UEChMgSW50ZXJuZXQgU2VjdXJpdHkgUmVzZWFyY2gg
R3JvdXAxFTATBgNVBAMTDElTUkcgUm9vdCBYMjAeFw0yMDA5MDQwMDAwMDBaFw00
MDA5MTcxNjAwMDBaME8xCzAJBgNVBAYTAlVTMSkwJwYDVQQKEyBJbnRlcm5ldCBT
ZWN1cml0eSBSZXNlYXJjaCBHcm91cDEVMBMGA1UEAxMMSVNSRyBSb290IFgyMHYw
EAYHKoZIzj0CAQYFK4EEACIDYgAEzZvVn4CDCuwJSvMWSj5cz3es3mcFDR0HttwW
+1qLFNvicWDEukWVEYmO6gbf9yoWHKS5xcUy4APgHoIYOIvXRdgKam7mAHf7AlF9
ItgKbppbd9/w+kHsOdx1ymgHDB/qo0IwQDAOBgNVHQ8BAf8EBAMCAQYwDwYDVR0T
AQH/BAUwAwEB/zAdBgNVHQ4EFgQUfEKWrt5LSDv6kviejM9ti6lyN5UwCgYIKoZI
zj0EAwMDaAAwZQIwe3lORlCEwkSHRhtFcP9Ymd70/aTSVaYgLXTWNLxBo1BfASdW
tL4ndQavEi51mI38AjEAi/V3bNTIZargCyzuFJ0nN6T5U6VR5CmD1/iQMVtCnwr1
/q4AaOeMSQ+2b1tbFfLn
-----END CERTIFICATE-----
CACERT;
    }
}