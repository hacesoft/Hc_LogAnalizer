<?php
/**
 * Výstupní brána NTFY: pouze pevné lokalizované texty, úrovně a agregované počty.
 * Předpony: a pole, n číslo, s řetězec, o objekt, fn funkce, b bool.
 * 2026-12-21 / 1.0.18: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

use OCP\Http\Client\IClientService;

final class NtfyPublisher {
    // -------------------------------------------------------------------
    /**
     * Přijme nativního HTTP klienta Nextcloudu.
     * @param IClientService $oClients Továrna klientů.
     */
    public function __construct(private IClientService $oClients) {}


    // -------------------------------------------------------------------
    /**
     * Sestaví pevný JSON NTFY; záznamy logu ani metadata instance nepřijímá.
     * @param array $aSettings Ověřené nastavení, přístup jen k topic a levels.
     * @param string $sKind Typ test/batch/daily/alarm.
     * @param array $aCounts Pět nezáporných celých počtů.
     * @param callable $fnTranslate Lokalizace pevných klíčů.
     * @return array JSON veřejné zprávy.
     */
    public static function payload(array $aSettings, string $sKind, array $aCounts, callable $fnTranslate): array {
        if (!in_array($sKind, ['test', 'batch', 'daily', 'alarm'], true)
            || !array_is_list($aCounts) || count($aCounts) !== 5) {
            throw new \InvalidArgumentException('Invalid notification settings.');
        }
        foreach ($aCounts as $nCount) {
            if (!is_int($nCount) || $nCount < 0) {
                throw new \InvalidArgumentException('Invalid notification settings.');
            }
        }
        $aLabels = ['Debug', 'Info', 'Warning', 'Error', 'Fatal'];
        $aIcons = ['⚪', '🔵', '🟡', '🔴', '🟣'];
        $aSafe = [0, 0, 0, 0, 0];
        $aLines = [];
        foreach ($aSettings['levels'] as $nLevel) {
            $aSafe[$nLevel] = $aCounts[$nLevel];
            if ($sKind === 'daily' || $aCounts[$nLevel] > 0) {
                $aLines[] = $aIcons[$nLevel] . ' ' . $fnTranslate($aLabels[$nLevel]) . ': ' . $aCounts[$nLevel];
            }
        }
        $nTotal = array_sum($aSafe);
        $aTitles = [
            'test' => 'Nextcloud · Test notification',
            'batch' => 'Nextcloud · New log entries',
            'daily' => 'Nextcloud · Daily report',
            'alarm' => 'Nextcloud · Log volume alarm',
        ];
        $nPriority = match (true) {
            $sKind === 'alarm' => 5,
            $sKind === 'test' || $sKind === 'daily' => 3,
            $aSafe[4] > 0 => 5,
            $aSafe[3] > 0 => 4,
            $aSafe[2] > 0 => 3,
            default => 2,
        };
        $aTags = match (true) {
            $sKind === 'test' => ['white_check_mark'],
            $sKind === 'alarm' => ['rotating_light'],
            $sKind === 'daily' => ['bar_chart'],
            $aSafe[4] > 0 => ['rotating_light'],
            $aSafe[3] > 0 => ['x'],
            $aSafe[2] > 0 => ['warning'],
            default => ['bell'],
        };
        $sMessage = $sKind === 'test'
            ? $fnTranslate('Hc LogManager notification test.')
            : $fnTranslate('Total') . ': ' . $nTotal . "\n\n" . implode("\n", $aLines)
                . "\n\n" . $fnTranslate('Review in Hc LogManager.');
        return [
            'topic' => $aSettings['topic'],
            'title' => $fnTranslate($aTitles[$sKind]),
            'message' => $sMessage,
            'priority' => $nPriority,
            'tags' => $aTags,
        ];
    }


    // -------------------------------------------------------------------
    /**
     * Odešle JSON přes Nextcloud HTTP klienta. Bez přesměrování, s ověřením TLS.
     * Neukládá ani nevrací odpověď vzdáleného serveru či surovou výjimku.
     * @param array $aSettings Platné nastavení správce.
     * @param string $sToken Token výhradně v hlavičce Authorization.
     * @param string $sKind Typ zprávy.
     * @param array $aCounts Agregované počty.
     * @param callable $fnTranslate Lokalizace pevných klíčů.
     * @return bool HTTP 2xx, nikoli potvrzení doručení na telefon.
     */
    public function publish(array $aSettings, string $sToken, string $sKind, array $aCounts, callable $fnTranslate): bool {
        try {
            $aSettings = NotificationSettings::validate($aSettings);
            NotificationSettings::validateDestination($aSettings, $sToken);
            $aHeaders = [
                'Content-Type' => 'application/json; charset=utf-8',
                'User-Agent' => 'Hc LogManager',
                'Accept' => 'application/json',
            ];
            if ($sToken !== '') {
                $aHeaders['Authorization'] = 'Bearer ' . $sToken;
            }
            $oResponse = $this->oClients->newClient()->post(
                NotificationSettings::endpoint($aSettings) . '/',
                [
                    'headers' => $aHeaders,
                    'body' => json_encode(self::payload($aSettings, $sKind, $aCounts, $fnTranslate),
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'allow_redirects' => false,
                    'timeout' => 10,
                    'connect_timeout' => 5,
                    'verify' => true,
                    'http_errors' => false,
                    // Pouze správcem výslovně povolený vlastní server; nemění globální config.
                    'nextcloud' => ['allow_local_address' => $aSettings['server'] === 'private' && $aSettings['allowLocal']],
                ]
            );
            $nCode = $oResponse->getStatusCode();
            return $nCode >= 200 && $nCode < 300;
        } catch (\Throwable) {
            return false;
        }
    }
}
