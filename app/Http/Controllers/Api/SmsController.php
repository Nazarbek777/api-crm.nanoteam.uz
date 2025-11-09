<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Master;
use App\Models\SmsLog;
use App\Services\EskizSmsService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SmsController extends Controller
{
    public function __construct(private EskizSmsService $smsService)
    {
    }

    public function send(Request $request)
    {
        $validated = $request->validate([
            'recipient_type' => 'required|in:master,client,custom',
            'recipient_id' => 'nullable|integer',
            'phone' => 'required_without:recipient_id|string',
            'message' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        $phone = $validated['phone'] ?? null;
        $recipient = null;

        if ($validated['recipient_type'] === 'master' && $validated['recipient_id']) {
            $recipient = Master::findOrFail($validated['recipient_id']);
            $phone = $recipient->phone;
        } elseif ($validated['recipient_type'] === 'client' && $validated['recipient_id']) {
            $recipient = Client::findOrFail($validated['recipient_id']);
            $phone = $recipient->phone;
        }

        if (! $phone) {
            return response()->json([
                'message' => 'Telefon raqami topilmadi',
            ], 422);
        }

        $message = trim($validated['message'] ?? '');
        $defaultMessage = config('services.eskiz.default_message');

        if ($message === '') {
            $message = $defaultMessage ?? '';
        }

        if ($message === '') {
            return response()->json([
                'message' => 'SMS matni sozlanmagan. Iltimos, tizim administratoriga murojaat qiling.',
            ], 422);
        }

        $log = SmsLog::create([
            'user_id' => $user->id,
            'recipient_type' => $recipient?->getMorphClass(),
            'recipient_id' => $recipient?->id,
            'recipient_category' => $validated['recipient_type'],
            'recipient_phone' => $phone,
            'message' => $message,
            'status' => 'pending',
        ]);

        try {
            $response = $this->smsService->send($phone, $message);

            $log->update([
                'status' => 'sent',
                'response' => $response,
            ]);

            return response()->json([
                'message' => 'SMS muvaffaqiyatli yuborildi',
                'log' => $log,
            ]);
        } catch (Exception $e) {
            $log->update([
                'status' => 'failed',
                'response' => [
                    'error' => $e->getMessage(),
                ],
            ]);

            Log::error('SMS yuborishda xatolik', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'SMS yuborishda xatolik yuz berdi',
            ], 500);
        }
    }

    public function logs(Request $request)
    {
        $logs = SmsLog::with(['user', 'recipient'])
            ->latest()
            ->paginate(20);

        return response()->json($logs);
    }

    public function template()
    {
        return response()->json([
            'message' => config('services.eskiz.default_message'),
        ]);
    }
}
