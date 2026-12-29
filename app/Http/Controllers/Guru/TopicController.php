<?php

namespace App\Http\Controllers\Guru;

use App\Enums\OperationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\PreviewTopicRequest;
use App\Http\Requests\TopicRequest;
use App\Models\Topic;
use App\Services\MathQuestionGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Topik dikongsi oleh semua guru; created_by merekodkan siapa yang menciptanya. */
class TopicController extends Controller
{
    public function index(Request $request): View
    {
        $operation = $request->enum('operasi', OperationType::class);
        $year = in_array($request->integer('tahun'), [1, 2, 3], true) ? $request->integer('tahun') : null;

        return view('guru.topics.index', [
            'topics' => Topic::with('creator')->withCount('customQuestions')
                ->when($operation, fn ($query) => $query->where('operation_type', $operation))
                ->when($year, fn ($query) => $query->where('year_level', $year))
                ->orderBy('year_level')->orderBy('operation_type')->orderBy('title')
                ->get(),
            'operation' => $operation,
            'year' => $year,
        ]);
    }

    public function create(Request $request): View
    {
        return view('guru.topics.form', ['topic' => new Topic([
            'operation_type' => $request->enum('operasi', OperationType::class) ?? OperationType::Tambah,
            'year_level' => in_array($request->integer('tahun'), [1, 2, 3], true) ? $request->integer('tahun') : 1,
            'is_active' => true,
        ])]);
    }

    public function store(TopicRequest $request): RedirectResponse
    {
        $topic = DB::transaction(function () use ($request) {
            $topic = $request->user()->topics()->create($request->topicAttributes());
            $topic->customQuestions()->createMany($request->customQuestions());

            return $topic;
        });

        return redirect()->route('guru.topics.index')->with('berjaya', "Topik \"{$topic->title}\" telah ditambah.");
    }

    public function edit(Topic $topic): View
    {
        return view('guru.topics.form', ['topic' => $topic]);
    }

    public function update(TopicRequest $request, Topic $topic): RedirectResponse
    {
        DB::transaction(function () use ($request, $topic) {
            $topic->update($request->topicAttributes());
            $topic->customQuestions()->delete();
            $topic->customQuestions()->createMany($request->customQuestions());
        });

        return redirect()->route('guru.topics.index')->with('berjaya', "Topik \"{$topic->title}\" telah dikemas kini.");
    }

    public function toggleStatus(Topic $topic): RedirectResponse
    {
        $topic->update(['is_active' => ! $topic->is_active]);

        return back()->with('berjaya', $topic->is_active
            ? "Topik \"{$topic->title}\" kini boleh dipilih oleh murid."
            : "Topik \"{$topic->title}\" kini disembunyikan daripada murid.");
    }

    public function destroy(Topic $topic): RedirectResponse
    {
        // Rekod markah murid merujuk kepada topik ini.
        if ($topic->quizSessions()->exists()) {
            return redirect()->route('guru.topics.index')
                ->with('ralat', "Topik \"{$topic->title}\" sudah dijawab oleh murid, jadi ia tidak boleh dipadam. Matikan suis Aktif untuk menyembunyikannya.");
        }

        $topic->delete();

        return redirect()->route('guru.topics.index')->with('berjaya', "Topik \"{$topic->title}\" telah dipadam.");
    }

    public function preview(PreviewTopicRequest $request, MathQuestionGenerator $generator): JsonResponse
    {
        return response()->json(['questions' => $generator->generateQuestionSet(
            $request->enum('operation_type', OperationType::class),
            $request->integer('min_value'),
            $request->integer('max_value'),
            5,
        )]);
    }
}
