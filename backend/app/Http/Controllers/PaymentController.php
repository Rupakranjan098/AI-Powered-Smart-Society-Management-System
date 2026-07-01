<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Razorpay\Api\Api;
use App\Models\Payment;
use App\Traits\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    use ApiResponse;

    protected $razorpay;

    public function __construct()
    {
        $keyId = env('RAZORPAY_KEY', 'dummy_key');
        $keySecret = env('RAZORPAY_SECRET', 'dummy_secret');
        if ($keyId && $keySecret) {
            $this->razorpay = new Api($keyId, $keySecret);
        }
    }

    public function createOrder(Request $request, $id)
    {
        $payment = Payment::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();

        if ($payment->status === 'paid') {
            return $this->error('Payment already completed');
        }

        try {
            $orderData = [
                'receipt'         => 'rcptid_' . $payment->id . '_' . Str::random(5),
                'amount'          => $payment->amount * 100, // Razorpay uses paisa
                'currency'        => 'INR',
                'payment_capture' => 1 // auto capture
            ];

            $razorpayOrder = $this->razorpay->order->create($orderData);
            
            // Save razorpay_order_id on our payment record
            $payment->update([
                'razorpay_order_id' => $razorpayOrder['id']
            ]);

            return $this->success([
                'order_id' => $razorpayOrder['id'],
                'amount' => $payment->amount,
                'key' => env('RAZORPAY_KEY')
            ], 'Order created successfully');
            
        } catch (\Exception $e) {
            Log::error('Razorpay Order Creation Failed: ' . $e->getMessage());
            return $this->error('Failed to initiate payment', [], 500);
        }
    }

    public function verifyPayment(Request $request, $id)
    {
        $request->validate([
            'razorpay_payment_id' => 'required|string',
            'razorpay_order_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $payment = Payment::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();

        $attributes = [
            'razorpay_order_id' => $request->razorpay_order_id,
            'razorpay_payment_id' => $request->razorpay_payment_id,
            'razorpay_signature' => $request->razorpay_signature
        ];

        try {
            $this->razorpay->utility->verifyPaymentSignature($attributes);
            
            // Generate PDF Receipt
            $receiptFileName = 'receipts/' . $payment->id . '_' . time() . '.pdf';
            $pdf = Pdf::loadHTML('<h1>SocietyAI Receipt</h1><p>Amount: INR ' . $payment->amount . '</p><p>Transaction: ' . $request->razorpay_payment_id . '</p><p>Date: ' . now()->format('Y-m-d H:i:s') . '</p>');
            
            // In a real app we would upload to S3, for now local storage
            Storage::disk('public')->put($receiptFileName, $pdf->output());

            $payment->update([
                'status' => 'paid',
                'paid_at' => now(),
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'receipt_url' => '/storage/' . $receiptFileName
            ]);

            return $this->success($payment, 'Payment verified successfully');
        } catch (\Exception $e) {
            Log::error('Razorpay Signature Verification Failed: ' . $e->getMessage());
            $payment->update(['status' => 'failed']);
            return $this->error('Payment verification failed', [], 400);
        }
    }

    public function downloadReceipt(Request $request, $id)
    {
        $payment = Payment::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
        
        if (!$payment->receipt_url) {
            return $this->error('Receipt not available', [], 404);
        }

        return response()->download(public_path($payment->receipt_url));
    }

    public function handleWebhook(Request $request)
    {
        // This acts as a safety net if client app crashes before /verify
        $webhookSecret = env('RAZORPAY_WEBHOOK_SECRET');
        $signature = $request->header('X-Razorpay-Signature');
        $payload = $request->getContent();

        try {
            $this->razorpay->utility->verifyWebhookSignature($payload, $signature, $webhookSecret);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $data = json_decode($payload, true);
        
        if ($data['event'] === 'payment.captured') {
            $paymentId = $data['payload']['payment']['entity']['id'];
            $orderId = $data['payload']['payment']['entity']['order_id'];
            
            $payment = Payment::where('razorpay_order_id', $orderId)->first();
            if ($payment && $payment->status !== 'paid') {
                $payment->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'razorpay_payment_id' => $paymentId,
                ]);
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
