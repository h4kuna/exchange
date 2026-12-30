<?php declare(strict_types = 1);

namespace h4kuna\Exchange;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use h4kuna\Exchange\Exceptions\LogicException;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use Nette\StaticClass;
use Nette\Utils\DateTime as NetteDateTime;
use Throwable;
use function array_flip;
use function array_map;
use function strtoupper;
use function time;

final class Utils
{

	use StaticClass;

	public const string DateFormat = 'Y-m-d';

	public const int CacheMinutes = NetteDateTime::MINUTE * 30;


	public static function createTimeZone(string|DateTimeZone $timeZone): DateTimeZone
	{
		if ($timeZone instanceof DateTimeZone) {
			return $timeZone;
		}

		try {
			return new DateTimeZone($timeZone);
		} catch (Throwable $e) {
			throw new LogicException("Invalid time zone \"$timeZone\".", $e);
		}
	}

	public static function createDateTime(
		string $value,
		DateTimeZone $timeZone,
	): DateTimeImmutable
	{
		try {
			return new DateTimeImmutable($value, $timeZone);
		} catch (Throwable $e) {
			throw new LogicException("Invalid date \"$value\".", $e);
		}
	}

	public static function toImmutable(
		?DateTimeInterface $date,
		DateTimeZone $timeZone,
	): ?DateTimeImmutable
	{
		if ($date === null) {
			return null;
		}

		$date = DateTimeImmutable::createFromInterface($date)->setTimezone($timeZone);

		if (self::isTodayAndFuture($date, $timeZone)) {
			return null;
		}

		return $date;
	}

	public static function isTodayAndFuture(
		DateTimeInterface $date,
		DateTimeZone $timeZone,
	): bool
	{
		return $date->format(self::DateFormat) >= (self::now($timeZone))->format(self::DateFormat);
	}

	/**
	 * The bank may publish the rates later than expected, old rates must not be stored until the next day.
	 */
	public static function nextRefresh(
		DateTimeImmutable $validFor,
		string $refresh,
		DateTimeZone $timeZone,
	): string
	{
		if (self::isLate($validFor, self::createDateTime($refresh, $timeZone), self::now($timeZone))) {
			return 'now';
		}

		return $refresh;
	}

	/**
	 * The rates for today should have been published, but they were not. A holiday looks the same.
	 */
	public static function isLate(
		DateTimeImmutable $validFor,
		DateTimeImmutable $refresh,
		DateTimeImmutable $now,
	): bool
	{
		if ($now < $refresh) {
			return false;
		}

		if ((int) $now->format('N') > 5) { // weekend
			return false;
		}

		return $validFor->format(self::DateFormat) < $now->format(self::DateFormat);
	}

	public static function now(DateTimeZone $timeZone): DateTimeImmutable
	{
		return new DateTimeImmutable('now', $timeZone);
	}

	/**
	 * @throws ServerResponseException
	 */
	public static function createFromFormat(
		string $format,
		string $value,
		DateTimeZone $timezone,
	): DateTimeImmutable
	{
		$date = DateTimeImmutable::createFromFormat($format, $value, $timezone);
		if ($date === false) {
			throw ServerResponseException::forInvalidDate($value, $format);
		}

		return $date;
	}

	/**
	 * ['czk', 'eur'] => ['CZK' => 0, 'EUR' => 1]
	 *
	 * @param array<string> $currencies
	 * @return array<string, int>
	 */
	public static function transformCurrencies(array $currencies): array
	{
		return array_flip(array_map(static fn (string $v) => strtoupper($v), $currencies));
	}

	/**
	 * @param int $beforeExpiration // 900 seconds -> 15 minutes
	 */
	public static function countTTL(
		DateTime $dateTime,
		int $beforeExpiration = 900,
		?int $time = null,
	): int
	{
		$time ??= time();
		if (($dateTime->getTimestamp() - $beforeExpiration) <= $time) {
			$dateTime->modify('+1 day');
		}

		return $dateTime->getTimestamp() - $time;
	}

}
