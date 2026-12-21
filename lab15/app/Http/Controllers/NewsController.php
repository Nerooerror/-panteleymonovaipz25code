<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function index()
    {
        $news = News::with('user')->withCount('comments')->latest()->paginate(5);

        return view('news.index', compact('news'));
    }

    public function create()
    {
        return view('news.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        News::create($validated + ['user_id' => $request->user()->id]);

        return redirect()->route('news.index');
    }

    public function show(News $news)
    {
        $news->load(['user', 'comments.user']);

        return view('news.show', compact('news'));
    }
}