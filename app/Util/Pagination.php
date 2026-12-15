<?php
namespace App\Util;

use Illuminate\Http\Request;

/**
 * @apiDefine RequestPagination
 * @apiQuery {Number} [pageSize]
 * @apiQuery {Number} [currentPage]
 */
class Pagination
{
    const DEFAULT_PAGE_SIZE = 10;
    const MAX_PAGE_SIZE = 100;

    private $pageSize;

    public function __construct(Request $request)
    {
        $size = filter_var($request->get('page_size'), FILTER_VALIDATE_INT);
        $this->pageSize = $size === false ? self::DEFAULT_PAGE_SIZE : max(1, min($size, self::MAX_PAGE_SIZE));
    }

    public function getPageSize()
    {
        return $this->pageSize;
    }

    public static function getInstance(Request $request)
    {
        return new Pagination($request);
    }
}
