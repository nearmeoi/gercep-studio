<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Setting;
use App\Services\WeeklyReportService;
use Illuminate\Http\Response;

class PublicProjectController extends Controller
{
    public function show(string $token, WeeklyReportService $weeklyReport): Response
    {
        $project = Project::query()
            ->where('public_token', $token)
            ->where('public_enabled', true)
            ->with([
                'tasks' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
                'tasks.assignee:id,name',
                'milestones',
                'revisions.task',
            ])
            ->firstOrFail();

        $report = $weeklyReport->forWeek($project);

        /*
         * Build a deliberately explicit read-only payload. Only fields listed in
         * the public-view requirements are exposed; client, pricing, commission,
         * follow-ups, staff contacts, internal notes, and out_of_scope are omitted.
         */
        $publicProject = [
            'name' => $project->name,
            'description' => $project->description,
            'goal' => $project->goal,
            'in_scope' => $project->in_scope,
            'progress_percent' => $project->progress_percent,
            'start_date' => $project->start_date,
            'deadline' => $project->deadline,
            'updated_at' => $project->updated_at,
            'milestones' => $project->milestones->map(fn ($milestone) => [
                'id' => $milestone->id,
                'title' => $milestone->title,
                'due_date' => $milestone->due_date,
                'is_completed' => $milestone->is_completed,
                'approved_at' => $milestone->approved_at,
            ])->values(),
            'phases' => collect(Project::PHASES)
                ->map(function ($label, $key) use ($project) {
                    return [
                        'key' => $key,
                        'label' => $label,
                        'tasks' => $project->tasks
                            ->where('phase', $key)
                            ->map(fn ($task) => [
                                'title' => $task->title,
                                'phase' => $label,
                                'pic' => $task->assignee?->name,
                                'status' => $task->status,
                            ])
                            ->values(),
                    ];
                })
                ->filter(fn ($phase) => $phase['tasks']->isNotEmpty())
                ->values(),
            'report' => [
                'week_start' => $report['week_start'],
                'week_end' => $report['week_end'],
                'done' => $report['done']->pluck('title')->values(),
                'in_progress' => $report['in_progress']->pluck('title')->values(),
                'blocked' => $report['blocked']->pluck('title')->values(),
                'plan' => $report['plan']->pluck('title')->values(),
                'plan_is_fallback' => $report['plan_is_fallback'],
            ],
            'revisions' => $project->revisions->map(fn ($revision) => [
                'number' => $revision->number,
                'title' => $revision->title,
                'description' => $revision->description,
                'related' => $revision->related_label,
                'submitted_at' => $revision->submitted_at,
                'status' => $revision->status,
            ])->values(),
            'revision_options' => [
                'phases' => collect(Project::PHASES)
                    ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])
                    ->values(),
                'tasks' => $project->tasks->map(fn ($task) => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'phase' => Project::PHASES[$task->phase] ?? $task->phase,
                ])->values(),
            ],
            'is_finished' => $project->status === Project::STATUS_SELESAI,
            'is_paused' => $project->status === Project::STATUS_TERTUNDA,
            // Kontak studio, bukan kontak perorangan.
            'contact' => ['phone' => Setting::read('company_phone'), 'email' => Setting::read('company_email')],
            'token' => $project->public_token,
        ];

        return response()
            ->view('public.project', ['project' => $publicProject])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }
}
