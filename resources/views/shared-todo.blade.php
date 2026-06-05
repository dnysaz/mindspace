<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ config('app.name', 'MindSpace') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/js/app.js'])
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            padding: 2rem 1rem;
            min-height: 100vh;
        }
        .todo-card {
            background: #fff;
            width: 100%;
            max-width: 640px;
            padding: 2.5rem 2rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            border-radius: 12px;
            align-self: flex-start;
        }
        .todo-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 0.5rem;
        }
        .todo-meta {
            font-size: 0.85rem;
            color: #888;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        .todo-items {
            list-style: none;
            padding: 0;
        }
        .todo-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .todo-item:last-child {
            border-bottom: none;
        }
        .todo-circle {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            border: 2px solid #d0d0d0;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .todo-circle.completed {
            border-color: #059669;
            background: #059669;
        }
        .todo-circle.completed::after {
            content: '';
            width: 8px;
            height: 4px;
            border-left: 2px solid white;
            border-bottom: 2px solid white;
            transform: rotate(-45deg);
            margin-top: -1px;
        }
        .todo-text {
            font-size: 0.95rem;
            color: #333;
        }
        .todo-text.completed {
            color: #aaa;
            text-decoration: line-through;
        }
        .empty-state {
            text-align: center;
            padding: 2rem 0;
            color: #999;
            font-size: 0.9rem;
        }
        .actions {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #eee;
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.5rem;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: background 0.15s;
        }
        .btn-primary {
            background: #059669;
            color: #fff;
        }
        .btn-primary:hover { background: #10b981; }
        .btn-outline {
            background: transparent;
            color: #059669;
            border: 1.5px solid #059669;
        }
        .btn-outline:hover { background: #ecfdf5; }
        .brand {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.8rem;
            color: #999;
        }
        .brand a { color: #666; text-decoration: none; }
        .brand a:hover { text-decoration: underline; }
        .qr-corner {
            position: fixed;
            bottom: 1rem;
            right: 1rem;
            opacity: 0.6;
            transition: opacity 0.2s;
        }
        .qr-corner:hover { opacity: 1; }
        .qr-corner img {
            width: 64px;
            height: 64px;
            border-radius: 6px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="todo-card">
        <div class="todo-title">{{ $title }}</div>
        <div class="todo-meta">Dibuat oleh {{ $author }} &middot; {{ $date }}</div>

        @if(count($items) > 0)
            <ul class="todo-items">
                @foreach($items as $item)
                    <li class="todo-item">
                        <div class="todo-circle {{ $item->is_completed ? 'completed' : '' }}"></div>
                        <span class="todo-text {{ $item->is_completed ? 'completed' : '' }}">{{ $item->title }}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="empty-state">No items in this list.</div>
        @endif

        <div class="actions">
            <a href="{{ route('shared.todo.save', $token) }}" class="btn btn-primary">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M17 3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V7l-4-4zm-5 16c-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3-1.34 3-3 3zm3-10H5V5h10v4z"/></svg>
                Save this list
            </a>
            <a href="{{ route('login') }}" class="btn btn-outline">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M11 7L9.6 8.4l2.6 2.6H2v2h10.2l-2.6 2.6L11 17l5-5-5-5zm9 12h-8v2h8c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-8v2h8v14z"/></svg>
                Login
            </a>
        </div>
        <div class="brand">
            <a href="{{ url('/') }}">{{ config('app.name', 'MindSpace') }}</a>
        </div>
    </div>
    <div class="qr-corner">
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=64x64&data={{ urlencode(route('shared.todo', $token)) }}" alt="QR">
    </div>
</body>
</html>
