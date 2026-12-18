<?php

namespace App\Http\Controllers;

use App\Services\CommunicationAudience;
use App\Services\WhatsAppWebBridge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class WhatsAppWebController
{
    public function __construct(
        private readonly WhatsAppWebBridge $bridge,
        private readonly CommunicationAudience $audience,
    ) {}

    public function index(Request $request)
    {
        $validator = Validator::make($request->query(), [
            'student' => ['sometimes', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);
        abort_if($validator->fails(), 422);
        $filters = $validator->validated();
        $configured = $this->bridge->configured();
        $student = null;
        $students = null;
        $phone = null;
        $search = trim($filters['q'] ?? '');
        if ($configured) {
            $roster = $this->audience->whatsappStudents($request->user());
            if (isset($filters['student'])) {
                $student = $roster->where('st.id', $filters['student'])->firstOrFail();
                $phone = $this->recipientPhone($student->phone);
            } else {
                $students = $roster->when($search !== '', fn ($q) => $q->where(fn ($match) => $match
                    ->whereLike('st.name', '%'.$search.'%')->orWhere('st.roll_number', $search)))
                    ->paginate(20)->withQueryString();
            }
        }

        return response()->view('communication.whatsapp-web', [
            'configured' => $configured,
            'students' => $students,
            'student' => $student,
            'search' => $search,
            'phoneEnding' => $phone === null ? null : substr($phone, -4),
            'recipient' => $phone === null ? null : $this->fingerprint($student->id, $phone),
            'requestId' => (string) Str::uuid(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function status(Request $request)
    {
        return response()->json($this->bridge->request($request->user()->academy_id, 'status'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function senderStatus(Request $request)
    {
        $result = $this->bridge->request($request->user()->academy_id, 'status');

        return response()->json(match ($result['state']) {
            'ready' => ['state' => 'ready', 'number' => $result['number'], 'link' => $result['link']],
            'offline', 'disabled' => ['state' => $result['state']],
            default => ['state' => 'unlinked'],
        })
            ->header('Cache-Control', 'private, no-store');
    }

    public function connect(Request $request)
    {
        $result = $this->bridge->request($request->user()->academy_id, 'connect');

        return $this->settings(match ($result['state']) {
            'offline', 'disabled' => 'Start the WhatsApp bridge and try again.',
            'closing' => 'WhatsApp is disconnecting. Try again in a moment.',
            default => null,
        });
    }

    public function disconnect(Request $request)
    {
        $result = $this->bridge->request($request->user()->academy_id, 'disconnect');

        return $this->settings(match ($result['state']) {
            'idle' => 'WhatsApp disconnected.',
            'busy' => 'A message is in progress. Try disconnecting again after it finishes.',
            default => 'Could not confirm disconnection. Check Linked devices on your phone.',
        });
    }

    public function send(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id' => ['required', 'integer', 'min:1'],
            'recipient' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'message' => ['required', 'string', 'max:4096'],
            'link' => ['required', 'uuid'],
            'request_id' => ['required', 'uuid'],
        ]);
        if ($validator->fails()) {
            $studentId = $request->integer('student_id');

            return redirect()->route('communication.whatsapp.web.index', $studentId > 0 ? ['student' => $studentId] : [], 303)
                ->withErrors($validator);
        }

        $data = $validator->validated();
        $user = $request->user();
        $student = $this->audience->whatsappStudents($user)->where('st.id', $data['student_id'])->firstOrFail();
        $phone = $this->recipientPhone($student->phone);
        $back = redirect()->route('communication.whatsapp.web.index', ['student' => $student->id], 303);
        if ($phone === null || ! hash_equals($this->fingerprint($student->id, $phone), $data['recipient'])) {
            return $back->withErrors(['student_id' => 'The saved student number changed or is invalid. Review it before sending.']);
        }

        $result = $this->bridge->request($user->academy_id, 'send', [
            'to' => $phone,
            'message' => $data['message'],
            'link' => $data['link'],
            'request_id' => $data['request_id'],
        ]);

        return $back->with('whatsapp_notice', match ($result['state']) {
            'submitted' => 'Message submitted to WhatsApp. Check the chat for delivery status.',
            'unregistered' => 'The student’s saved number is not registered on WhatsApp. Check the student record.',
            'changed' => 'Your WhatsApp connection changed. Check the linked number and submit again.',
            'busy' => 'A message is in progress. Wait for it to finish before submitting again.',
            'disabled' => 'Configure the WhatsApp bridge before sending.',
            default => 'The send outcome is unknown. Check your WhatsApp chat before trying again.',
        });
    }

    private function recipientPhone(?string $raw): ?string
    {
        $phone = $this->audience->phone(preg_replace('/\A00/', '+', ltrim((string) $raw)));
        $digits = ltrim((string) $phone, '+');

        return preg_match('/\A[1-9][0-9]{7,14}\z/', $digits) ? $digits : null;
    }

    private function fingerprint(int $studentId, string $phone): string
    {
        return hash_hmac('sha256', $studentId.'|'.$phone, (string) config('app.key'));
    }

    private function settings(?string $notice)
    {
        $response = redirect()->to(route('settings.academy').'#whatsapp', 303);

        return $notice === null ? $response : $response->with('whatsapp_notice', $notice);
    }
}
