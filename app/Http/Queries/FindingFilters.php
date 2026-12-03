<?php

namespace App\Http\Queries;

use App\Enums\FindingSeverity;
use App\Enums\FindingStatus;
use App\Enums\Reachability;
use App\Models\Finding;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The filters of every findings list: the global one and the ones on a target,
 * a repository or a scan. Values come from the query string, so a view can be shared.
 */
class FindingFilters
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(public readonly array $values) {}

    public static function fromRequest(Request $request, string $prefix = ''): self
    {
        $get = fn (string $key) => $request->query($prefix.$key);
        $list = function (string $key) use ($get): array {
            $value = $get($key);

            if (is_string($value)) {
                $value = explode(',', $value);
            }

            return array_values(array_filter(array_map('strval', (array) ($value ?? [])), 'filled'));
        };

        $status = (string) ($get('status') ?? 'open');

        return new self([
            'status' => in_array($status, ['open', 'ack', 'fixed', 'false_positive', 'all'], true) ? $status : 'open',
            'severity' => array_values(array_intersect($list('severity'), ['high', 'medium', 'low'])),
            'source' => $list('source'),
            'target' => is_string($get('target')) ? $get('target') : null,
            'repository' => is_string($get('repository')) ? $get('repository') : null,
            'reachability' => in_array($get('reachability'), ['reachable', 'unreachable', 'unknown'], true) ? $get('reachability') : null,
            'passed' => in_array($get('passed'), ['show', 'only'], true) ? $get('passed') : 'hide',
            'q' => is_string($get('q')) ? mb_substr(trim($get('q')), 0, 120) : '',
            'sort' => in_array($get('sort'), ['severity', '-severity', 'created_at', '-created_at', 'title', '-title'], true) ? $get('sort') : '-severity',
        ]);
    }

    /**
     * @param  Builder<Finding>  $query
     * @return Builder<Finding>
     */
    public function apply(Builder $query, bool $withStatus = true): Builder
    {
        $v = $this->values;

        match ($v['passed']) {
            'show' => $query->where(fn (Builder $q) => $q->whereNull('category')->orWhere('category', '!=', 'scan_diff')),
            'only' => $query->where('category', 'passed'),
            default => $query->issues(),
        };

        if ($withStatus && $v['status'] !== 'all') {
            $query->where('status', FindingStatus::from($v['status']));
        }

        if ($v['severity'] !== []) {
            $query->whereIn('severity', $v['severity']);
        }

        if ($v['source'] !== []) {
            $query->whereIn('source', $v['source']);
        }

        if ($v['target']) {
            $query->where('asset_id', $v['target']);
        }

        if ($v['repository']) {
            $query->where('repository_id', $v['repository']);
        }

        if ($v['reachability']) {
            $query->where('reachability', Reachability::from($v['reachability']));
        }

        if ($v['q'] !== '') {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $v['q']).'%';
            $query->where(fn (Builder $q) => $q
                ->where('title', 'like', $term)
                ->orWhere('cve', 'like', $term)
                ->orWhere('source', 'like', $term)
                ->orWhereHas('asset', fn (Builder $a) => $a->where('value', 'like', $term))
                ->orWhereHas('repository', fn (Builder $r) => $r->where('full_name', 'like', $term)));
        }

        $direction = str_starts_with($v['sort'], '-') ? 'desc' : 'asc';
        $column = ltrim($v['sort'], '-');

        $query->reorder();

        match ($column) {
            'severity' => $query->orderByRaw(FindingSeverity::orderByRankSql('findings.severity').' '.$direction)->orderByDesc('findings.created_at'),
            'title' => $query->orderBy('findings.title', $direction),
            default => $query->orderBy('findings.created_at', $direction),
        };

        return $query->orderBy('findings.id');
    }

    /**
     * Issue counts per triage status, with every other filter applied.
     *
     * @param  Builder<Finding>  $base
     * @return array<string, int>
     */
    public function statusCounts(Builder $base): array
    {
        $counts = (clone $base)
            ->tap(fn (Builder $q) => $this->apply($q, withStatus: false))
            ->reorder()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $result = [];

        foreach (FindingStatus::cases() as $status) {
            $result[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        $result['all'] = array_sum($result);

        return $result;
    }
}
