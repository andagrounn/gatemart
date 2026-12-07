<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Order;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Enhancement: downloadable PDF receipt for an order.
 * Ownership is checked before anything is rendered - a resident can
 * only ever download receipts for their own orders; admins for any.
 */
class ReceiptController extends Controller
{
    /**
     * Build the receipt HTML if (and only if) the viewer may see this
     * order. Returns null when the order doesn't exist or isn't theirs.
     */
    public static function receiptHtml(int $orderId, int $viewerId, bool $isAdmin): ?string
    {
        $order = $isAdmin ? Order::find($orderId) : Order::findForUser($orderId, $viewerId);

        if ($order === null) {
            return null;
        }

        ob_start();
        require dirname(__DIR__) . '/views/receipt/invoice.php';

        return (string) ob_get_clean();
    }

    public function download(string $id): void
    {
        Auth::requireLogin();

        $html = self::receiptHtml((int) $id, Auth::id(), Auth::isAdmin());

        if ($html === null) {
            http_response_code(403);
            $this->render('errors/403', ['title' => 'Not your order']);

            return;
        }

        $options = new Options();
        $options->set('isRemoteEnabled', false); // receipts never load remote assets

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('letter');
        $dompdf->render();

        $dompdf->stream('gatemart-order-' . (int) $id . '.pdf', ['Attachment' => true]);
        exit;
    }
}
