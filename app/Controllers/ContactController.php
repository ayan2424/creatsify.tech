<?php

namespace App\Controllers;

use App\Helpers\Intake;
use App\Helpers\NotificationDispatcher;
use App\Models\Inquiry;
use App\Models\ScopeEstimate;
use App\Models\ServicePackage;
use App\Models\Project;
use Core\Request;
use Core\Response;

/**
 * Creatsify Studio - Contact & Project Inquiries Controller
 */
class ContactController
{
    public function submit(Request $request): Response
    {
        $isApi = $request->isAjax() || str_starts_with($request->getPath(), '/api');

        // Anti-Spam Honeypot Check
        $honeypot = trim((string)$request->input('_hp_check', ''));
        if (!empty($honeypot)) {
            // Silently drop bot submission
            if ($isApi) {
                return Response::json(['success' => true, 'message' => 'Thank you for reaching out!']);
            }
            flash('success', 'Thank you for reaching out! We will contact you shortly.');
            return Response::redirect('/contact');
        }

        // Flood / Rate Limiting (max 5 submissions per 10 minutes per IP)
        $rateKey = 'contact_rl_' . md5($request->getIp());
        $now = time();
        $history = session()->get($rateKey, []);
        if (is_array($history)) {
            $history = array_filter($history, static fn($ts) => ($now - (int)$ts) < 600);
            if (count($history) >= 5) {
                if ($isApi) {
                    return Response::json(['success' => false, 'error' => 'Too many submissions. Please wait a few minutes before trying again.'], 429);
                }
                flash('error', 'Too many submissions. Please wait a few minutes before trying again.');
                return Response::redirect('/contact');
            }
            $history[] = $now;
            session()->set($rateKey, $history);
        }

        $name = htmlspecialchars(strip_tags($this->limit((string)$request->input('name', $request->input('n', '')), 120)), ENT_QUOTES, 'UTF-8');
        $email = $this->limit((string)$request->input('email', $request->input('e', '')), 150);
        $phone = $this->limit((string)$request->input('phone', $request->input('p', '')), 50);
        $company = $this->limit((string)$request->input('company', ''), 150);
        $projectType = $this->limit((string)$request->input('project_type', $request->input('t', 'General inquiry')), 100);
        $budget = $this->limit((string)$request->input('budget', ''), 50);
        $timeline = $this->limit((string)$request->input('timeline', ''), 80);
        $inquiryKind = (string)$request->input('inquiry_kind', 'general');
        if (!array_key_exists($inquiryKind, $this->inquiryKinds())) {
            $inquiryKind = 'general';
        }
        $message = $this->limit((string)$request->input('message', $request->input('m', '')), 5000);

        $productId = $request->input('product_id');
        if ($productId !== null && $productId !== '') {
            $row = filter_var($productId, FILTER_VALIDATE_INT) ? Project::findById((int)$productId) : null;
            $offer = $row ? Project::offer($row) : null;
            if (empty($offer['available']) || ($offer['price'] ?? '') !== $request->input('product_price', '')) {
                return Response::json(['success'=>false, 'error'=>'This offer changed. Refresh the page to check current availability and pricing.'], 409);
            }
            $inquiryKind = 'software_presale';
            $suffix = ' License' . ($offer['price'] ? ' ('.$offer['price'].')' : '');
            $projectType = mb_substr($offer['title'], 0, 100 - mb_strlen($suffix)) . $suffix;
        }

        // Basic validation
        if (empty($name) || empty($email) || empty($message)) {
            if ($isApi) {
                return Response::json(['success' => false, 'error' => 'Please provide your name, email, and project message.'], 422);
            }
            flash('error', 'Please fill out all required fields.');
            return Response::redirect('/contact');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($isApi) {
                return Response::json(['success' => false, 'error' => 'Please enter a valid email address.'], 422);
            }
            flash('error', 'Please enter a valid email address.');
            return Response::redirect('/contact');
        }

        if (!Intake::verify($request)) {
            return Response::json(['success'=>false,'error'=>'Please complete the verification again.'],422);
        }
        $input = $request->input('estimate');
        $snapshot = null;
        try {
            if ($input !== null) {
                if ($productId) throw new \DomainException('Send software inquiries separately.', 422);
                ServicePackage::ensureTableExists();
                // A lost response can be retried even if rates changed after the first commit.
                $key = Intake::key('estimate', $request->input('request_id'), [
                    $name, $email, $phone, $company, ScopeEstimate::selection($input), $message, $timeline,
                ]);
            } else {
                $key = Intake::key('contact', $request->input('request_id'), [
                    $name, $email, $phone, $company, $projectType, $budget, $timeline, $inquiryKind, $message, $productId,
                ]);
            }
            Inquiry::ensureColumnsExist();
            if (Intake::begin($key) !== null) {
                return $isApi ? Response::json(['success'=>true,'message'=>'Your brief was already received.'])
                    : Response::redirect('/contact');
            }
            if ($input !== null) {
                $estimate = ScopeEstimate::confirmed($input, $request->input('message'), $request->input('timeline', ''));
                $snapshot = json_encode($estimate, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                $inquiryKind = 'custom_service';
                $projectType = mb_substr('Estimate · '.$estimate['lines'][0]['label'], 0, 100);
                $budget = $estimate['total'].' USD';
                $timeline = $timeline ?: mb_substr($estimate['delivery'], 0, 80);
                $message .= "\n\nPlanning estimate · $budget · expires ".$estimate['expires']." UTC\n"
                    .implode("\n", array_map(static fn($line)=>$line['label'].' · '.$line['amount'], $estimate['lines']))
                    ."\n".$estimate['delivery']."\n".$estimate['exclusions'];
            }
            $inquiryId = Inquiry::create([
                'estimate_json' => $snapshot,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'company' => $company ?: null,
                'project_type' => $projectType,
                'budget' => $budget ?: null,
                'timeline' => $timeline ?: null,
                'inquiry_kind' => $inquiryKind,
                'message' => $message,
                'status' => 'new',
                'ip_address' => $request->getIp()
            ]);
            Intake::finish($key, (string)$inquiryId);
        } catch (\DomainException $error) {
            db()->rollback();
            return Response::json(['success'=>false,'error'=>$error->getMessage()], $error->getCode());
        } catch (\Throwable $error) {
            db()->rollback();
            return Response::json(['success'=>false,'error'=>'Your brief could not be saved. Please try again.'],503);
        }

        try {
            \App\Models\Traffic::record('accepted');
            if ($snapshot!==null) \App\Models\Traffic::record('estimate_complete');
        }
        catch (\Throwable) { error_log('Inquiry saved but analytics unavailable'); }
        $inquiryData = [
            'id' => $inquiryId,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'company' => $company,
            'project_type' => $projectType,
            'budget' => $budget,
            'timeline' => $timeline,
            'inquiry_kind' => $inquiryKind,
            'message' => $message
        ];

        // Dispatch unified notification (WhatsApp, SMS, Email, In-App) safely
        try {
            $dispatcher = new NotificationDispatcher();
            $dispatcher->dispatchNewInquiry($inquiryData);
        } catch (\Throwable $dispatchErr) {
            audit_log('inquiry_notification_failed', 'inquiry', $inquiryId, 'Notification dispatch failed: ' . $dispatchErr->getMessage());
        }

        if ($isApi) {
            return Response::json([
                'success' => true,
                'message' => 'Thank you for reaching out! We will review your project and get back to you within 24 hours.'
            ]);
        }

        flash('success', 'Your inquiry has been received! We will be in touch shortly.');
        return Response::redirect('/contact');
    }

    private function inquiryKinds(): array
    {
        return [
            'custom_service' => 'New custom project or agency service',
            'software_presale' => 'Ready-made software, licensing, or demo question',
            'partnership' => 'Partnership or collaboration',
            'general' => 'General business inquiry',
        ];
    }

    private function limit(string $value, int $length): string
    {
        $value = trim($value);
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }
}
