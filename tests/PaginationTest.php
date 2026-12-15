<?php

use App\Util\Pagination;
use Illuminate\Http\Request;

class PaginationTest extends TestCase
{
    public function testShouldKeepThePageSizeWithinLimits()
    {
        foreach (['-5' => 1, '0' => 1, '25' => 25, '100000' => 100, 'abc' => 10] as $sent => $used) {
            $request = new Request(['page_size' => (string) $sent]);
            $this->assertSame($used, Pagination::getInstance($request)->getPageSize(), "page_size={$sent}");
        }
    }
}
