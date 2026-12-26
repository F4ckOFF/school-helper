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
class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Ticket::with(['author', 'assignee', 'room', 'category'])->latest();
        if ($user->role === 'employee') {
            $query->where('user_id', $user->id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $tickets = $query->paginate(10);
        return view('tickets.index', compact('tickets'));
    }
    public function create()
    {
        $rooms = Room::all();
        $categories = Category::all();
        return view('tickets.create', compact('rooms', 'categories'));
    }
    public function store(Request $request, AiService $aiService)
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
        $aiResult = $aiService->getAdvice($ticket->category->name, $ticket->description);
        $ticket->update([
            'ai_status' => $aiResult['status'],
            'ai_advice' => $aiResult['advice'],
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
        return back()->with('success', 'Заявка обновлена.');
    }
}