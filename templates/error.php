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

use Webify\Base\Infrastructure\Contract\View\ViewInterface;

/**
 * @var ViewInterface $view
 * @var int           $statusCode
 * @var string        $statusText
 */
?>
<div class="code"><?= $statusCode; ?></div>
<div class="text"><?= $statusText; ?></div>
<p>Sorry, something went wrong. The page you are looking for might have been moved or no longer exists.</p>
<a href="<?= $view->path('/'); ?>" class="button">Back to Home</a>
