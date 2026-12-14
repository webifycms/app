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

namespace App\Test\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

/**
 * Architecture tests that enforce DDD and clean architecture principles.
 *
 * Domain is the innermost layer — it must not know about Application or Infrastructure.
 * Application sits between Domain and Infrastructure.
 * Contract is a shared kernel that can be referenced by all layers.
 * Infrastructure implements Domain interfaces (Dependency Inversion).
 *
 * NOTE: `App\Application` and `App\Domain` are reserved, empty folders in the
 * skeleton. Both rules below therefore pass without testing anything today.
 * They are kept as guardrails for the first use case or domain rule added to a
 * site, and they must not reach into any package's Infrastructure folder.
 *
 * Do not mistake a green run here for blanket architectural enforcement; when a
 * rule's namespace is empty, prove it bites by injecting a temporary violation
 * and checking that `composer analyse` reports a `phpat.` error, then revert.
 *
 * @internal
 */
final class ArchitectureSpec
{
	/**
	 * Domain classes must not depend on Application or Infrastructure.
	 * Dependency on Contract (shared kernel) is permitted.
	 */
	public function testDomainDoesNotDependOnApplicationOrInfrastructure(): Rule
	{
		return PHPat::rule()
			->classes(Selector::inNamespace('App\Domain'))
			->shouldNot()
			->dependOn()
			->classes(
				Selector::inNamespace('App\Application'),
				Selector::inNamespace('App\Infrastructure'),
				Selector::inNamespace('~(^|\\\)Infrastructure(\\\|$)~', true),
			)
			->because('Domain is the innermost layer and must not depend on outer layers')
		;
	}

	/**
	 * Application classes must not depend on Infrastructure classes, whether
	 * they live in this package or in the kernel.
	 */
	public function testApplicationDoesNotDependOnInfrastructure(): Rule
	{
		return PHPat::rule()
			->classes(Selector::inNamespace('App\Application'))
			->shouldNot()
			->dependOn()
			->classes(
				Selector::inNamespace('App\Infrastructure'),
				Selector::inNamespace('~(^|\\\)Infrastructure(\\\|$)~', true),
			)
			->because('Application should not depend on Infrastructure details')
		;
	}
}
