<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class UserActivityController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::with('actor')->latest();
        if ($request->filled('user')) {
            $query->where('user_id', $request->integer('user'));
        }
        if ($request->filled('action')) {
            $query->where('action', 'like', $request->input('action').'%');
        }
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date('date'));
        }

        return view('usuarios.activity', [
            'logs' => $query->paginate(25)->withQueryString(),
            'users' => User::where('empresa_id', $request->user()->empresa_id)->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
