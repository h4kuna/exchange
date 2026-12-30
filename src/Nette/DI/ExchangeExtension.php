<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Nette\DI;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use h4kuna\CriticalCache\PSR16\CacheLockingFactoryInterface;
use h4kuna\CriticalCache\PSR16\Locking\CacheLockingFactory;
use h4kuna\Dir\Dir;
use h4kuna\Dir\TempDir;
use h4kuna\Exchange\ApiClient;
use h4kuna\Exchange\Download\SourceDownload;
use h4kuna\Exchange\Download\SourceDownloadInterface;
use h4kuna\Exchange\Exceptions\MissingDependencyException;
use h4kuna\Exchange\Exchange;
use h4kuna\Exchange\ExchangeFactory;
use h4kuna\Exchange\Http\Hydrator\XmlHydrator;
use h4kuna\Exchange\Nette\ExchangeManager;
use h4kuna\Exchange\Nette\Filters;
use h4kuna\Exchange\RatingList\CacheEntity;
use h4kuna\Exchange\RatingList\RatingListCache;
use h4kuna\Exchange\Utils;
use h4kuna\Format\Number\Formats;
use h4kuna\Format\Number\Formatters\NumberFormatter;
use h4kuna\Format\Number\Percentage;
use Nette\DI\CompilerExtension;
use Nette\DI\Definitions\FactoryDefinition;
use Nette\DI\Definitions\ServiceDefinition;
use Nette\DI\Definitions\Statement;
use Nette\DI\MissingServiceException;
use Nette\Http\Request;
use Nette\Http\Response;
use Nette\Http\Session;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Override;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use function array_key_first;
use function array_keys;
use function assert;
use function is_string;
use function strtoupper;

/**
 * @property-read Config $config
 */
final class ExchangeExtension extends CompilerExtension
{

	#[Override]
	public function getConfigSchema(): Schema
	{
		$path = $this->getContainerBuilder()->parameters['tempDir'] ?? '';
		assert(is_string($path));

		$tempDir = new TempDir($path);

		$config = new Config();
		$config->tempDir = $tempDir->create()->getDir();

		return Expect::from($config);
	}

	#[Override]
	public function loadConfiguration(): void
	{
		$this->buildRatingListCache();

		$this->buildExchange();

		$this->buildFormats();

		$this->buildFilters();

		$this->buildVat();
	}

	private function buildRatingListCache(): void
	{
		$this->buildCache();
		$this->buildApiClient();
		$this->buildSourceDownload();

		$allowed = [];
		if ($this->config->strict) {
			$allowed = Utils::transformCurrencies(array_keys($this->config->currencies));
		}

		$this->getContainerBuilder()
			->addDefinition($this->prefix('rating.list.cache'))
			->setFactory(RatingListCache::class)
			->setArguments([
				'cache' => $this->prefix('@cache'),
				'sourceDownload' => $this->prefix('@source.download'),
				'allowedCurrencies' => $allowed,
			]);
	}

	private function buildCache(): void
	{
		$this->buildCacheFactory();

		$this->getContainerBuilder()
			->addDefinition($this->prefix('cache'))
			->setFactory([$this->prefix('@cache.locking.factory'), 'create'])
			->setAutowired(false);
	}

	private function buildCacheFactory(): void
	{
		$this->getContainerBuilder()
			->addDefinition($this->prefix('cache.locking.factory'))
			->setType(CacheLockingFactoryInterface::class)
			->setCreator(CacheLockingFactory::class, [new Statement(Dir::class, [$this->config->tempDir])])
			->setAutowired(false);
	}

	private function buildApiClient(): void
	{
		$this->getContainerBuilder()
			->addDefinition($this->prefix('api.client'))
			->setFactory(ApiClient::class, [
				'httpClient' => $this->prefix('@http.client'),
				'requestFactory' => $this->prefix('@http.request.factory'),
				'xmlHydrator' => new Statement(XmlHydrator::class),
			]);
	}

	private function buildSourceDownload(): void
	{
		$this->getContainerBuilder()
			->addDefinition($this->prefix('source.download'))
			->setType(SourceDownloadInterface::class)
			->setFactory(SourceDownload::class)
			->setArguments([
				'apiClient' => $this->prefix('@api.client'),
			]);
	}

	private function buildExchange(): void
	{
		$from = array_key_first($this->config->currencies);

		$this->getContainerBuilder()
			->addDefinition($this->prefix('exchange'))
			->setFactory(Exchange::class)
			->setArguments([
				'from' => $from,
				'ratingList' => new Statement([
					$this->prefix('@rating.list.cache'),
					'build',
				], [
					new Statement(CacheEntity::class, [
						null,
						new Statement($this->config->driver),
					]),
				]),
			]);
	}

