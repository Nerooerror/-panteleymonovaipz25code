<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, News $news)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $news->comments()->create($validated + ['user_id' => $request->user()->id]);

        return redirect()->route('news.show', $news);
    }
}