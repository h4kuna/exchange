<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Fixtures;

use h4kuna\Exchange\Nette\DI\ExchangeExtension;
use Nette\Bridges\ApplicationDI\ApplicationExtension;
use Nette\Bridges\ApplicationDI\LatteExtension;
use Nette\Bridges\HttpDI\HttpExtension;
use Nette\Bridges\HttpDI\SessionExtension;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Nette\DI\ContainerLoader;
use Nette\Routing\SimpleRouter;
use function assert;
use function md5;
use function serialize;
use function uniqid;
use const TEMP_DIR;

final class ContainerFactory
{

	/**
	 * @param array<string, mixed> $exchange
	 * @param array<int|string, mixed> $services
	 */
	public static function create(
		array $exchange,
		array $services,
	): Container
	{
		return self::load($exchange, $services, static function (): void {
		});
	}

	/**
	 * @param array<string, mixed> $exchange
	 * @param array<int|string, mixed> $services
	 */
	public static function createWithApplication(
		array $exchange,
		array $services,
	): Container
	{
		$services[] = SimpleRouter::class;

		return self::load($exchange, $services, static function (Compiler $compiler): void {
			$compiler->addExtension('http', new HttpExtension());
			$compiler->addExtension('latte', new LatteExtension(TEMP_DIR));
			$compiler->addExtension('session', new SessionExtension());
			$compiler->addExtension('application', new ApplicationExtension());
		});
	}

	/**
	 * @param array<string, mixed> $exchange
	 * @param array<int|string, mixed> $services
	 * @param callable(Compiler): void $setup
	 */
	private static function load(
		array $exchange,
		array $services,
		callable $setup,
	): Container
	{
		$exchange['tempDir'] = TEMP_DIR . '/' . uniqid('nette', true);

		$loader = new ContainerLoader(TEMP_DIR, true);
		$class = $loader->load(static function (Compiler $compiler) use ($exchange, $services, $setup): null {
			$compiler->addExtension('exchange', new ExchangeExtension());
			$setup($compiler);
			$compiler->addConfig(['exchange' => $exchange, 'services' => $services]);

			return null;
		}, md5(serialize([$exchange, $services])));

		$container = new $class();
		assert($container instanceof Container);

		return $container;
	}

}
