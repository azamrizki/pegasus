<?php

namespace Modules\Showcase\Support;

use Carbon\CarbonImmutable;

/**
 * The made-up deposits and withdrawals behind the table showcase (/showcase/table). The rows are generated
 * from a fixed seed, so every request sees the same ones, spread over the 30 days up to `$today`.
 * `type` is one of {@see self::TYPES}, `status` one of {@see self::STATUSES}.
 *
 * @phpstan-type ShowcaseTransaction array{
 *     id: int,
 *     ref: string,
 *     channel: string,
 *     username: string,
 *     fullname: string,
 *     type: string,
 *     bank: string,
 *     account: string,
 *     amount: int,
 *     status: string,
 *     requested_at: string,
 *     requested_by: string,
 *     processed_at: string|null,
 *     processed_by: string|null
 * }
 */
final class ShowcaseTransactions
{
    /** How many rows the showcase holds. */
    public const COUNT = 1500;

    public const STATUSES = ['accepted', 'pending', 'processing', 'rejected'];

    public const TYPES = ['deposit', 'withdraw'];

    public const BANKS = ['BCA', 'BNI', 'BRI', 'CIMB', 'Mandiri'];

    private const SEED = 7;

    private const PLAYERS = [
        ['breanne.kub', 'Breanne Kub'], ['burley.little', 'Burley Little'], ['danielle80', 'Danielle Rau'],
        ['lydia85', 'Lydia Hahn'], ['cassin.randy', 'Randy Cassin'], ['araceli.dg', 'Araceli Dooley'],
        ['valerie.m', 'Valerie Mante'], ['nader.daryl', 'Daryl Nader'], ['hhoppe', 'Hope Hoppe'],
        ['pfeffer.johann', 'Johann Pfeffer'], ['torphy.julie', 'Julie Torphy'], ['tsenger', 'Tom Senger'],
        ['xgaylord', 'Xander Gaylord'], ['crist.favian', 'Favian Crist'], ['sonia.durgan', 'Sonia Durgan'],
        ['amalia74', 'Amalia Ortiz'], ['estell12', 'Estell Kemmer'], ['shaun.g', 'Shaun Greenholt'],
        ['nkilback', 'Nora Kilback'], ['ursula.n', 'Ursula Nienow'], ['rath.reed', 'Reed Rath'],
        ['cindy.fadel', 'Cindy Fadel'], ['hmayer', 'Hans Mayer'], ['alessandra.l', 'Alessandra Lockman'],
        ['gerlach.s', 'Sidney Gerlach'],
    ];

    private const OPERATORS = ['superadmin', 'operator', 'rina.cs', 'dimas.fin'];

    private const CHANNELS = ['VA', 'QRIS', 'MANUAL'];

    private const AMOUNTS = [50, 100, 150, 200, 250, 500, 750, 1000, 1500, 2500, 5000];

    /**
     * Every row, newest request first.
     *
     * @return list<ShowcaseTransaction>
     */
    public static function rows(CarbonImmutable $today): array
    {
        mt_srand(self::SEED);
        $end = $today->endOfDay();
        $rows = [];

        for ($id = 1; $id <= self::COUNT; $id++) {
            $player = self::PLAYERS[mt_rand(0, count(self::PLAYERS) - 1)];
            $type = mt_rand(1, 5) <= 3 ? 'deposit' : 'withdraw';
            $status = self::STATUSES[[0, 0, 0, 0, 0, 0, 1, 1, 2, 3][mt_rand(0, 9)]];
            $requested = $end->subSeconds(mt_rand(0, 30 * 86400 - 1));
            $processed = $status === 'pending' ? null : $requested->addSeconds(mt_rand(30, 900));
            $account = str_pad((string) mt_rand(0, 9_999_999_999), 10, '0', STR_PAD_LEFT);

            $rows[] = [
                'id' => $id,
                'ref' => sprintf('TRX-%08X', mt_rand(0, 0x7FFFFFFF)),
                'channel' => self::CHANNELS[mt_rand(0, 2)].' · '.mt_rand(100000, 999999),
                'username' => $player[0],
                'fullname' => $player[1],
                'type' => $type,
                'bank' => self::BANKS[mt_rand(0, count(self::BANKS) - 1)],
                'account' => implode(' ', str_split($account, 4)),
                'amount' => self::AMOUNTS[mt_rand(0, count(self::AMOUNTS) - 1)] * 1000,
                'status' => $status,
                'requested_at' => $requested->format('Y-m-d H:i:s'),
                'requested_by' => $type === 'withdraw' ? self::OPERATORS[mt_rand(0, 1)] : 'system',
                'processed_at' => $processed?->format('Y-m-d H:i:s'),
                'processed_by' => $processed === null ? null : self::OPERATORS[mt_rand(0, 3)],
            ];
        }

        mt_srand();
        usort($rows, fn (array $a, array $b): int => strcmp($b['requested_at'], $a['requested_at']));

        return $rows;
    }
}
