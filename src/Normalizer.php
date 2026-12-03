<?php
declare(strict_types=1);

namespace Lvw\Seap;

/**
 * Turns SEAP's raw items into flat arrays with stable field names
 * (the same fields licitatii.lvw.ro stores in its database).
 */
final class Normalizer
{
    /** Contract notice (CN) / simplified notice (SCN) from NoticeCommon/GetCNoticeListFiltered. */
    public static function notice(array $n): array
    {
        $cpv = (string)($n['cpvCodeAndName'] ?? '');
        $out = [
            'id'             => (int)$n['cNoticeId'],
            'notice_no'      => (string)($n['noticeNo'] ?? ''),
            'title'          => (string)($n['contractTitle'] ?? ''),
            'authority'      => (string)($n['contractingAuthorityNameAndFN'] ?? ''),
            'cpv'            => $cpv,
            'cpv_digits'     => Cpv::digits($cpv),
            'value_ron'      => isset($n['estimatedValueRon']) ? (float)$n['estimatedValueRon'] : null,
            'deadline'       => $n['minTenderReceiptDeadline'] ?? null,
            'published_at'   => $n['noticeStateDate'] ?? null,
            'procedure_type' => (string)($n['sysProcedureType']['text'] ?? ''),
            'contract_type'  => (string)($n['sysAcquisitionContractType']['text'] ?? ''),
            'version'        => (int)($n['sysNoticeVersionId'] ?? 2),
            'state_id'       => isset($n['sysProcedureState']['id']) ? (int)$n['sysProcedureState']['id'] : null,
            'state'          => $n['sysProcedureState']['text'] ?? null,
        ];
        $out['url'] = Urls::notice($out);
        return $out;
    }

    /** Advertising notice (anunț publicitar) from AdvNoticeCommon/GetAdvNoticeList. */
    public static function adv(array $n): array
    {
        $cpv = (string)($n['cpvCode'] ?? '');
        $out = [
            'id'            => (int)$n['advNoticeId'],
            'notice_no'     => (string)($n['noticeNo'] ?? ''),
            'title'         => (string)($n['contractObject'] ?? ''),
            // SEAP prefixes the authority with its CIF: drop it.
            'authority'     => (string)preg_replace('/^\S+\s+/', '', (string)($n['contractingAuthority'] ?? '')),
            'cpv'           => $cpv,
            'cpv_digits'    => Cpv::digits($cpv),
            'value_ron'     => isset($n['estimatedValue']) ? (float)$n['estimatedValue'] : null,
            'deadline'      => $n['tenderReceiptDeadline'] ?? null,
            'published_at'  => $n['publicationDate'] ?? null,
            'adv_type'      => (string)($n['sysAdvertisingNotice'] ?? ''),   // achiziție directă / Anexa 2
            'contract_type' => (string)($n['sysAcquisitionContractType'] ?? ''),
        ];
        $out['url'] = Urls::adv($out);
        return $out;
    }

    /** Lowercase, no diacritics, single spaces: for keyword search ("Lucrări" ~ "lucrari"). */
    public static function text(string $s): string
    {
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't',
                        'é' => 'e', 'è' => 'e', 'ö' => 'o', 'ü' => 'u', 'á' => 'a', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        return trim((string)preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s));
    }

    /** Deadline already passed? (true = no longer open for offers) */
    public static function isExpired(array $notice, ?int $now = null): bool
    {
        $d = $notice['deadline'] ?? null;
        return $d !== null && $d !== '' && strtotime((string)$d) <= ($now ?? time());
    }
}
