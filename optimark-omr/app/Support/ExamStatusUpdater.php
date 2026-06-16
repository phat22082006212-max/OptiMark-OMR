<?php

namespace App\Support;

use App\Models\Exam;

class ExamStatusUpdater
{
    public static function update(Exam $exam): void
    {
        $exam->refresh();

        if ($exam->status === 'archived') {
            return;
        }

        $questionCount = (int) ($exam->question_count ?? 0);

        $hasExamCodes = $exam->examCodes()->exists();

        $usedExamCodeIds = $exam->examGroups()
            ->whereNotNull('exam_code_id')
            ->pluck('exam_code_id')
            ->unique()
            ->values();

        $hasAssignedGroups = $usedExamCodeIds->isNotEmpty();

        $allUsedCodesHaveEnoughAnswers = false;

        if ($hasAssignedGroups && $questionCount > 0) {
            $examCodes = $exam->examCodes()
                ->whereIn('id', $usedExamCodeIds)
                ->withCount('answerKeys')
                ->get();

            $allUsedCodesHaveEnoughAnswers = $examCodes->count() === $usedExamCodeIds->count()
                && $examCodes->every(function ($examCode) use ($questionCount) {
                    return (int) $examCode->answer_keys_count >= $questionCount;
                });
        }

        $submissionCount = $exam->submissions()->count();

        $needReviewCount = $exam->submissions()
            ->whereIn('status', ['warning', 'manual_review'])
            ->count();

        $hasProcessingBatch = $exam->submissionBatches()
            ->whereColumn('processed_files', '<', 'total_files')
            ->exists();

        $newStatus = 'draft';

        if ($submissionCount > 0) {
            if ($needReviewCount > 0) {
                $newStatus = 'reviewing';
            } elseif ($hasProcessingBatch) {
                $newStatus = 'grading';
            } else {
                $newStatus = 'completed';
            }
        } elseif ($hasExamCodes && $hasAssignedGroups && $allUsedCodesHaveEnoughAnswers) {
            $newStatus = 'ready';
        }

        if ($exam->status !== $newStatus) {
            $exam->forceFill([
                'status' => $newStatus,
            ])->save();
        }
    }
}
