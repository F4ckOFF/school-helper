<?php
namespace App\Http\Controllers;
use App\Models\Category;
use App\Models\Room;
use App\Models\StatusHistory;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $baseQuery = Ticket::query();

        if ($user->role === 'employee') {
            $baseQuery->where('user_id', $user->id);
        }

        // Счётчики для вкладок
        $counts = [
            'all' => (clone $baseQuery)->count(),
            'new' => (clone $baseQuery)->where('status', 'new')->count(),
            'in_progress' => (clone $baseQuery)->where('status', 'in_progress')->count(),
            'completed' => (clone $baseQuery)->where('status', 'completed')->count(),
        ];

        $query = (clone $baseQuery)
            ->with(['author', 'assignee', 'room', 'category'])
            ->orderByRaw("CASE status 
            WHEN 'new' THEN 1 
            WHEN 'in_progress' THEN 2 
            WHEN 'completed' THEN 3 
            WHEN 'rejected' THEN 4 
            WHEN 'canceled' THEN 5 
            ELSE 6 END")
            ->latest();


        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhereHas('room', fn($r) => $r->where('number', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
                    ->orWhereHas('category', fn($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        $tickets = $query->paginate(10)->withQueryString();

        return view('tickets.index', compact('tickets', 'counts'));
    }

    public function create()
    {
        $rooms = Room::all();
        $categories = Category::all();
        return view('tickets.create', compact('rooms', 'categories'));
    }
    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'category_id' => 'required|exists:categories,id',
            'priority' => 'required|in:high,medium,low',
            'description' => 'required|string|min:5|max:1000',
            'photo' => 'nullable|image|mimes:jpg,png,jpeg|max:5120',
        ]);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('tickets', 'public')
            : null;

        $ticket = Ticket::create([
            'user_id' => Auth::id(),
            'room_id' => $validated['room_id'],
            'category_id' => $validated['category_id'],
            'priority' => $validated['priority'],
            'description' => $validated['description'],
            'photo' => $photoPath,
            'status' => 'new',
            'ai_status' => 'queue',
        ]);

        return redirect()->route('tickets.show', $ticket)->with('success', 'Заявка создана!');
    }
    public function show(Ticket $ticket)
    {
        if (Auth::user()->role === 'employee' && $ticket->user_id !== Auth::id()) {
            abort(403);
        }
        $histories = $ticket->statusHistories()->with('user')->get();
        $executors = User::whereIn('role', ['executor', 'admin'])->get();
        return view('tickets.show', compact('ticket', 'histories', 'executors'));
    }
    public function cancel(Ticket $ticket)
    {
        if (Auth::id() !== $ticket->user_id || $ticket->status !== 'new') {
            abort(403);
        }
        StatusHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'old_status' => $ticket->status,
            'new_status' => 'canceled',
        ]);
        $ticket->update(['status' => 'canceled']);
        return back()->with('success', 'Заявка отменена.');
    }
    public function updateStatus(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'status' => 'required|in:new,in_progress,completed,rejected,canceled',
            'assignee_id' => 'nullable|exists:users,id',
            'reject_reason' => 'required_if:status,rejected|nullable|string|max:500',
        ]);
        $oldStatus = $ticket->status;
        $data = ['status' => $validated['status']];
        if (Auth::user()->role === 'admin' && array_key_exists('assignee_id', $validated)) {
            $data['assignee_id'] = $validated['assignee_id'];
        }
        if ($validated['status'] === 'rejected') {
            $data['reject_reason'] = $validated['reject_reason'];
        }
        $ticket->update($data);
        if ($oldStatus !== $validated['status']) {
            StatusHistory::create([
                'ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'old_status' => $oldStatus,
                'new_status' => $validated['status'],
            ]);
        }
        return redirect()->route('tickets.index')->with('success', 'Заявка №' . $ticket->id . ' обновлена.');
    }
    public function destroy(Ticket $ticket)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Удалять заявки может только администратор.');
        }

        if ($ticket->photo) {
            Storage::disk('public')->delete($ticket->photo);
        }

        $ticket->delete();

        return redirect()->route('tickets.index')->with('success', 'Заявка полностью удалена.');
    }
    public function generateAi(Ticket $ticket, AiService $aiService)
    {
        if ($ticket->ai_status !== 'queue') {
            return response()->json([
                'status' => $ticket->ai_status,
                'advice' => $ticket->ai_advice,
            ]);
        }

        $aiResult = $aiService->getAdvice($ticket->category->name, $ticket->description);

        $ticket->update([
            'ai_status' => $aiResult['status'],
            'ai_advice' => $aiResult['advice'],
        ]);

        return response()->json([
            'status' => $aiResult['status'],
            'advice' => $aiResult['advice'],
        ]);
    }
    public function exportCsv(Request $request)
    {
        if (Auth::user()->role === 'employee') {
            abort(403);
        }

        $query = Ticket::with(['author', 'assignee', 'room', 'category'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tickets = $query->get();
        $fileName = 'otchet_zayavki_' . date('Y-m-d_H-i') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = function () use ($tickets) {
            $file = fopen('php://output', 'w');
            // Добавляем BOM, чтобы Excel корректно открыл кириллицу
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, ['№', 'Дата создания', 'Кабинет', 'Категория', 'Описание', 'Срочность', 'Автор', 'Исполнитель', 'Статус'], ';');

            foreach ($tickets as $ticket) {
                $priorityLabel = match ($ticket->priority) {
                    'high' => 'Высокая',
                    'medium' => 'Средняя',
                    default => 'Низкая',
                };

                fputcsv($file, [
                    $ticket->id,
                    $ticket->created_at->format('d.m.Y H:i'),
                    $ticket->room->number . ($ticket->room->name ? ' (' . $ticket->room->name . ')' : ''),
                    $ticket->category->name,
                    str_replace(["\r", "\n"], ' ', $ticket->description),
                    $priorityLabel,
                    $ticket->author->name,
                    $ticket->assignee?->name ?? 'Не назначен',
                    Ticket::statusLabel($ticket->status),
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

}