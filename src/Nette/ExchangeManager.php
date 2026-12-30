<?php declare(strict_types = 1);

namespace h4kuna\Exchange\Nette;

use h4kuna\Exchange\Exchange;
use Nette\Http\IRequest;
use Nette\Http\IResponse;
use Nette\Http\SessionSection;
use Nette\InvalidStateException;
use function is_string;
use function strtoupper;

class ExchangeManager
{

	private const string EMPTY_CODE = '';

	/**
	 * @var array<callable(mixed $presenter, string $code): void>
	 */
	public array $onChangeCurrency = [];

	protected ?SessionSection $session = null;

	protected string $parameter = 'currency';


	public function __construct(
		private Exchange $exchange,
		private IRequest $request,
		private IResponse $response,
	)
	{
	}

	public function setParameter(string $parameter): void
	{
		$this->parameter = $parameter;
	}

	/**
	 * @throws InvalidStateException the headers were already sent
	 */
	public function init(mixed $presenter): void
	{
		$code = $this->setCurrency($this->getQuery());
		if ($code === self::EMPTY_CODE) {
			if ($this->initCookie() === self::EMPTY_CODE) {
				$this->initSession();
			}
		} else {
			foreach ($this->onChangeCurrency as $handler) {
				$handler($presenter, $code);
			}
		}
	}

	/**
	 * @throws InvalidStateException the headers were already sent
	 */
	public function setCurrency(string $code): string
	{
		if ($code === self::EMPTY_CODE) {
			return self::EMPTY_CODE;
		}
		$code = strtoupper($code);

		if ($this->exchange->offsetExists($code) === false) {
			return self::EMPTY_CODE;
		}

		$this->saveCookie($code);
		$this->saveSession($code);

		return $code;
	}

	/**
	 * @throws InvalidStateException the headers were already sent
	 */
	protected function saveCookie(string $code): void
	{
		$this->response->setCookie($this->parameter, $code, '+6 month');
	}

	protected function saveSession(string $code): void
	{
		if ($this->session === null) {
			return;
		}
		$this->session->set($this->parameter, $code);
		$this->session->setExpiration('+1 days');
	}

	protected function getQuery(): string
	{
		return self::toCode($this->request->getQuery($this->parameter));
	}

	/**
	 * @throws InvalidStateException the headers were already sent
	 */
	private function initCookie(): string
	{
		$code = $this->setCurrency($this->getCookie());
		if ($code === self::EMPTY_CODE) {
			$this->deleteCookie();
		}

		return $code;
	}

	protected function getCookie(): string
	{
		return self::toCode($this->request->getCookie($this->parameter));
	}

	/**
	 * @throws InvalidStateException the headers were already sent
	 */
	protected function deleteCookie(): void
	{
		$this->response->deleteCookie($this->parameter);
	}

	/**
	 * @throws InvalidStateException the headers were already sent
	 */
	private function initSession(): void
	{
		if ($this->session === null) {
			return;
		}
		$this->setCurrency($this->getSession());
	}

	protected function getSession(): string
	{
		if ($this->session === null) {
			return self::EMPTY_CODE;
		}

		return self::toCode($this->session->get($this->parameter));
	}

	/**
	 * The value comes from the user, it may be also an array.
	 */
	private static function toCode(mixed $value): string
	{
		if (is_string($value)) {
			return $value;
		}

		return self::EMPTY_CODE;
	}

	public function setSession(SessionSection $session): void
	{
		$this->session = $session;
	}

}
