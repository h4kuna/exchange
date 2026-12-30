<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Tests;

use Closure;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use h4kuna\Exchange\Exceptions\LogicException;
use h4kuna\Exchange\Exceptions\ServerResponseException;
use h4kuna\Exchange\Utils;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';

final class UtilsTest extends TestCase
{

	/**
	 * @return array<string|int, array{0: Closure(static):void}>
	 */
	public function dataCountTTL(): array
	{
		return [
			[
				static function (self $self): void {
					$self->assertCountTTL(
						901,
						new DateTime('+901 seconds'),
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertCountTTL(
						87_300,
						new DateTime('+900 seconds'),
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertCountTTL(
						87_300,
						new DateTime('2023-01-01 14:45:00'),
						(new DateTime('2023-01-01 14:45:00, -900 seconds'))->getTimestamp(),
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertCountTTL(
						901,
						new DateTime('2023-01-01 14:45:00'),
						(new DateTime('2023-01-01 14:45:00, -901 seconds'))->getTimestamp(),
					);
				},
			],
		];
	}

	/**
	 * @param Closure(static):void $assert
	 *
	 * @dataProvider dataCountTTL
	 */
	public function testCountTTL(Closure $assert): void
	{
		$assert($this);
	}

	public function assertCountTTL(
		int $expectedTime,
		DateTime $from,
		int $time = 0,
	): void
	{
		if ($time === 0) {
			Assert::same($expectedTime, Utils::countTTL($from, 900));
		} else {
			Assert::same($expectedTime, Utils::countTTL($from, 900, $time));
		}
	}

	/**
	 * @return array<string|int, array{0: Closure(static):void}>
	 */
	public function dataToImmutable(): array
	{
		return [
			[
				static function (self $self): void {
					$self->assertToImmutable(
						null,
						null,
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertToImmutable(
						null,
						new DateTime(),
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertToImmutable(
						null,
						new DateTimeImmutable(),
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertToImmutable(
						null,
						new DateTimeImmutable('now', new DateTimeZone('America/Adak')),
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertToImmutable(
						'1986-12-30T15:16:17+01:00',
						new DateTimeImmutable('1986-12-30 15:16:17'),
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertToImmutable(
						'1986-12-30T15:16:17+01:00',
						new DateTime('1986-12-30 15:16:17', new DateTimeZone('Europe/Berlin')),
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertToImmutable(
						'1986-12-30T15:16:17+01:00',
						new DateTimeImmutable('1986-12-30 15:16:17', new DateTimeZone('Europe/Berlin')),
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertToImmutable(
						'1986-12-31T02:16:17+01:00',
						new DateTime('1986-12-30 15:16:17', new DateTimeZone('America/Adak')),
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertToImmutable(
						'2022-07-11T00:30:00+02:00',
						new DateTimeImmutable('2022-07-10T23:30:00+01:00'),
					);
				},
			],
			[
				static function (self $self): void {
					$self->assertToImmutable(
						'2022-12-10T23:30:00+01:00',
						new DateTimeImmutable('2022-12-11T00:30:00+02:00'),
					);
				},
			],
		];
	}

	/**
	 * @param Closure(static):void $assert
	 *
	 * @dataProvider dataToImmutable
	 */
	public function testToImmutable(Closure $assert): void
	{
		$assert($this);
	}

	public function assertToImmutable(
		?string $expected,
		?DateTimeInterface $date,
	): void
	{
		Assert::same($expected, Utils::toImmutable($date, new DateTimeZone('Europe/Prague'))?->format(DateTimeInterface::RFC3339));
	}

	/**
	 * @return array<string, array{string, string, bool}>
	 */
	protected function provideIsLate(): array
	{
		return [
			'before refresh' => ['2026-12-28', '2026-12-29 14:29:59', false],
			'late' => ['2026-12-28', '2026-12-29 14:30:00', true],
			'late in the evening' => ['2026-12-28', '2026-12-29 23:59:59', true],
			'published' => ['2026-12-29', '2026-12-29 14:32:00', false],
			'friday' => ['2026-12-31', '2027-01-01 15:00:00', true],
			'saturday' => ['2027-01-01', '2027-01-02 15:00:00', false],
			'sunday' => ['2027-01-01', '2027-01-03 15:00:00', false],
			'monday before refresh' => ['2027-01-01', '2027-01-04 09:00:00', false],
		];
	}

	/**
	 * @dataProvider provideIsLate
	 */
	public function testIsLate(
		string $validFor,
		string $now,
		bool $expected,
	): void
	{
		$now = new DateTimeImmutable($now);

		Assert::same($expected, Utils::isLate(new DateTimeImmutable($validFor), $now->setTime(14, 30), $now));
	}

	public function testCreateFromFormat(): void
	{
		$timeZone = new DateTimeZone('Europe/Prague');

		Assert::same('2022-12-21T00:00:00+01:00', Utils::createFromFormat('!Y-m-d', '2022-12-21', $timeZone)->format(DateTimeInterface::RFC3339));
		Assert::exception(
			static fn () => Utils::createFromFormat('!Y-m-d', '21.12.2022', $timeZone),
			ServerResponseException::class,
			'Can not create DateTime object from source "21.12.2022" with format "!Y-m-d".',
		);
	}

	public function testInvalidTimeZone(): void
	{
		Assert::exception(static fn () => Utils::createTimeZone('Foo/Bar'), LogicException::class, 'Invalid time zone "Foo/Bar".');
	}

	public function testInvalidRefresh(): void
	{
		$timeZone = new DateTimeZone('Europe/Prague');

		Assert::exception(static fn () => Utils::nextRefresh(new DateTimeImmutable(), 'foo', $timeZone), LogicException::class, 'Invalid date "foo".');
	}

}

(new UtilsTest())->run();
