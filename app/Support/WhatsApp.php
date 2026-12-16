<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;

/** WhatsApp links (wa.me) and the messages sent to customers. */
class WhatsApp
{
    /** Digits only, with the country code: a local Afghan number (07XXXXXXXX) gets 93. */
    public static function number(?string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $raw);
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        } elseif (strlen($d) === 10 && $d[0] === '0') {
            $d = '93'.substr($d, 1);
        } elseif (strlen($d) === 9 && $d[0] === '7') {
            $d = '93'.$d;
        }

        return strlen($d) >= 8 ? $d : null;
    }

    public static function link(?string $raw, string $text = ''): ?string
    {
        $n = self::number($raw);

        return $n ? 'https://wa.me/'.$n.($text !== '' ? '?text='.rawurlencode($text) : '') : null;
    }

    /** The customer a transaction can be told about: the main account, if it is a person with a number. */
    public static function accountOf(Transaction $tx): ?Account
    {
        $a = $tx->summary()['account'];

        return $a && ! $a->is_system && in_array($a->type, ['customer', 'saraf', 'bank'], true) && self::number($a->whatsapp ?: $a->phone) ? $a : null;
    }

    /** "Dear X, credit of 1,000 USD … your balance is …" in the language of the system. */
    public static function transactionText(Transaction $tx): string
    {
        $s = $tx->summary();
        $a = $s['account'];
        $company = setting('company_name', tenant('name'));
        $lines = [$company, __('Dear :name,', ['name' => $a?->name])];
        if ($s['pair']) {
            $lines[] = __('Exchange').': '.money($s['pair']['in']).' '.$s['pair']['in_currency'].' → '.money($s['pair']['out']).' '.$s['pair']['out_currency'];
        } else {
            $lines[] = ($s['side'] === 'credit' ? __('Credit') : __('Debit')).': '.money($s['amount']).' '.$s['currency'];
        }
        $lines[] = __('Date').': '.$tx->posted_at->format('Y-m-d H:i').' · #'.$tx->number;
        if ($tx->description) {
            $lines[] = __('Description').': '.$tx->description;
        }
        if ($a && ! $s['pair'] && ($cur = Currency::query()->where('code', $s['currency'])->first())) {
            $bal = Lookups::balances($a)[$cur->id] ?? '0';
            $cmp = bccomp($bal, '0', 4);
            $lines[] = __('Your balance').': '.money(ltrim($bal, '-')).' '.$cur->code.($cmp === 0 ? '' : ' ('.($cmp > 0 ? __('Credit') : __('Debit')).')');
        }

        return implode("\n", $lines);
    }

    /** A polite reminder to someone who owes us. */
    public static function reminderText(string $name, string $amount, string $code): string
    {
        return implode("\n", [setting('company_name', tenant('name')), __('Dear :name,', ['name' => $name]),
            __('Your account shows :amount :cur due. Please settle it when you can. Thank you.', ['amount' => money($amount), 'cur' => $code])]);
    }
}
