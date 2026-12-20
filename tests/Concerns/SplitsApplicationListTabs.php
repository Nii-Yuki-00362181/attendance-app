<?php

namespace Tests\Concerns;

use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * 申請一覧画面は「承認待ち」「承認済み」の両タブを同じ HTML に出力しているため、タブごとに切り出して検証する。
 */
trait SplitsApplicationListTabs
{
    protected function pendingTabHtml(TestResponse $response): string
    {
        return Str::between($response->getContent(), 'id="content1"', 'id="content2"');
    }

    protected function approvedTabHtml(TestResponse $response): string
    {
        return Str::after($response->getContent(), 'id="content2"');
    }
}
