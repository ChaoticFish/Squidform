<?php

/**
 * Test only (e2e-fixes2): fails with MariaDB's deadlock error the first time it
 * runs for a submission, then works, so the save's retry (1.1.0) is exercised.
 * Its marker file sits next to it and is removed by the test.
 */

namespace SquidFormHandler;

use SquidForm\Component\SquidForm\Administrator\Engine\ActionResult;
use SquidForm\Component\SquidForm\Administrator\Engine\Context;
use SquidForm\Component\SquidForm\Administrator\Engine\Handler\AbstractHandler;

\defined('_JEXEC') or die;

final class FakeDeadlock extends AbstractHandler
{
    public function label(): string
    {
        return 'Fake deadlock (test)';
    }

    public function description(): string
    {
        return 'Test only.';
    }

    public function settings(): array
    {
        return [];
    }

    public function run(Context $ctx, array $settings): ActionResult
    {
        $mark = __DIR__ . '/FakeDeadlock.tries';
        $n    = is_file($mark) ? (int) file_get_contents($mark) : 0;
        file_put_contents($mark, (string) ($n + 1));

        if ($n === 0) {
            throw new \RuntimeException('Deadlock found when trying to get lock; try restarting transaction', 1213);
        }

        return ActionResult::success();
    }
}