	private function buildFormats(): void
	{
		$formatsData = [];
		foreach ($this->config->currencies as $code => $entity) {
			if ($entity === []) {
				continue; // the default format is used
			}
			$formatsData[strtoupper($code)] = new Statement(NumberFormatter::class, $entity);
		}

		$formats = $this->getContainerBuilder()
			->addDefinition($this->prefix('formats'))
			->setFactory(Formats::class, [$formatsData])
			->setAutowired(false);

		$defaultFormat = $this->config->defaultFormat;
		if ($defaultFormat !== []) {
			$formats->addSetup('setDefault', [
				new Statement(NumberFormatter::class, $defaultFormat),
			]);
		}
	}

	private function buildFilters(): void
	{
		$this->getContainerBuilder()
			->addDefinition($this->prefix('filters'))
			->setFactory(Filters::class, [
				'exchange' => $this->prefix('@exchange'),
				'formats' => $this->prefix('@formats'),
				'tax' => $this->prefix('@vat'),
			])
			->setAutowired(false);
	}

	private function buildVat(): void
	{
		$this->getContainerBuilder()
			->addDefinition($this->prefix('vat'))
			->setFactory(Percentage::class, [$this->config->vat])
			->setAutowired(false);
	}

	#[Override]
	public function beforeCompile(): void
	{
		$this->buildBeforeClient();
		$this->buildBeforeRequestFactory();
		$this->buildBeforeExchangeManager();

		$builder = $this->getContainerBuilder();
		if ($builder->hasDefinition('application.application') && $builder->hasDefinition($this->prefix('exchange.manager'))) {
			$application = $builder->getDefinition('application.application');
			assert($application instanceof ServiceDefinition);
			$application->addSetup(new Statement('$service->onPresenter[] = function ($application, $presenter) {?->init($presenter);}', [$this->prefix('@exchange.manager')]));
		}

		if ($builder->hasDefinition('latte.latteFactory')) {
			$this->registerLatteFilters();
		}
	}

	private function buildBeforeClient(): void
	{
		$this->buildAndCheckIfExists('http.client', ClientInterface::class, static function (
			ServiceDefinition $definition,
		): void {
			MissingDependencyException::guzzleClient();
			$definition->setFactory(Client::class, [ExchangeFactory::GuzzleOptions]);
		});
	}

	/**
	 * @param class-string $type
	 * @param callable(ServiceDefinition): void $factory
	 */
	private function buildAndCheckIfExists(
		string $serviceName,
		string $type,
		callable $factory,
	): void
	{
		$builder = $this->getContainerBuilder();

		$serviceName = $this->prefix($serviceName);
		if ($builder->hasDefinition($serviceName)) {
			return;
		}

		$service = $builder->getByType($type);
		if ($service !== null) {
			$builder->addAlias($serviceName, $service);
			return;
		}

		$definition = $builder
			->addDefinition($serviceName)
			->setType($type)
			->setAutowired(false);
		$factory($definition);
	}

	private function buildBeforeRequestFactory(): void
	{
		$this->buildAndCheckIfExists('http.request.factory', RequestFactoryInterface::class, static function (
			ServiceDefinition $definition,
		): void {
			MissingDependencyException::guzzleFactory();
			$definition->setFactory(HttpFactory::class);
		});
	}

	private function buildBeforeExchangeManager(): void
	{
		$builder = $this->getContainerBuilder();
		try {
			$builder->getByType(Request::class, true);
			$builder->getByType(Response::class, true);
			$builder->getByType(Session::class, true);
		} catch (MissingServiceException $e) {
			return;
		}

		$exchangeManager = $builder
			->addDefinition($this->prefix('exchange.manager'))
			->setFactory(ExchangeManager::class)
			->addSetup('setParameter', [$this->config->managerParameter])
			->setAutowired(false);

		if ($this->config->session) {
			$exchangeManager->addSetup('setSession', [new Statement('?->getSection(\'h4kuna.exchange\')', ['@session.session'])]);
		}
	}

	private function registerLatteFilters(): void
	{
		$latte = $this->getContainerBuilder()
			->getDefinition('latte.latteFactory');
		assert($latte instanceof FactoryDefinition);
		$latte = $latte->getResultDefinition();

		if ($this->config->filters['currency'] !== '') {
			$latte->addSetup('addFilter', [
				$this->config->filters['currency'],
				[$this->prefix('@filters'), 'format'],
			]);
		}
		if ($this->config->filters['currencyTo'] !== '') {
			$latte->addSetup('addFilter', [
				$this->config->filters['currencyTo'],
				[$this->prefix('@filters'), 'formatTo'],
			]);
		}
		if ($this->config->filters['vat'] !== '') {
			$latte->addSetup('addFilter', [
				$this->config->filters['vat'],
				[$this->prefix('@filters'), 'formatVat'],
			]);
		}
		if ($this->config->filters['vatTo'] !== '') {
			$latte->addSetup('addFilter', [
				$this->config->filters['vatTo'],
				[$this->prefix('@filters'), 'formatVatTo'],
			]);
		}
	}

}
