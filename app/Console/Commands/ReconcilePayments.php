<?php

namespace App\Console\Commands;

use App\Onlinepayment;
use App\Payment;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Payment\Facade\Payment as ZPayment;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile';
    protected $description = 'Verify outstanding Zarinpal payments and record their receipts';

    public function handle(): int
    {
        $lock = Cache::lock('zarinpal:reconciliation', 3600);
        if (!$lock->get()) {
            $this->info('بررسی تراکنش‌ها در حال انجام است.');
            return self::SUCCESS;
        }

        try {
            $response = Http::post(config('payment.drivers.zarinpal.unverifiedApiPurchaseUrl'), [
                'merchant_id' => config('payment.drivers.zarinpal.merchantId'),
            ]);
            $authorities = $response->json('data.authorities');
            if (!$response->successful() || $response->json('data.code') != 100 || !is_array($authorities)) {
                $this->error('دریافت فهرست تراکنش‌ها از زرین پال ناموفق بود.');
                return self::FAILURE;
            }
            if ($authorities === []) {
                $this->info('تراکنش تایید نشده ای از سمت زرین پال اعلام نشد');
                return self::SUCCESS;
            }

            $verified = 0;
            foreach ($authorities as $entry) {
                if (!$lock->refresh()) {
                    $this->error('بررسی تراکنش‌ها پیش از پایان متوقف شد.');
                    return self::FAILURE;
                }
                $authority = $entry['authority'] ?? null;
                if ((is_string($authority) || is_int($authority)) && $this->verifyPayment((string) $authority)) {
                    $verified++;
                }
            }

            $this->info(sprintf('تعداد تراکنش‌های تاییدشده: %d از %d', $verified, count($authorities)));
            return self::SUCCESS;
        } catch (ConnectionException|GuzzleException $exception) {
            report($exception);
            $this->error('ارتباط با زرین پال ناموفق بود.');
            return self::FAILURE;
        } finally {
            $lock->release();
        }
    }

    private function verifyPayment(string $authority): bool
    {
        $online = Onlinepayment::withTrashed()->where('authority', str_pad($authority, 36, '0', STR_PAD_LEFT))->first();
        if (!$online) {
            return false;
        }

        return DB::transaction(function () use ($online) {
            $payment = Payment::query()->lockForUpdate()->find($online->payment_id);
            if (!$payment) {
                return false;
            }

            try {
                $receipt = ZPayment::amount($online->amount / 10)->transactionId($online->authority)->verify();
            } catch (InvalidPaymentException) {
                return false;
            }

            $online->refid = $receipt->getReferenceId();
            $online->deleted_at = null;
            $online->save();
            $payment->is_proved = 1;
            $payment->proved_by = $online->refid;
            $payment->save();
            return true;
        });
    }
}
