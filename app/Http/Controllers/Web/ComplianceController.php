<?php

namespace App\Http\Controllers\Web;

use App\Domain\Compliance\ComplianceSubject;
use App\Domain\Compliance\PostureScore;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class ComplianceController extends Controller
{
    public function __invoke(Request $request, PostureScore $posture): Response
    {
        $key = is_string($request->query('subject')) ? $request->query('subject') : '';

        try {
            $subject = ComplianceSubject::fromKey($key === '' ? null : $key);
        } catch (ModelNotFoundException|InvalidArgumentException) {
            $key = '';
            $subject = ComplianceSubject::all();
        }

        return Inertia::render('compliance', [
            'subject' => $key,
            'subjects' => collect(ComplianceSubject::options())
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label, 'kind' => explode(':', $value)[0]])
                ->values()
                ->all(),
            'posture' => $posture->snapshot(subject: $subject),
        ]);
    }
}
