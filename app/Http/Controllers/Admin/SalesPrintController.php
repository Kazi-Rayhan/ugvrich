<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Proposal;
use App\Models\Service;
use App\Models\Signature;
use App\Models\WorkOrder;

/**
 * Print-ready proposal and order pages, opened from the admin panel. The
 * browser's own "Save as PDF" turns either into a PDF, so no PDF library is
 * needed. Each page checks the same permission as viewing it in the panel.
 */
class SalesPrintController extends Controller
{
    public function proposal(Proposal $proposal)
    {
        abort_unless(auth()->user()?->can('view', $proposal), 403);

        $proposal->load(['client', 'items', 'categories']);

        return view('sales.print', ['document' => $proposal, 'kind' => 'proposal']);
    }

    public function order(Order $order)
    {
        abort_unless(auth()->user()?->can('view', $order), 403);

        $order->load(['client', 'items', 'categories', 'proposal', 'payments.financeAccount']);

        return view('sales.print', ['document' => $order, 'kind' => 'order']);
    }

    public function invoice(Order $order)
    {
        abort_unless(auth()->user()?->can('view', $order), 403);

        $order->load(['client', 'items', 'workOrder', 'payments' => fn ($query) => $query
            ->where('status', Payment::CONFIRMED)->with('financeAccount')]);

        return view('sales.invoice', ['order' => $order]);
    }

    public function workOrder(WorkOrder $workOrder)
    {
        abort_unless(auth()->user()?->can('view', $workOrder), 403);

        $sector = WorkOrder::sector($workOrder->sector);
        abort_if($sector === [], 404, 'This work order has no sector.');

        $courseId = $workOrder->detail('course_service_id');
        $signature = $courseId ? Service::with('providerSignature')->find($courseId)?->providerSignature : null;
        $signatureImage = $signature?->imageDataUri();
        if ($signatureImage === null) {
            $signature = Signature::where('key', Signature::DEPUTY_DIRECTOR_CONSULTANCY)->first();
            $signatureImage = $signature?->imageDataUri();
        }
        $language = request()->query('lang') === 'en' ? 'en' : 'bn';

        return view('sales.work-order', [
            'order' => $workOrder,
            'sector' => $sector,
            'language' => $language,
            'signatureImage' => $signatureImage,
            'signatureTitle' => $signatureImage
                ? ($language === 'en' ? ($signature->title ?: $signature->title_bn) : ($signature->title_bn ?: $signature->title))
                : $workOrder->detail('rich_signatory'),
        ]);
    }
}
