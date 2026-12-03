<?php
declare(strict_types=1);

namespace Lvw\Seap;

use Generator;

/**
 * Client for the public (no-login) API of SEAP / e-licitatie.ro.
 * Same calls used by licitatii.lvw.ro.
 *
 * SEAP blocks IPs that send many automated requests ("Acces restricționat" / 403).
 * Keep traffic low: one sync per hour is plenty. The client already waits between pages
 * and retries with backoff.
 */
final class SeapClient
{
    public const BASE = 'https://e-licitatie.ro/api-pub/';

    /** SEAP caps one search at ~2000 results; ADV notices are therefore fetched one day at a time. */
    private const ADV_PAGE_SIZE = 100;
    private const CN_PAGE_SIZE = 500;

    /**
     * @param string $userAgent  identify your app; SEAP rejects requests without Referer/Origin
     * @param int    $pauseMs    pause between consecutive pages
     * @param int[]  $retryWaits seconds to wait before each attempt (403/5xx are often temporary)
     */
    public function __construct(
        private string $userAgent = 'Mozilla/5.0 (seap-client)',
        private int $timeout = 60,
        private int $pauseMs = 700,
        private array $retryWaits = [0, 3, 8, 15],
    ) {}

    // ------------------------------------------------------------------ CPV

    /**
     * Search the CPV nomenclature by code or text ("72000000", "software").
     * @return list<array{code:string,name:string}>
     */
    public function searchCpv(string $query, int $limit = 15): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) return [];
        $d = $this->request('ComboPub/searchCpvs?' . http_build_query([
            'filter' => $query, 'pageIndex' => 0, 'pageSize' => $limit,
        ]));
        $out = [];
        foreach ($d['items'] ?? [] as $it) {
            if (preg_match('/^(\d{8}-\d)\s+(.*)$/u', (string)($it['text'] ?? ''), $m)) {
                $out[] = ['code' => $m[1], 'name' => preg_replace('/\s*\(Rev\.2\)$/', '', $m[2])];
            }
        }
        return $out;
    }

    // ---------------------------------------------- Licitații (CN + SCN)

    /**
     * Contract notices (CN) and simplified notices (SCN) published between two dates.
     * Yields normalized notices (see Normalizer::notice); pass $raw = true for SEAP's original items.
     *
     * @param string $from Y-m-d
     * @param string $to   Y-m-d
     */
    public function notices(string $from, string $to, bool $raw = false, int $maxPages = 20): Generator
    {
        $page = 0; $seen = 0;
        while (true) {
            $d = $this->request('NoticeCommon/GetCNoticeListFiltered/', [
                'sysNoticeTypeIds' => [], 'sortProperties' => [],
                'pageSize' => self::CN_PAGE_SIZE, 'pageIndex' => $page,
                'startPublicationDate' => $from . 'T00:00:00',
                'endPublicationDate' => $to . 'T23:59:59',
            ]);
            $items = $d['items'] ?? [];
            foreach ($items as $it) yield $raw ? $it : Normalizer::notice($it);
            $seen += count($items);
            if (count($items) < self::CN_PAGE_SIZE || $seen >= ($d['total'] ?? 0) || $page >= $maxPages) break;
            $page++;
            $this->pause();
        }
    }

    /** Notices from the last $days days (today included). */
    public function recentNotices(int $days, bool $raw = false): Generator
    {
        return $this->notices(date('Y-m-d', strtotime("-$days days")), date('Y-m-d'), $raw);
    }

    // ------------------------------------- Anunțuri publicitare (ADV)

    /**
     * Advertising notices (achiziții directe / Anexa 2) published on one day.
     * A day has ~100-150, deadlines are short (3-5 days).
     *
     * @param string $day Y-m-d
     */
    public function advNotices(string $day, bool $raw = false, int $maxPages = 25): Generator
    {
        $page = 0; $seen = 0;
        while (true) {
            $d = $this->request('AdvNoticeCommon/GetAdvNoticeList/', [
                'pageSize' => self::ADV_PAGE_SIZE, 'pageIndex' => $page,
                'publicationDateStart' => $day . 'T00:00:00',
                'publicationDateEnd' => $day . 'T23:59:59',
            ]);
            $items = $d['items'] ?? [];
            foreach ($items as $it) yield $raw ? $it : Normalizer::adv($it);
            $seen += count($items);
            if (count($items) < self::ADV_PAGE_SIZE || $seen >= ($d['total'] ?? 0) || $page >= $maxPages) break;
            $page++;
            $this->pause();
        }
    }

    /** ADV notices from the last $days days, one query per day (oldest first). */
    public function recentAdvNotices(int $days, bool $raw = false): Generator
    {
        for ($i = $days; $i >= 0; $i--) {
            yield from $this->advNotices(date('Y-m-d', strtotime("-$i days")), $raw);
            if ($i > 0) $this->pause();
        }
    }

    // --------------------------------------------------------------- HTTP

    /** GET (no body) or POST JSON to the public API, with retries. Returns decoded JSON. */
    public function request(string $path, ?array $body = null): array
    {
        $last = null;
        foreach ($this->retryWaits as $wait) {
            if ($wait > 0) sleep($wait);
            try {
                return $this->requestOnce($path, $body);
            } catch (SeapException $e) {
                $last = $e;
            }
        }
        throw $last ?? new SeapException('SEAP request failed');
    }

    private function requestOnce(string $path, ?array $body): array
    {
        $ch = curl_init(self::BASE . ltrim($path, '/'));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json;charset=UTF-8',
                // Without Referer SEAP answers 403 "Referrer cannot be null".
                'Referer: https://e-licitatie.ro/pub/notices/c-notice/list/0/0',
                'Origin: https://e-licitatie.ro',
                'X-Requested-With: XMLHttpRequest',
                'User-Agent: ' . $this->userAgent,
            ],
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($res === false || $code >= 400) {
            throw new SeapException("SEAP HTTP $code" . ($err ? ": $err" : ''), $code);
        }
        $data = json_decode((string)$res, true);
        if (!is_array($data)) {
            // HTML answer = usually the "Acces restricționat" page (IP rate-limited).
            throw new SeapException('SEAP returned a non-JSON answer (rate limited?)', $code);
        }
        return $data;
    }

    private function pause(): void
    {
        if ($this->pauseMs > 0) usleep($this->pauseMs * 1000);
    }
}
