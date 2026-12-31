<?php

namespace App\Traits;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/** The table of a report whose rows are worked out in PHP. For components with WithPagination and WithPrintMode. */
trait HasReportTable
{
    /** Rows without a value for the column come last either way. */
    protected function sortRows(Collection $rows, string $field, string $direction): Collection
    {
        [$filled, $empty] = $rows->partition(fn (array $row) => $row[$field] !== null);

        return $filled->sortBy(fn (array $row) => is_string($row[$field]) ? mb_strtolower($row[$field]) : $row[$field], SORT_REGULAR, $direction === 'desc')
            ->concat($empty)->values();
    }

    /** One page of rows, or every row while printing. */
    protected function paginateRows(Collection $rows): LengthAwarePaginator
    {
        if ($this->printing) {
            return new LengthAwarePaginator($rows->take(self::PRINT_ROW_LIMIT), $rows->count(), self::PRINT_ROW_LIMIT, 1);
        }
        $perPage = $this->rowsPerPage();
        $page = min(max(1, (int) $this->getPage()), max(1, (int) ceil($rows->count() / $perPage)));

        return new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page);
    }

    /** The value comes from the browser, so accept only the sizes on offer. */
    protected function rowsPerPage(): int
    {
        return in_array((int) $this->perPage, [10, 25, 50, 100], true) ? (int) $this->perPage : 25;
    }
}
