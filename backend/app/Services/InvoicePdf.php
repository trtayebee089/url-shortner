<?php

namespace App\Services;

use App\Models\Invoice;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

class InvoicePdf
{
    public function render(Invoice $invoice): string
    {
        $options = new Options;
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);

        $branding = app(PlatformSettings::class)->values('branding');
        $filename = $branding['logo'] ?? null;
        $logo = $filename && preg_match('/^logo-[a-f0-9-]{36}\.png$/', $filename)
            ? Storage::disk('local')->get('site-assets/'.$filename) : null;
        $logo ??= file_get_contents(resource_path('images/247bd-logo.png'));
        $logo = 'data:image/png;base64,'.base64_encode($logo);

        // Keep common invoices on A4, reducing spacing for longer item lists.
        // Exceptionally long content retains pagination rather than being clipped.
        foreach ([10, 9, 8, 7.5] as $fontSize) {
            $pdf = new Dompdf($options);
            $pdf->setPaper('A4');
            $pdf->loadHtml(view('invoices.pdf', compact('invoice', 'logo', 'fontSize'))->render(), 'UTF-8');
            $pdf->render();
            if ($pdf->getCanvas()->get_page_count() === 1) {
                return $pdf->output();
            }
        }

        return $pdf->output();
    }
}
