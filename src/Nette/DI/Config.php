<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Nette\DI;

use h4kuna\Exchange\Driver\Cnb\Day;
use h4kuna\Format\Number\Parameters\ZeroClear;
use h4kuna\Format\Number\Round;

/**
 * @phpstan-type currency array{unit?: string, mask?: string, showUnitIfEmpty?: bool, nbsp?: bool, decimals?: int, decimalPoint?: string, thousandsSeparator?: string, zeroIsEmpty?: bool, emptyValue?: string, zeroClear?: int|ZeroClear, round?: int|Round|null}
 */
final class Config
{

	public bool $strict = true;

	public float|int $vat = 21;

	public string $driver = Day::class;

	/**
	 * @var array<currency>
	 */
	public array $defaultFormat = [];

	/**
	 * @var array<string, currency>
	 */
	public array $currencies = [
		'czk' => ['unit' => 'Kč'],
		'eur' => ['unit' => '€', 'mask' => '⎵ 1'],
		'usd' => ['unit' => '$', 'mask' => '⎵1'],
	];

	public string $tempDir;

	public bool $session = false;

	public string $managerParameter = 'currency';

	/**
	 * @var array<string, string>
	 */
	public array $filters = [
		'currency' => 'currency',
		'currencyTo' => 'currencyTo',
		'vat' => 'vat',
		'vatTo' => 'vatTo',
	];

}
