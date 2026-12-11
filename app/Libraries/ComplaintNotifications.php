<?php

namespace App\Libraries;

class ComplaintNotifications
{
    public function send(array $complaint, string $message, ?string $trackingUrl = null): bool
    {
        $config = config('Email');
        // Do not silently fall back to an unconfigured local sendmail server.
        if ($config->fromEmail === '') {
            return false;
        }
        try {
            $email = service('email');
            $email->clear(true);
            $email->setFrom($config->fromEmail, $config->fromName ?: 'BPRS Madinah Lamongan');
            $email->setReplyTo($config->fromEmail, $config->fromName ?: 'BPRS Madinah Lamongan');
            $email->setTo($complaint['email']);
            $email->setHeader('Auto-Submitted', 'auto-replied');
            $email->setHeader('X-Auto-Response-Suppress', 'All');
            $email->setSubject('[' . $complaint['ticket'] . '] Pembaruan pengaduan');
            $body = "Assalamu’alaikum, " . $complaint['name'] . ".\n\n"
                . 'Nomor pengaduan: ' . $complaint['ticket'] . "\n"
                . 'Status: ' . $complaint['status'] . "\n\n" . $message;
            $body .= $trackingUrl ? "\n\nLihat perkembangan melalui tautan pribadi berikut:\n" . $trackingUrl
                : "\n\nGunakan tautan pribadi pada email tanda terima untuk melihat riwayat pengaduan.";
            $body .= "\n\nJaga tautan pribadi Anda dan jangan membagikan PIN, kata sandi, atau kode OTP.";
            $email->setMailType('text');
            $email->setMessage($body);
            return $email->send();
        } catch (\Throwable $exception) {
            log_message('error', 'Notifikasi pengaduan gagal dikirim untuk tiket {ticket}.', ['ticket' => $complaint['ticket']]);
            return false;
        }
    }
}
