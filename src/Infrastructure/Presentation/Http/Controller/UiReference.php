<?php

/**
 * The file is part of the "webifycms/app", WebifyCMS extension package.
 *
 * @see https://webifycms.com
 *
 * @copyright Copyright (c) 2023 - Present WebifyCMS
 * @license https://webifycms.com/license
 * @author Mohammed Shifreen <mshifreen@gmail.com>
 */
declare(strict_types=1);

namespace App\Infrastructure\Presentation\Http\Controller;

use Psr\Http\Message\{ResponseFactoryInterface, ResponseInterface, ServerRequestInterface, StreamFactoryInterface};
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Presentation\Http\Controller\Controller;

/**
 * Shows the theme's interface reference page.
 *
 * The page comes from the active theme (`templates/ui.php`); this controller
 * just opens the door to it. The route is only added outside production, so
 * the reference is never part of a public site.
 */
final readonly class UiReference extends Controller
{
	public function __construct(
		ResponseFactoryInterface $responseFactory,
		StreamFactoryInterface $streamFactory,
		ViewInterface $view,
	) {
		parent::__construct($responseFactory, $streamFactory, $view);
	}

	/**
	 * Shows the reference page.
	 */
	public function __invoke(ServerRequestInterface $request): ResponseInterface
	{
		return $this->render('ui', ['title' => 'Canvas UI reference']);
	}
}
