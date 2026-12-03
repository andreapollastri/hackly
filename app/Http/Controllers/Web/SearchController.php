<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\PenetrationTest;
use App\Models\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Results for the command palette (⌘K): targets, repositories, findings and penetration tests.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        if (mb_strlen($q) < 2) {
            return response()->json(['targets' => [], 'repositories' => [], 'findings' => [], 'pentests' => []]);
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';

        return response()->json([
            'targets' => Asset::query()->where('value', 'like', $like)->orderBy('value')->limit(5)->get()
                ->map(fn (Asset $a): array => ['id' => $a->id, 'title' => $a->value, 'meta' => $a->isVerified() ? 'Verified' : 'Not verified', 'href' => route('targets.show', $a)])->all(),
            'repositories' => Repository::query()->where('full_name', 'like', $like)->orderBy('full_name')->limit(5)->get()
                ->map(fn (Repository $r): array => ['id' => $r->id, 'title' => $r->full_name, 'meta' => $r->default_branch, 'href' => route('repositories.show', $r)])->all(),
            'findings' => Finding::query()->issues()->with(['asset', 'repository'])
                ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('cve', 'like', $like))
                ->latest()->limit(6)->get()
                ->map(fn (Finding $f): array => ['id' => $f->id, 'title' => $f->title, 'meta' => $f->severity->getLabel().' · '.$f->subjectName(), 'severity' => $f->severity->value, 'href' => route('findings.show', $f)])->all(),
            'pentests' => PenetrationTest::query()->with('asset')->where('label', 'like', $like)->latest()->limit(4)->get()
                ->map(fn (PenetrationTest $p): array => ['id' => $p->id, 'title' => $p->label, 'meta' => (string) $p->asset?->value, 'href' => route('pentests.show', $p)])->all(),
        ]);
    }
}
