<?php

namespace App\Http\Controllers;

use Exception;
use SplFileObject;
use LimitIterator;
use App\Jobs\SendReceiptWithCleanup;
use App\Mail\SendReceipt;
use App\Models\Receipt;
use App\Services\PdfGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class EmailTestController extends Controller
{
    protected $pdfGenerator;

    public function __construct(PdfGeneratorService $pdfGenerator)
    {
        $this->pdfGenerator = $pdfGenerator;
    }
    /**
     * Display the email test UI
     */
    public function index()
    {
        // Get mail configuration
        $mailConfig = [
            'driver' => config('mail.default'),
            'host' => config('mail.mailers.smtp.host'),
            'port' => config('mail.mailers.smtp.port'),
            'encryption' => config('mail.mailers.smtp.encryption'),
            'username' => config('mail.mailers.smtp.username'),
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
        ];

        // Get recent receipts for testing
        $receipts = Receipt::with(['outlet', 'staff'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('email-test.index', compact('mailConfig', 'receipts'));
    }

    /**
     * Send a test email
     */
    public function sendTestEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'receipt_id' => 'required|exists:receipts,id',
            'method' => 'required|in:direct,queue',
        ]);

        try {
            $receipt = Receipt::with(['receiptItems.item', 'outlet.receiptSetting', 'staff'])
                ->findOrFail($request->receipt_id);

            $email = $request->email;
            $method = $request->method;

            // Log the attempt
            Log::channel('mail')->info('Email test initiated', [
                'email' => $email,
                'receipt_id' => $receipt->id,
                'method' => $method,
                'timestamp' => now()->toDateTimeString(),
            ]);

            if ($method === 'direct') {
                // Send directly without queue using service
                $pdfPath = $this->pdfGenerator->generateReceiptPdf($receipt);
                Mail::to($email)->send(new SendReceipt($receipt, $pdfPath));

                Log::channel('mail')->info('Email sent directly', [
                    'email' => $email,
                    'receipt_id' => $receipt->id,
                    'pdf_path' => $pdfPath,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Email sent directly to ' . $email,
                    'method' => 'direct',
                    'receipt_id' => $receipt->id,
                ]);
            } else {
                // Send via queue using service
                $pdfPath = $this->pdfGenerator->generateReceiptPdf($receipt);
                SendReceiptWithCleanup::dispatch($receipt, $email, $pdfPath);

                Log::channel('mail')->info('Email queued for sending', [
                    'email' => $email,
                    'receipt_id' => $receipt->id,
                    'pdf_path' => $pdfPath,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Email queued for sending to ' . $email,
                    'method' => 'queue',
                    'receipt_id' => $receipt->id,
                ]);
            }
        } catch (Exception $e) {
            Log::channel('mail')->error('Email test failed', [
                'email' => $request->email,
                'receipt_id' => $request->receipt_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to send email: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get email logs
     */
    public function getLogs(Request $request)
    {
        $lines = $request->input('lines', 50);

        try {
            $logPath = storage_path('logs/laravel.log');

            if (!file_exists($logPath)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Log file not found',
                    'logs' => [],
                ]);
            }

            // Read the last N lines from the log file
            $file = new SplFileObject($logPath, 'r');
            $file->seek(PHP_INT_MAX);
            $lastLine = $file->key();
            $lines = min($lines, $lastLine);

            $logLines = [];
            $iterator = new LimitIterator($file, max(0, $lastLine - $lines), $lines);
            foreach ($iterator as $line) {
                if (!empty(trim($line))) {
                    $logLines[] = $line;
                }
            }

            return response()->json([
                'success' => true,
                'logs' => array_reverse($logLines),
                'total_lines' => count($logLines),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to read logs: ' . $e->getMessage(),
                'logs' => [],
            ], 500);
        }
    }

    /**
     * Get mail configuration
     */
    public function getMailConfig()
    {
        return response()->json([
            'success' => true,
            'config' => [
                'driver' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'encryption' => config('mail.mailers.smtp.encryption'),
                'username' => config('mail.mailers.smtp.username'),
                'from_address' => config('mail.from.address'),
                'from_name' => config('mail.from.name'),
                'log_channel' => config('mail.mailers.log.channel'),
            ],
        ]);
    }

    /**
     * Clear email logs
     */
    public function clearLogs()
    {
        try {
            $logPath = storage_path('logs/laravel.log');

            if (file_exists($logPath)) {
                file_put_contents($logPath, '');

                Log::channel('mail')->info('Email logs cleared', [
                    'timestamp' => now()->toDateTimeString(),
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Logs cleared successfully',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Log file not found',
            ], 404);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to clear logs: ' . $e->getMessage(),
            ], 500);
        }
    }
}
