<?php

namespace App\Controllers\Admin;

use App\Helpers\WhatsAppHelper;
use App\Models\WhatsAppMessage;
use Core\Request;
use Core\Response;

/**
 * Creatsify Studio - Two-Way WhatsApp Inbox Controller (Cheetah Architecture)
 */
class WhatsAppController
{
    public function index(Request $request): Response
    {
        $conversations = WhatsAppMessage::recentConversations();
        $selectedPhone = clean_phone_number((string)$request->get('phone', $conversations[0]['contact_phone'] ?? ''),true);

        $messages = [];
        if (!empty($selectedPhone)) {
            $messages = WhatsAppMessage::forContact($selectedPhone);
        }

        return view('admin/messages/index', [
            'channel'=>'whatsapp',
            'blocked'=>false,
            'conversations' => $conversations,
            'selectedPhone' => $selectedPhone,
            'messages' => $messages,
            'meta_title' => 'WhatsApp Inbox | Creatsify Admin'
        ]);
    }

    public function send(Request $request): Response
    {
        $phone = trim((string)$request->input('phone', ''));
        $message = trim((string)$request->input('message', ''));

        if (!preg_match('/^[1-9]\d{6,14}$/D',clean_phone_number($phone)) || $message==='' || mb_strlen($message)>4096) {
            flash('error', 'Use an international number and a message up to 4,096 characters.');
            return Response::redirect('/admin/whatsapp');
        }

        if (!\App\Helpers\MessageChannel::ready('whatsapp')) {
            flash('error','WhatsApp sending is not configured.');
            return Response::redirect('/admin/whatsapp?phone='.urlencode($phone));
        }
        $helper = new WhatsAppHelper();
        $res = $helper->sendMessage($phone, $message);

        if ($res['success']) {
            flash('success', 'Message submitted. Check the thread for delivery status.');
        } else {
            flash('error', 'Failed to dispatch: ' . ($res['error'] ?? 'Unknown error. Check Meta API credentials in Settings.'));
        }

        return Response::redirect('/admin/whatsapp?phone=' . urlencode($phone));
    }
}
